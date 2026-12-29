<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\{F19GiftCards as Gift,F19OrderBalance as Balance};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class F19MobileGiftController extends Controller {
    private function customer(Request $r):int{
        abort_unless($r->user()?->role==='user'&&$r->user()->deleted_at===null,403);
        abort_unless(Schema::hasTable('f19_gift_cards')&&Balance::ready(),503,'Gift Card temporaneamente non disponibili.');
        return (int)$r->user()->id;
    }
    public function index(Request $r){
        $uid=$this->customer($r);$s=Gift::settings();
        $p=Gift::table()->where('buyer_id',$uid)->orderByDesc('id')->paginate(10,['amount_cents','status','created_at','deliver_at','sent_at'],'purchases');
        $d=Gift::table()->where('redeemed_by',$uid)->orderByDesc('id')->paginate(10,['amount_cents','redeemed_at'],'redeemed');
        return response()->json(['purchase_enabled'=>Gift::visible(),'balance_cents'=>Balance::balance($uid),
            'min_cents'=>(int)($s->min_cents??0),'max_cents'=>(int)($s->max_cents??0),
            'presets'=>array_values(array_filter(array_map('intval',explode(',',(string)($s->presets??''))),fn($c)=>$c>0&&$c>=($s->min_cents??0)&&$c<=($s->max_cents??0))),
            'purchases'=>$p->items(),'purchases_more'=>$p->hasMorePages(),
            'redeemed'=>$d->items(),'redeemed_more'=>$d->hasMorePages()])->header('Cache-Control','private, no-store');
    }
    public function redeem(Request $r){
        $uid=$this->customer($r);$v=$r->validate(['code'=>'required|string|max:80']);
        Gift::redeem($uid,$v['code']);
        return response()->json(['success'=>true,'balance_cents'=>Balance::balance($uid)])->header('Cache-Control','private, no-store');
    }
}
