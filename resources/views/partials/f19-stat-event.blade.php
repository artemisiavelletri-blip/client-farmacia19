@if(config('f19-analytics.enabled') && request()->isMethod('GET') && !request()->ajax() && !request()->boolean('_partial'))
    @php
        // Web views/searches are counted after the response, independently of JavaScript and cookie choices.
        $f19Event = ['event'=>$event,'channel'=>'web'];
        if ($event==='view') $f19Event['id']=(int)$id;
        if ($event==='search') {
            $f19Event['term']=$term;
            $f19Event['zero']=(bool)$zero;
        }
        if (!request()->attributes->get('f19-anonymous-scheduled')) {
            request()->attributes->set('f19-anonymous-scheduled',true);
            app()->terminating(static function () use ($f19Event) {
                if ($f19Event['event']==='search' && defined('LARAVEL_START')) {
                    $f19Event['ms']=(int)round((microtime(true)-LARAVEL_START)*1000);
                }
                \App\Services\F19AnonymousStatistics::record($f19Event);
            });
        }
    @endphp
    @if(config('f19-analytics.personal_enabled') && auth()->check() && auth()->user()->role==='user')
        <div hidden data-f19-stat-event="{{ $event }}" @if(isset($id)) data-id="{{ (int)$id }}" @endif @if(isset($term)) data-term="{{ $term }}" data-zero="{{ $zero?'1':'0' }}" @endif></div>
    @endif
@endif
