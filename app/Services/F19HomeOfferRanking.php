<?php
namespace App\Services;

/** Pure ranking: fixed ceilings make the score comparable between rotations. */
class F19HomeOfferRanking
{
    public function score(object $p, int $sold, int $views, bool $recent): array
    {
        $discount = max(0, 100 * (1 - (float)$p->discountPrice / (float)$p->price));
        $parts = [
            'discount'=>30 * min(1, $discount / 50),
            'stock'=>25 * min(1, max(0,(int)$p->stock) / 20),
            'sales'=>20 * min(1, max(0,$sold) / 20),
            'interest'=>15 * min(1, max(0,$views) / 50),
            'novelty'=>$recent ? 0 : 10,
        ];
        return ['id'=>(int)$p->id,'brand'=>(int)$p->brand_id,'category'=>(int)$p->category_id,
            'score'=>round(array_sum($parts),2),'discount'=>round($discount,2),'stock'=>(int)$p->stock,
            'sold'=>$sold,'interest'=>$views,'recent'=>$recent,'pinned'=>false];
    }

    /** Keep pinned / current valid rows first. Prefer new products; relax group caps only if needed. */
    public function select(array $rows, array $pinned, array $keep, int $limit): array
    {
        usort($rows, fn($a,$b)=>($b['score'] <=> $a['score']) ?: ($a['id'] <=> $b['id']));
        $byId=array_column($rows,null,'id');
        $out=[]; $brands=[]; $categories=[];
        $add=function($row) use (&$out,&$brands,&$categories,$limit) {
            if (count($out)>=$limit || isset($out[$row['id']])) return;
            $out[$row['id']]=$row;
            if ($row['brand']) $brands[$row['brand']]=($brands[$row['brand']]??0)+1;
            if ($row['category']) $categories[$row['category']]=($categories[$row['category']]??0)+1;
        };
        foreach ($pinned as $id) if (isset($byId[$id])) {
            $row=$byId[$id];$row['pinned']=true;$add($row);
        }
        foreach ($keep as $id) if (isset($byId[$id])) $add($byId[$id]);
        $brandCap=max(1,(int)ceil($limit/6)); $categoryCap=max(1,(int)ceil($limit/3));
        // Prefer variety and fresh offers; if there are too few, first relax the
        // recency condition, then the caps. Never relax eligibility.
        foreach ([[false,true],[true,true],[false,false],[true,false]] as [$allowRecent,$caps]) {
            foreach ($rows as $row) {
                if (count($out)>=$limit) break 2;
                if (!$allowRecent && $row['recent']) continue;
                if ($caps && (($row['brand'] && ($brands[$row['brand']]??0)>=$brandCap)
                    || ($row['category'] && ($categories[$row['category']]??0)>=$categoryCap))) continue;
                $add($row);
            }
        }
        return array_values($out);
    }
}
