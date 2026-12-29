<?php
namespace App\Services\F19Assistant;

use App\Models\Product;
use App\Services\MeiliPublicProductSearch;
use App\Services\PublicProductSearch;
use Illuminate\Support\Facades\DB;

class Catalog {
    private const PRICE = 'ROUND(CASE WHEN products.discountPrice > 0 THEN products.discountPrice ELSE products.price END, 2)';
    private function publicProducts() {
        // Preserve the existing visibility and medicinal/veterinary exclusions.
        return Product::query()->where('products.hidden',0)
            ->where(fn($q)=>$q->whereNull('products.sop_otc')->orWhere('products.sop_otc',0))
            ->where(fn($q)=>$q->whereNull('products.vet')->orWhere('products.vet',0))
            ->whereHas('category',fn($q)=>$q->where('hidden',0)->whereRaw("LOWER(name) NOT LIKE ?",['farmaci%'])
                ->whereRaw("LOWER(name) NOT LIKE ?",['%omeopatia%']));
    }

    public function findNamed(string $message): ?array {
        $term=NamedProductQuery::extract($message);
        if ($term===null) return null;
        // A pregnancy-test lookup must stay strictly on that product type.
        $strict=NamedProductQuery::pregnancyTestLookup($term);
        if (!$strict) {
            // Use the same public index, relevance ordering and SQL fallback
            // as the storefront and the app's search bar. Only actual name/group
            // matches count here, not a hit found merely through brand or tags.
            $base=$this->publicProducts();
            $ids=$this->sharedIds($base,$term,true);
            if ($ids) {
                $items=$this->fetch((clone $base)->whereIntegerInRaw('products.id',$ids),'relevance','',$ids);
                // Keep unavailable items visible, but prefer purchasable results.
                $available=$items->filter(fn($p)=>(float)$p->stock>0&&(float)$p->assistant_price>0);
                $cards=$this->cards($available->concat($items->diff($available)));
                if ($cards) return ['filter'=>NamedProductQuery::filter($term),'products'=>$cards,
                    'unavailable'=>!in_array(true,array_column($cards,'available'),true)];
            }
        }
        // Local exact-word fallback also covers products not yet indexed.
        $words=explode(' ',NamedProductQuery::normalize($term));
        $query=$this->publicProducts();
        foreach ($words as $word) $query->where('products.name','like',$this->like($word));
        // Fetch by real product name, independent of Gemini's inferred brand or price.
        $available=$this->fetch((clone $query)->where('products.stock','>',0)
            ->whereRaw('('.self::PRICE.') > 0'),'relevance',$term);
        $matched=$available->filter(fn($p)=>NamedProductQuery::matches((string)$p->name,$term));
        $cards=$this->cards($matched);
        // Keep ordinary searches in-stock only. For explicit named lookups, also
        // show matching unavailable public products, after available ones.
        if (count($cards)<6 && $available->count()<60) {
            $unavailable=$this->fetch((clone $query)->where(function ($q) {
                $q->whereNull('products.stock')->orWhere('products.stock','<=',0)
                    ->orWhereRaw('('.self::PRICE.') <= 0')
                    ->orWhereRaw('('.self::PRICE.') IS NULL');
            }),'relevance',$term)->filter(
                fn($p)=>NamedProductQuery::matches((string)$p->name,$term)
            );
            $cards=$this->cards($matched->concat($unavailable));
        }
        if (!$cards) return null;
        return ['filter'=>NamedProductQuery::filter($term),'products'=>$cards,
            'unavailable'=>!in_array(true,array_column($cards,'available'),true)];
    }

    public function search(array $filter): array {
        $base=$this->publicProducts()->where('products.stock','>',0)->whereRaw('('.self::PRICE.') > 0');
        if ($filter['brand']!=='') {
            $brand=$this->like($filter['brand']);
            $base->whereIn('products.brand_id',DB::table('brands')->where('name','like',$brand)->select('id'));
        }
        if ($filter['max_price']>0) $base->whereRaw('('.self::PRICE.') <= ?',[$filter['max_price']]);
        if ($filter['min_price']>0) $base->whereRaw('('.self::PRICE.') >= ?',[$filter['min_price']]);
        if ($filter['offers']) $base->where('products.discountPrice','>',0)->whereColumn('products.discountPrice','<','products.price');
        if ($filter['new_only']) $base->where('products.new',1);
        $term=trim($filter['query']);
        $words=preg_split('/[^\p{L}\p{N}]+/u',$term,-1,PREG_SPLIT_NO_EMPTY)?:[];
        $stop=['di','da','per','il','la','le','lo','un','una','con','del','della','e','in'];
        $words=array_slice(array_values(array_filter($words,fn($w)=>!in_array(mb_strtolower($w),$stop,true))),0,6);
        $exact=clone $base;
        if ($words) {
            foreach ($words as $word) {
                $like=$this->like($word);
                $exact->where(function($q) use ($like,$word) {
                    $q->where('products.name','like',$like)->orWhere('products.ean',$word)->orWhere('products.minsan',$word)
                        ->orWhereIn('products.brand_id',DB::table('brands')->where('name','like',$like)->select('id'))
                        ->orWhereIn('products.category_id',DB::table('category')->where('name','like',$like)->select('id'))
                        ->orWhereIn('products.subcategory_id',DB::table('subcategory')->where('name','like',$like)->select('id'));
                });
            }
        }
        $ids=[];$similar=false;
        // Exact matches and price ordering span the complete MySQL catalog. If absent,
        // the shared storefront search supplies candidates; all constraints are rechecked.
        $items=$this->fetch($exact,$filter['sort'],$term);
        if ($items->isEmpty() && $term!=='') {
            $ids=$this->sharedIds($base,$term,false);
            if ($ids) {
                $items=$this->fetch((clone $base)->whereIntegerInRaw('products.id',$ids),$filter['sort'],'',$ids);
                $similar=$items->isNotEmpty();
            }
        }
        // Descriptions are a final local fallback only; do not send them to Gemini.
        if ($items->isEmpty() && $words) {
            $description=clone $base;
            foreach ($words as $word) {
                $description->where('products.description','like',$this->like($word));
            }
            $items=$this->fetch($description,$filter['sort'],'');
            $similar=$items->isNotEmpty();
        }
        return ['products'=>$this->cards($items),'similar'=>$similar];
    }

    /** Shared storefront search; no Gemini or separate search index involved. */
    private function sharedIds($base,string $term,bool $nameOnly): array {
        try {
            $sql=app(PublicProductSearch::class);
            // The chat only displays six cards; cap approximate candidates.
            $page=$sql->paginate(clone $base,$term,100);
            $ranker=$nameOnly?app(MeiliPublicProductSearch::class):null;
            $ids=[];
            foreach ($page->getCollection() as $product) {
                if ($nameOnly) {
                    $hit=['name'=>$product->name,'group_name'=>$product->productGroup?->name,
                        'ean'=>$product->ean,'minsan'=>$product->minsan];
                    if ($ranker->relevance($hit,$term,$sql,true)===null) continue;
                }
                $id=(int)$product->id;
                if ($id>0) $ids[]=$id;
            }
            return array_values(array_unique($ids));
        } catch (\Throwable) {
            // Exact local catalogue lookup stays available on service failure.
            return [];
        }
    }

    private function cards($items): array {
        $origin=rtrim(config('f19-assistant.site_url'),'/');
        $cards=[];$groups=[];
        foreach ($items as $p) {
            $code=$p->minsan?:$p->ean;
            if (!$code||!preg_match('/^[0-9]{5,20}$/D',(string)$code)) continue;
            $group=$p->product_group_id?'g'.$p->product_group_id:'p'.$p->id;
            if(isset($groups[$group]))continue;
            $groups[$group]=true;
            $price=(float)$p->assistant_price;
            $available=(float)$p->stock>0 && $price>0;
            $image=trim((string)($p->productGroup?->image?:$p->image));
            // Images use fixed origin, relative storage paths only.
            $safeImage=$image!=='' && !str_contains($image,'..') && preg_match('~^[\p{L}\p{N} _./%-]+$~u',$image);
            $cards[]=['id'=>(int)$p->id,'name'=>$p->name,'available'=>$available,'price'=>$price>0?round($price,2):null,
                'old_price'=>$price>0 && $price<(float)$p->price?round((float)$p->price,2):null,
                'image'=>$safeImage?$origin.'/storage-admin/'.implode('/',array_map('rawurlencode',explode('/',ltrim($image,'/')))):null,
                'url'=>$origin.'/shop-single/'.rawurlencode((string)$code),'brand'=>$p->brandRelation?->name??''];
            if(count($cards)>=6)break;
        }
        return $cards;
    }
    private function like(string $s): string {
        return '%'.str_replace(['\\','%','_'],['\\\\','\\%','\\_'],$s).'%';
    }
    private function fetch($query,string $sort,string $term,array $ids=[]){
        $query->select(['products.id','products.name','products.ean','products.minsan','products.brand_id',
            'products.product_group_id','products.image','products.price','products.stock'])
            ->selectRaw(self::PRICE.' AS assistant_price')
            ->with(['brandRelation:id,name','productGroup:id,image']);
        if ($sort==='price_asc'||$sort==='price_desc') $query->orderBy('assistant_price',$sort==='price_asc'?'asc':'desc');
        elseif ($ids) $query->orderByRaw('FIELD(products.id,'.implode(',',array_map('intval',$ids)).')');
        elseif ($term!=='') $query->orderByRaw('CASE WHEN products.name = ? THEN 0 WHEN products.name LIKE ? THEN 1 ELSE 2 END',[$term,$term.'%']);
        $query->orderBy('products.id');
        return $query->limit(60)->get();
    }
}
