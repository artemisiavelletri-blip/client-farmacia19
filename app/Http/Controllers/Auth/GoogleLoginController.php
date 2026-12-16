<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Google\GmailService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleLoginController extends Controller
{
    public function redirect(Request $request)
    {
        if (Auth::check()) return redirect('/');
        abort_unless(config('services.google.client_id') && config('services.google.client_secret') && config('services.google.redirect'), 503);
        $request->session()->forget('f19_google_pending');
        return Socialite::driver('google')->with(['prompt' => 'select_account'])->redirect();
    }

    public function callback(Request $request)
    {
        if (Auth::check()) return redirect('/');
        $request->session()->forget('f19_google_pending');
        try {
            // Socialite verifica lo state di sessione: non usare stateless().
            $google = Socialite::driver('google')->user();
            $raw = $google->getRaw();
            $verified = $raw['email_verified'] ?? $raw['verified_email'] ?? false;
            $email = $google->getEmail();
            $subject = (string) $google->getId();
            if ($verified !== true || !is_string($email) || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255 || $subject === '' || strlen($subject) > 255) {
                return $this->failure();
            }
            $user = User::withTrashed()->where('google_id', $subject)->first();
            if ($user) {
                if (!$this->eligible($user)) return $this->failure();
                return $this->signIn($request, $user);
            }
            $existing = User::withTrashed()->where('email', $email)->first();
            if ($existing && (!$this->eligible($existing) || $existing->google_id !== null)) return $this->failure();
            $authoritative = str_ends_with(strtolower($email), '@gmail.com') || (is_string($raw['hd'] ?? null) && trim($raw['hd']) !== '');
            if ($existing && $authoritative) {
                $linked = DB::transaction(function () use ($existing, $subject, $email) {
                    $user = User::withTrashed()->whereKey($existing->id)->lockForUpdate()->first();
                    if (!$user || !$this->eligible($user) || $user->email !== $email || $user->google_id !== null) return null;
                    $user->google_id = $subject;
                    $user->save();
                    return $user;
                });
                return $linked ? $this->signIn($request, $linked) : $this->failure();
            }
            $code = !$authoritative ? (string) random_int(100000, 999999) : null;
            if ($code !== null) {
                if (!app(GmailService::class)->sendEmail($email, 'Codice di verifica Farmacia19', 'emails.google-verification', ['code' => $code])) return $this->failure();
            }
            $request->session()->put('f19_google_pending', [
                'code_hash' => $code === null ? null : Hash::make($code), 'attempts' => 0,
                'subject' => $subject, 'email' => $email,
                'name' => Str::limit((string) ($raw['given_name'] ?? ''), 255, ''),
                'surname' => Str::limit((string) ($raw['family_name'] ?? ''), 255, ''),
                'existing_id' => $existing?->id, 'expires' => time() + 600,
            ]);
            return redirect()->route('google.confirm');
        } catch (\Throwable $e) {
            // Non registrare token OAuth o dati personali nei log.
            return $this->failure();
        }
    }

    public function confirm(Request $request)
    {
        if (Auth::check()) return redirect('/');
        $pending = $this->pending($request);
        if (!$pending) return $this->failure();
        return response()->view('auth.google-confirm', ['pending' => $pending])->header('Cache-Control', 'no-store');
    }

    public function complete(Request $request)
    {
        if (Auth::check()) return redirect('/');
        $pending = $this->pending($request);
        if (!$pending) return $this->failure();
        if (!$pending['existing_id']) {
            $request->validate(['name' => 'required|string|max:255', 'surname' => 'required|string|max:255', 'terms_service' => 'accepted']);
        }
        if (!empty($pending['code_hash'])) {
            $request->validate(['code' => 'required|digits:6']);
            $pending['attempts'] = ($pending['attempts'] ?? 0) + 1;
            $request->session()->put('f19_google_pending', $pending);
            if ($pending['attempts'] > 5 || !Hash::check((string) $request->input('code'), $pending['code_hash'])) {
                if ($pending['attempts'] >= 5) {
                    $request->session()->forget('f19_google_pending');
                    return $this->failure();
                }
                return back()->withErrors(['google' => 'Codice non valido. Riprova.']);
            }
        } elseif ($pending['existing_id']) {
            return $this->failure();
        }
        try {
            $user = DB::transaction(function () use ($request, $pending) {
                if (User::withTrashed()->where('google_id', $pending['subject'])->exists()) return null;
                $existing = User::withTrashed()->where('email', $pending['email'])->lockForUpdate()->first();
                if ($pending['existing_id']) {
                    if (!$existing || (int) $existing->id !== (int) $pending['existing_id'] || !$this->eligible($existing) || $existing->google_id !== null) return null;
                    $user = $existing;
                } else {
                    if ($existing) return null;
                    $user = new User();
                    $user->user_type = 0;
                    $user->role = 'user';
                    $user->email = $pending['email'];
                    $user->name = $request->input('name');
                    $user->surname = $request->input('surname');
                    $user->password = Hash::make(Str::random(64));
                }
                $user->google_id = $pending['subject'];
                $user->save();
                return $user;
            });
        } catch (\Throwable $e) {
            $request->session()->forget('f19_google_pending');
            return $this->failure();
        }
        if (!$user) return back()->withErrors(['google' => 'Collegamento non riuscito. Riprova l’accesso con Google.']);
        $request->session()->forget('f19_google_pending');
        if (!$pending['existing_id']) {
            try {
                app(GmailService::class)->sendEmail($user->email, 'Registrazione Farmacia19', 'emails.register', []);
            } catch (\Throwable $e) {
                // Un errore di invio non deve impedire l'accesso a un account creato.
                \Illuminate\Support\Facades\Log::warning('Farmacia19: invio email registrazione Google non riuscito.');
            }
        }
        return $this->signIn($request, $user);
    }

    private function pending(Request $request): ?array
    {
        $pending = $request->session()->get('f19_google_pending');
        if (!is_array($pending) || ($pending['expires'] ?? 0) < time()) {
            $request->session()->forget('f19_google_pending');
            return null;
        }
        return $pending;
    }

    private function eligible(User $user): bool
    {
        return !$user->trashed() && $user->role === 'user' && (int) $user->user_type === 0;
    }

    private function signIn(Request $request, User $user)
    {
        if ($request->session()->get('prescriber_id')) {
            $user->prescriber_id = $request->session()->get('prescriber_id');
            $user->save();
        }
        Auth::login($user);
        $request->session()->regenerate();
        $target = $request->session()->pull('url.intended', '/');
        $origin = rtrim($request->getSchemeAndHttpHost(), '/');
        if (is_string($target) && str_starts_with($target, $origin . '/')) {
            $target = substr($target, strlen($origin));
        }
        // Accetta solo percorsi locali (anche se la vecchia login ha memorizzato altro).
        if (!is_string($target) || !str_starts_with($target, '/') || str_starts_with($target, '//') || preg_match('/[\\\\\x00-\x20]/', $target)) $target = '/';
        return redirect($target);
    }

    private function failure()
    {
        return redirect()->route('login')->withErrors(['google' => 'Accesso Google non riuscito o non disponibile per questo account. Riprova oppure accedi con email e password.']);
    }
}
