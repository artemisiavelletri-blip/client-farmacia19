@if(config('f19-analytics.enabled') && request()->isMethod('GET') && !request()->ajax() && !request()->boolean('_partial'))
    @php
        // Web views/searches are counted after the response, independently of JavaScript and cookie choices.
        $f19Event = ['event'=>$event,'channel'=>'web'];
        $f19Raw=''; $f19Titles=[];
        if ($event==='view') $f19Event['id']=(int)$id;
        if ($event==='search') {
            $f19Event['term']=$term;
            $f19Raw=is_string(request('search'))?request('search'):'';
            $f19Event['zero']=(bool)$zero;
            // Reuse the results already fetched by the search, with no new DB or Meilisearch query.
            if (!$zero && isset($products) && method_exists($products,'items')) {
                $results=$products->items();
                foreach (array_slice($results,0,12) as $result) { $name=data_get($result,'name'); if(is_string($name)) $f19Titles[]=$name; }
                $first=$results[0]??null;
                if ($first && is_numeric(data_get($first,'id'))) {
                    $f19Event['result_product_id']=(int)data_get($first,'id');
                }
                $normalise=static fn($value)=>is_string($value)||is_numeric($value)
                    ? mb_strtolower(trim(preg_replace('/\s+/u',' ',(string)$value)??''),'UTF-8') : '';
                $typed=$normalise(request('search'));
                if ($typed!=='') {
                    foreach ($results as $result) {
                        $catalogId=data_get($result,'id');
                        if (!is_numeric($catalogId)) continue;
                        foreach (['name','ean','minsan'] as $field) {
                            if ($typed===$normalise(data_get($result,$field))) {
                                $f19Event['match_product_id']=(int)$catalogId;
                                break 2;
                            }
                        }
                    }
                }
            }

        }
        if (!request()->attributes->get('f19-anonymous-scheduled')) {
            request()->attributes->set('f19-anonymous-scheduled',true);
            app()->terminating(static function () use ($f19Event,$f19Raw,$f19Titles) {
                if ($f19Event['event']==='search' && defined('LARAVEL_START')) {
                    $f19Event['ms']=(int)round((microtime(true)-LARAVEL_START)*1000);
                }
                if ($f19Event['event']==='search') \App\Services\F19AnonymousStatistics::recordWebSearch($f19Event,$f19Raw,$f19Titles);
                else \App\Services\F19AnonymousStatistics::record($f19Event);
            });
        }
    @endphp
    @if(config('f19-analytics.personal_enabled') && auth()->check() && auth()->user()->role==='user' && !auth()->user()->deleted_at)
        @php
            $f19PersonalToken=\App\Services\F19PersonalStatistics::issueWebEvent(
                (int)auth()->id(),$event,$event==='view'?($id??null):$f19Raw,$f19Titles,isset($f19Event['match_product_id'])?(int)$f19Event['match_product_id']:null
            );
        @endphp
        @if($f19PersonalToken)
            <div hidden data-f19-stat-event="{{ $event }}" data-f19-token="{{ $f19PersonalToken }}"></div>
        @endif
    @endif
@endif
