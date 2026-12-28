<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\F19OrderBalance as Balance;
use App\Services\F19BalancePaypal as Paypal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class Farmacia19WalletApiController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless($user && $user->role === 'user' && $user->deleted_at === null, 403);
        abort_unless(Balance::selectionReady(), 503, 'Saldo temporaneamente non disponibile.');
        $entries = DB::table('f19_credit_entries as e')
            ->leftJoin('orders as o', 'o.id', '=', 'e.order_id')
            ->where('e.user_id', $user->id)
            ->select('e.amount_cents', 'e.kind', 'e.description', 'e.created_at', 'o.order_number')
            ->orderByDesc('e.id')->paginate(15);
        return response()->json([
            'balance_cents' => Balance::balance((int)$user->id),
            'paypal_available' => Paypal::configured(),
            'data' => $entries->items(),
            'has_more' => $entries->hasMorePages(),
        ])->header('Cache-Control', 'private, no-store');
    }
}
