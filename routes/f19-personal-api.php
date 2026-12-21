<?php
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Services\F19PersonalStatistics;
use App\Http\Middleware\Farmacia19ApiToken;
Route::prefix('v1/account/personal-statistics')->middleware([Farmacia19ApiToken::class,'throttle:120,1'])->group(function () {
    Route::get('/', function(Request $r) {
        abort_unless($r->user()->role==='user' && !$r->user()->deleted_at,403);
        $status=F19PersonalStatistics::status((int)$r->user()->id);
        // Until Flutter shows the new consent notice, it cannot grant or collect the expanded scope.
        $status['available']=false;
        $status['products']=[]; $status['terms']=[];
        return response()->json($status)->header('Cache-Control','private,no-store');
    });
    Route::post('/', function(Request $r) {
        abort_unless($r->user()->role==='user' && !$r->user()->deleted_at,403);
        $data=$r->validate(['enabled'=>'required|boolean','version'=>'required|string|max:32']);
        abort_if($data['enabled'],409);
        $status=F19PersonalStatistics::change((int)$r->user()->id,false,$data['version']);
        $status['available']=false;
        return response()->json($status)->header('Cache-Control','private,no-store');
    });
    Route::post('/event', function(Request $r) {
        abort_unless($r->user()->role==='user' && !$r->user()->deleted_at,403);
        if (strlen($r->getContent())<=1024) F19PersonalStatistics::record($r->user()->id,$r->only(['event','dimension','generation']),'app');
        return response()->noContent()->header('Cache-Control','private,no-store');
    });
});

// Native app: new explicitly disclosed consent, no migration of old local choices.
Route::prefix('v1/account/personal-statistics/app')->middleware([Farmacia19ApiToken::class,'throttle:120,1'])->group(function () {
    $reply=static fn(array $data)=>response()->json($data)->header('Cache-Control','private, no-store');
    $validProof=static function(Request $r,array $state): bool {
        if (!$state['enabled'] || !$state['generation']) return false;
        $proof=$r->header('X-F19-App-Proof','');
        if (!is_string($proof)||strlen($proof)>2048||$proof==='') return false;
        try {
            $p=json_decode(\Illuminate\Support\Facades\Crypt::decryptString($proof),true,512,JSON_THROW_ON_ERROR);
            return is_array($p) && ($p['kind']??null)==='native-v1'
                && ($p['uid']??null)===(int)$r->user()->id
                && is_string($p['generation']??null) && hash_equals($state['generation'],$p['generation']);
        } catch (\Throwable $e) { return false; }
    };
    Route::get('/preference', function(Request $r) use($reply,$validProof) {
        abort_unless($r->user()->role==='user' && !$r->user()->deleted_at,403);
        $state=F19PersonalStatistics::status((int)$r->user()->id);
        return $reply(['available'=>$state['available'],'enabled'=>$validProof($r,$state),
            'account_enabled'=>$state['enabled'],'version'=>$state['version'],'scope'=>$state['scope']]);
    });
    Route::post('/preference', function(Request $r) use($reply) {
        abort_unless($r->user()->role==='user' && !$r->user()->deleted_at,403);
        $data=$r->validate(['enabled'=>'required|boolean','version'=>'required|string|max:32',
            'scope'=>'nullable|string|max:32','notice'=>'required|string|in:native-v1']);
        $id=(int)$r->user()->id;
        $state=F19PersonalStatistics::change($id,(bool)$data['enabled'],$data['version'],$data['scope']??null);
        $proof=$state['enabled'] ? \Illuminate\Support\Facades\Crypt::encryptString(json_encode([
            'kind'=>'native-v1','uid'=>$id,'generation'=>$state['generation']
        ],JSON_THROW_ON_ERROR)) : null;
        return $reply(['available'=>$state['available'],'enabled'=>$state['enabled'],'version'=>$state['version'],
            'scope'=>$state['scope'],'proof'=>$proof]);
    })->middleware('throttle:20,1');
    Route::post('/event', function(Request $r) use($validProof) {
        abort_unless($r->user()->role==='user' && !$r->user()->deleted_at,403);
        $empty=static fn()=>response()->noContent()->header('Cache-Control','private,no-store');
        if (strlen($r->getContent())>1024) return $empty();
        $id=(int)$r->user()->id;
        $state=F19PersonalStatistics::status($id);
        if (!$validProof($r,$state)) return $empty();
        $data=$r->validate(['event'=>'required|in:view,search','id'=>'required|integer|min:1',
            'term'=>'nullable|string|max:40']);
        // Only product identifiers and a term confirmed by the public catalog are accepted.
        $product=\Illuminate\Support\Facades\DB::table('products')->where('id',$data['id'])
            ->first(['id','name','ean','minsan']);
        if (!$product) return $empty();
        $event=$data['event'];
        $term=$data['term']??'';
        $code=$event==='search' && preg_match('/\A[0-9]{6,14}\z/D',$term)
            && in_array($term,[(string)$product->ean,(string)$product->minsan],true);
        if ($event==='search' && !$code && !\App\Services\F19CatalogSearchTerm::catalogMatch($term,(string)$product->name)) return $empty();
        $token=F19PersonalStatistics::issueWebEvent($id,$event,$event==='view'?(int)$product->id:$term,
            [(string)$product->name],$code?(int)$product->id:null);
        if ($token) F19PersonalStatistics::record($id,['token'=>$token,'generation'=>$state['generation']],'app');
        return $empty();
    });
});
