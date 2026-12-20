<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class F19AnonymousStatistics
{
    // Only public catalog vocabulary; never persist or transmit arbitrary search text.
    public const TERMS = ['crema viso','crema mani','shampoo','bagnoschiuma','dentifricio','spazzolino','solare','profumo','cosmetici','collagene','magnesio','vitamine','integratori','yovis','lierac','polase','pharmamont','mycollagenlab','bioderma','eucerin','avene','vichy','la roche posay','cerave','pannolini','biberon'];
    public static function term($input): string {
        if (!is_string($input) || strlen($input)>120) return 'other';
        $s=mb_strtolower(trim(preg_replace('/\s+/u',' ',$input) ?? ''),'UTF-8');
        return in_array($s,self::TERMS,true)?$s:'other';
    }
    private static function dir(): string {
        $dir=storage_path('app/f19-analytics');
        if (!is_dir($dir) && !@mkdir($dir,0700,true) && !is_dir($dir)) throw new \RuntimeException('Spool unavailable');
        return $dir;
    }
    public static function recordWebSearch(array $data,$raw,array $titles): bool {
        // Called only internally after the web response. Raw text stays in request memory.
        $data['term']=F19CatalogSearchTerm::fromTitles($raw,$titles);
        return self::record($data,true);
    }
    public static function record(array $data,bool $trustedWebTerm=false): bool {
        if (!config('f19-analytics.enabled')) return false;
        $event=$data['event']??null; $channel=$data['channel']??null;
        if (!in_array($channel,['web','app'],true) || !in_array($event,['view','group_view','cart','search'],true)) return false;
        $day=now('Europe/Rome')->toDateString();
        $rows=[];
        if ($event==='search') {
            $term=self::term($data['term']??null);
            if ($trustedWebTerm && $channel==='web') {
                $safe=F19CatalogSearchTerm::normalise($data['term']??null);
                if ($safe!=='') $term=$safe;
            } elseif ($channel==='app' && isset($data['catalog_term'])) {
                // App sends only a locally matched candidate. Verify against actual catalog server-side.
                $candidate=F19CatalogSearchTerm::normalise($data['catalog_term']);
                $witness=$data['catalog_term_product_id']??null;
                $titles=[];
                if (is_int($witness)&&$witness>0&&$witness<=2147483647 && $candidate!=='') {
                    $name=DB::table('products')->where('id',$witness)->value('name');
                    if (is_string($name)) $titles[]=$name;
                }
                $verified=F19CatalogSearchTerm::fromTitles($candidate,$titles);
                if ($verified!=='other') $term=$verified;
            }
            $ms=$data['ms']??null;
            $ms=is_int($ms)&&$ms>=0&&$ms<=60000?$ms:null;
            if (!is_bool($data['zero']??null)) return false;
            $rows[]=[$day,$channel,'search',$term,$ms];
            if ($data['zero']) {
                $rows[]=[$day,$channel,'zero',$term,null];
            } else {
                // A public catalog ID, not the text typed by the visitor.
                // Keep the search counter independent: result rows are supplementary.
                foreach (['result_product_id'=>'search_result','match_product_id'=>'search_match'] as $field=>$metric) {
                    $productId=$data[$field]??null;
                    if (is_int($productId)&&$productId>0&&$productId<=2147483647)
                        $rows[]=[$day,$channel,$metric,(string)$productId,null];
                }
            }
        } else {
            $id=$data['id']??null;
            if (!is_int($id)||$id<1||$id>2147483647) return false;
            $rows[]=[$day,$channel,$event,(string)$id,null];
        }
        // Separate endpoint, best effort; never block catalog/checkout. No IP, user, session or timestamp.
        try {
            $dir=self::dir(); $lock=fopen($dir.'/spool.lock','c');
            if (!$lock) return false;
            try {
                if (!flock($lock,LOCK_EX|LOCK_NB)) return false;
                $path=$dir.'/active.ndjson';
                clearstatcache(true,$path);
                if (is_file($path) && filesize($path)>=8*1024*1024) return false;
                $line=json_encode($rows, JSON_THROW_ON_ERROR)."\n";
                return @file_put_contents($path,$line,FILE_APPEND)===strlen($line);
            } finally { fclose($lock); }
        } catch (\Throwable $e) { return false; }
    }
    public static function flush(): int {
        $dir=self::dir(); $lock=fopen($dir.'/spool.lock','c');
        if (!$lock) throw new \RuntimeException('Spool lock unavailable');
        try {
            if (!flock($lock,LOCK_EX)) throw new \RuntimeException('Cannot lock spool');
            if (is_file($dir.'/active.ndjson') && count(glob($dir.'/batch-*.ndjson')?:[])<12) {
                if (!rename($dir.'/active.ndjson',$dir.'/batch-'.Str::uuid().'.ndjson')) throw new \RuntimeException('Cannot rotate spool');
            }
        } finally { fclose($lock); }
        $processed=0;
        foreach (array_slice(glob($dir.'/batch-*.ndjson')?:[],0,12) as $path) {
            $batch=basename($path,'.ndjson');
            if (DB::table('f19_stat_batches')->where('id',$batch)->exists()) { @unlink($path); continue; }
            $agg=[]; $f=fopen($path,'r');
            if (!$f) throw new \RuntimeException('Cannot read batch');
            try {
                while (($line=fgets($f))!==false) {
                    $rows=json_decode($line,true);
                    if (!is_array($rows)) continue;
                    foreach ($rows as $r) {
                        if (!is_array($r)||count($r)!==5) continue;
                        [$day,$channel,$metric,$dimension,$ms]=$r;
                        $key=implode('|',[$day,$channel,$metric,$dimension]);
                        if (!isset($agg[$key])) $agg[$key]=['day'=>$day,'channel'=>$channel,'metric'=>$metric,'dimension'=>(string)$dimension,'hits'=>0,'duration_sum'=>0,'duration_samples'=>0];
                        $agg[$key]['hits']++;
                        if ($ms!==null) { $agg[$key]['duration_sum']+=$ms; $agg[$key]['duration_samples']++; }
                    }
                }
            } finally { fclose($f); }
            DB::transaction(function () use ($batch,$agg) {
                if (!DB::table('f19_stat_batches')->insertOrIgnore(['id'=>$batch])) return;
                // Validate catalog ids in bulk, then update historical totals only once per product/batch.
                $ids=[]; $groups=[];
                foreach ($agg as $r) {
                    if (in_array($r['metric'],['view','cart','search_result','search_match'],true)) $ids[$r['dimension']]=true;
                    if ($r['metric']==='group_view') $groups[$r['dimension']]=true;
                }
                $valid=[]; $validGroups=[];
                foreach (array_chunk(array_keys($ids),500) as $chunk)
                    foreach (DB::table('products')->whereIn('id',$chunk)->pluck('id') as $id) $valid[$id]=true;
                foreach (array_chunk(array_keys($groups),500) as $chunk)
                    foreach (DB::table('products')->whereIn('product_group_id',$chunk)->distinct()->pluck('product_group_id') as $id) $validGroups[$id]=true;
                $rows=[]; $views=[];
                foreach ($agg as $r) {
                    if (in_array($r['metric'],['view','cart','search_result','search_match'],true)&&!isset($valid[$r['dimension']])) continue;
                    if ($r['metric']==='group_view'&&!isset($validGroups[$r['dimension']])) continue;
                    $rows[]=$r;
                    if ($r['metric']==='view') $views[$r['dimension']]=($views[$r['dimension']]??0)+$r['hits'];
                }
                foreach (array_chunk($rows,300) as $chunk) {
                    $values=implode(',',array_fill(0,count($chunk),'(?,?,?,?,?,?,?)'));
                    $bindings=[]; foreach ($chunk as $r) array_push($bindings,...array_values($r));
                    DB::statement("INSERT INTO f19_stat_daily (day,channel,metric,dimension,hits,duration_sum,duration_samples) VALUES $values ON DUPLICATE KEY UPDATE hits=hits+VALUES(hits), duration_sum=duration_sum+VALUES(duration_sum), duration_samples=duration_samples+VALUES(duration_samples)",$bindings);
                }
                foreach (array_chunk($views,300,true) as $chunk) {
                    $cases=[]; $bindings=[];
                    foreach ($chunk as $id=>$count) { $cases[]='WHEN ? THEN ?'; $bindings[]=$id; $bindings[]=$count; }
                    $ids=array_keys($chunk); $in=implode(',',array_fill(0,count($ids),'?'));
                    DB::update('UPDATE products SET views_count=COALESCE(views_count,0)+CASE id '.implode(' ',$cases).' ELSE 0 END WHERE id IN ('.$in.')',array_merge($bindings,$ids));
                }
            },3);
            @unlink($path); $processed++;
        }
        return $processed;
    }
}
