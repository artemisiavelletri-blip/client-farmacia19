@if(config('services.google.client_id') && config('services.google.client_secret') && config('services.google.redirect'))
    <div class="f19-google-option mt-4" @if($registration) id="f19-google-private" @endif>
        <div style="display:flex;align-items:center;gap:12px;color:#718096;font-size:13px;margin:0 0 16px;">
            <span style="height:1px;background:#e1e6eb;flex:1;"></span> oppure <span style="height:1px;background:#e1e6eb;flex:1;"></span>
        </div>
        <a href="{{ route('google.redirect') }}" style="display:flex;align-items:center;justify-content:center;gap:12px;border:1px solid #dadce0;border-radius:8px;min-height:48px;color:#3c4043;background:#fff;font-size:15px;font-weight:500;text-decoration:none;padding:10px 12px;" aria-label="Continua con Google">
            <svg width="20" height="20" viewBox="0 0 48 48" aria-hidden="true"><path fill="#4285F4" d="M43.6 24.5c0-1.4-.1-2.8-.4-4.1H24v7.8h11a9.4 9.4 0 0 1-4.1 6.2v5.1h6.6c3.9-3.6 6.1-8.8 6.1-15z"/><path fill="#34A853" d="M24 44c5.5 0 10.1-1.8 13.5-4.5l-6.6-5.1c-1.8 1.2-4.1 1.9-6.9 1.9-5.3 0-9.8-3.6-11.4-8.4H5.8v5.3A20 20 0 0 0 24 44z"/><path fill="#FBBC05" d="M12.6 27.9a12 12 0 0 1 0-7.8v-5.3H5.8a20 20 0 0 0 0 18.4z"/><path fill="#EA4335" d="M24 11.7c3 0 5.7 1 7.8 3.1l5.8-5.8A19.2 19.2 0 0 0 24 4 20 20 0 0 0 5.8 14.8l6.8 5.3c1.6-4.8 6.1-8.4 11.4-8.4z"/></svg>
            Continua con Google
        </a>
        @if($registration)
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    const option = document.getElementById('f19-google-private');
                    const update = () => { const type = document.querySelector('input[name="user_type"]:checked'); option.hidden = !!type && type.value === '1'; };
                    document.querySelectorAll('input[name="user_type"]').forEach(el => el.addEventListener('change', update));
                    update();
                });
            </script>
        @endif
    </div>
@endif
