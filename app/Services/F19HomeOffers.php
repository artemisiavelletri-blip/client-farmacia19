<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use App\Models\Product;

class F19HomeOffers
{
    public function ready(): bool
    {
        return Schema::hasTable('f19_home_offer_settings') && Schema::hasTable('f19_home_offer_batches');
    }

    public function settings(): object
    {
        return DB::table('f19_home_offer_settings')->where('id',1)->first()
            ?? throw new \RuntimeException('Impostazioni offerte mancanti.');
    }
    public function rules(object $s): array
    {
        return array_replace(['pinned'=>[],'excluded'=>[],'brands'=>[]],json_decode($s->rules,true,512,JSON_THROW_ON_ERROR));
    }
    public function batch(object $s): ?object
    {
        return $s->active_batch_id ? DB::table('f19_home_offer_batches')->where('id',$s->active_batch_id)->first() : null;
    }
    public function items(?object $b): array
    {
        return $b ? json_decode($b->items,true,512,JSON_THROW_ON_ERROR) : [];
    }

    // Same predicates on the live storefront and the scheduled candidate query.
    // Avoid automatically merchandising medicines identified by the existing flags.
    public function eligible($query, string $table, array $rules)
    {
        return $query->where("$table.hidden",0)
            ->where("$table.stock",'>',0)->where("$table.price",'>',0)
            ->where("$table.discountPrice",'>',0)->whereColumn("$table.discountPrice",'<',"$table.price")
            ->where(fn($q)=>$q->whereNull("$table.sop_otc")->orWhere("$table.sop_otc",0))
            ->where(fn($q)=>$q->whereNull("$table.vet")->orWhere("$table.vet",0))
            ->whereExists(fn($q)=>$q->selectRaw('1')->from('category as hc')->whereColumn('hc.id',"$table.category_id")->where('hc.hidden',0))
            ->when($rules['excluded'],fn($q)=>$q->whereNotIn("$table.id",$rules['excluded']))
            ->when($rules['brands'],fn($q)=>$q->where(fn($sub)=>$sub->whereNull("$table.brand_id")->orWhereNotIn("$table.brand_id",$rules['brands'])));
    }

    /** Public request: only stored IDs, current prices and stock, no scoring. */
    public function products()
    {
        try {
            // No hasTable checks on every homepage request. Rollout fallback only.
            $s=$this->settings(); $rules=$this->rules($s);
            $ids=array_column($this->items($this->batch($s)),'id');
            if (!$ids) return collect();
            $rows=$this->eligible(Product::query(),'products',$rules)->whereIn('products.id',$ids)->get()->keyBy('id');
            return collect($ids)->map(fn($id)=>$rows->get($id))->filter()->values();
        } catch (\Throwable $e) {
            report($e);
            // Do not re-expose excluded items if the selection can't be read.
            return collect();
        }
    }

    public function updateSettings(array $values): void
    {
        DB::transaction(function() use ($values) {
            $s=DB::table('f19_home_offer_settings')->where('id',1)->lockForUpdate()->first();
            $rules=$this->rules($s);
            if (count($rules['pinned']) > $values['product_count']) {
                throw ValidationException::withMessages(['product_count'=>'Rimuovi alcuni prodotti fissati prima di ridurre il numero di offerte.']);
            }
            $changes=['automatic'=>(bool)$values['automatic'],'interval_days'=>$values['interval_days'],'product_count'=>$values['product_count']];
            if ((int)$s->interval_days !== (int)$values['interval_days'] && ($batch=$this->batch($s))) {
                $changes['next_rotation_at']=\Illuminate\Support\Carbon::parse($batch->cycle_started_at)->addDays($values['interval_days']);
            }
            DB::table('f19_home_offer_settings')->where('id',1)->update($changes);
            $this->refreshLocked($this->settings(),false,'settings');
        });
    }

    public function updateRule(string $kind, int $id, bool $remove): void
    {
        DB::transaction(function() use ($kind,$id,$remove) {
            $s=DB::table('f19_home_offer_settings')->where('id',1)->lockForUpdate()->first();
            $rules=$this->rules($s);
            if (!$remove) {
                $table=$kind==='brands'?'brands':'products';
                if (!DB::table($table)->where('id',$id)->exists()) throw ValidationException::withMessages(['id'=>'Elemento non trovato.']);
                if ($kind==='pinned') {
                    if (!$this->eligible(DB::table('products'),'products',$rules)->where('products.id',$id)->exists()) {
                        throw ValidationException::withMessages(['id'=>'Il prodotto deve essere visibile, scontato, disponibile e non escluso.']);
                    }
                    if (!in_array($id,$rules['pinned'],true) && count($rules['pinned']) >= (int)$s->product_count) {
                        throw ValidationException::withMessages(['id'=>'Numero massimo di prodotti fissati raggiunto.']);
                    }
                }
                $rules[$kind]=array_values(array_unique([...$rules[$kind],$id]));
                if ($kind==='excluded') $rules['pinned']=array_values(array_diff($rules['pinned'],[$id]));
                if ($kind==='brands') {
                    $blocked=DB::table('products')->where('brand_id',$id)->whereIn('id',$rules['pinned'])->pluck('id')->all();
                    $rules['pinned']=array_values(array_diff($rules['pinned'],$blocked));
                }
            } else $rules[$kind]=array_values(array_diff($rules[$kind],[$id]));
            DB::table('f19_home_offer_settings')->where('id',1)->update(['rules'=>json_encode($rules,JSON_THROW_ON_ERROR)]);
            $this->refreshLocked($this->settings(),false,'rules');
        });
    }

    public function refresh(bool $force=false): string
    {
        return DB::transaction(function() use ($force) {
            $s=DB::table('f19_home_offer_settings')->where('id',1)->lockForUpdate()->first();
            if (!$s) throw new \RuntimeException('Impostazioni offerte mancanti.');
            return $this->refreshLocked($s,$force,$force?'manual':'check');
        });
    }

    private function refreshLocked(object $s, bool $force, string $reason): string
    {
        $now=now(); $rules=$this->rules($s); $batch=$this->batch($s);
        $old=$this->items($batch); $ids=array_column($old,'id');
        $rotate=$force || !$batch || ((bool)$s->automatic && $s->next_rotation_at && $now->gte($s->next_rotation_at));
        $limit=(int)$s->product_count;
        $valid=$this->eligible(DB::table('products'),'products',$rules)
            ->whereIn('products.id',$ids)->pluck('products.id')->map(fn($v)=>(int)$v)->all();
        $availablePins=$this->eligible(DB::table('products'),'products',$rules)
            ->whereIn('products.id',$rules['pinned'])->pluck('products.id')->map(fn($v)=>(int)$v)->all();

        // On regular checks avoid the full scoring query if nothing needs changing.
        if (!$rotate && $reason==='check' && count($ids)===$limit && count($valid)===$limit
            && !array_diff($availablePins,$ids)) return 'Selezione ancora valida.';
        $cycle=$rotate?$now->toDateTimeString():$batch->cycle_started_at;
        $cycleKey=$rotate?(string)\Illuminate\Support\Str::uuid():$batch->cycle_key;
        $previous=$rotate?$batch:DB::table('f19_home_offer_batches')->where('id','<',$batch->id)
            ->where('cycle_key','<>',$cycleKey)->orderByDesc('id')->first();
        $recent=[];
        if ($previous) {
            // Include products displayed at any point in the previous cycle, even
            // if they were subsequently replaced due to stock or rule changes.
            foreach (DB::table('f19_home_offer_batches')->where('cycle_key',$previous->cycle_key)->select('items')->cursor() as $revision) {
                foreach ($this->items($revision) as $item) $recent[$item['id']]=true;
            }
        }
        $candidates=$this->eligible(DB::table('products'),'products',$rules)
            ->select('products.id','products.brand_id','products.category_id','products.price','products.discountPrice','products.stock')->get();

        // Aggregated sales only. Exclude orders with successful refunds (including partial).
        $sales=DB::table('order_items as i')->join('orders as o','o.id','=','i.order_id')
            ->where('o.created_at','>=',$now->copy()->subDays(30))->where('o.payment_status','paid')
            ->whereNotIn('o.status',['cancelled','refunded','returned'])
            ->when(Schema::hasTable('order_refunds'),fn($q)=>$q->whereNotExists(fn($sub)=>$sub->selectRaw('1')->from('order_refunds as r')->whereColumn('r.order_id','o.id')->where('r.status','succeeded')))
            ->groupBy('i.product_id')->selectRaw('i.product_id,SUM(i.quantity) as units')->pluck('units','product_id');
        $interest=collect();
        if (Schema::hasTable('f19_stat_daily')) {
            $interest=DB::table('f19_stat_daily as s')->join('products as p','p.id','=','s.dimension')
                ->where('s.day','>=',now('Europe/Rome')->subDays(29)->toDateString())
                ->whereIn('s.metric',['view','search_result','search_match'])->groupBy('p.id')
                ->selectRaw("p.id,SUM(CASE WHEN s.metric='search_match' THEN s.hits*2 ELSE s.hits END) AS hits")
                ->pluck('hits','id');
        }
        $ranking=app(F19HomeOfferRanking::class);
        $rows=[];
        foreach ($candidates as $p) $rows[]=$ranking->score($p,(int)($sales[$p->id]??0),(int)($interest[$p->id]??0),isset($recent[$p->id]));
        $keep=$rotate?[]:array_values(array_intersect($ids,$valid));
        $new=$ranking->select($rows,$rules['pinned'],$keep,$limit);
        // No empty duplicate revisions when the catalog has fewer available products.
        if (!$rotate && array_column($new,'id')===$ids
            && array_column($new,'pinned')===array_column($old,'pinned')) return 'Selezione invariata.';
        $id=DB::table('f19_home_offer_batches')->insertGetId([
            'cycle_started_at'=>$cycle,'cycle_key'=>$cycleKey,'reason'=>$rotate?($force?'manual':($batch?'rotation':'initial')):($reason==='check'?'replacement':$reason),
            'items'=>json_encode($new,JSON_THROW_ON_ERROR),'created_at'=>$now,
        ]);
        $updates=['active_batch_id'=>$id];
        if ($rotate) $updates['next_rotation_at']=$now->copy()->addDays((int)$s->interval_days);
        DB::table('f19_home_offer_settings')->where('id',1)->update($updates);
        return count($new).' offerte selezionate.';
    }
}
