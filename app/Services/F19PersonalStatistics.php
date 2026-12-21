<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Crypt;
class F19PersonalStatistics {
    public const SCOPE = 'catalog-health-v1';
    public const GUEST_KEY = 'f19_guest_personal_choice';
    private static function active($row): bool {
        return config('f19-analytics.personal_enabled') && $row && $row->enabled &&
            $row->version===config('f19-analytics.personal_version') &&
            $row->generation && $row->expires_at && now()->lt($row->expires_at);
    }
    private static function user($id) {
        return DB::table('users')->where('id',$id)->where('role','user')->whereNull('deleted_at');
    }
    public static function status(int $id): array {
        $row=DB::table('f19_personal_consents')->where('user_id',$id)->first();
        $active=self::active($row);
        return ['available'=>(bool)config('f19-analytics.personal_enabled'),'enabled'=>$active,
            'version'=>config('f19-analytics.personal_version'),
            'generation'=>$active?$row->generation:null,
            'scope'=>self::SCOPE,
            'products'=>[], 'terms'=>[],
            'expires_at'=>$active?$row->expires_at:null];
    }
    public static function change(int $id,bool $enabled,string $version,?string $scope=null): array {
        return DB::transaction(function() use($id,$enabled,$version,$scope) {
            abort_unless(self::user($id)->lockForUpdate()->first(),403);
            $row=DB::table('f19_personal_consents')->where('user_id',$id)->first();
            if ($enabled) {
                abort_unless(config('f19-analytics.personal_enabled') && $version===config('f19-analytics.personal_version') && $scope===self::SCOPE,409);
                if (!self::active($row)) {
                    self::erase($id);
                    DB::table('f19_personal_consents')->updateOrInsert(['user_id'=>$id],[
                        'enabled'=>true,'version'=>$version,'generation'=>(string)Str::uuid(),
                        'granted_at'=>now(),'revoked_at'=>null,'expires_at'=>now()->addDays((int)config('f19-analytics.personal_days',90))
                    ]);
                }
            } else {
                self::erase($id);
                DB::table('f19_personal_consents')->updateOrInsert(['user_id'=>$id],[
                    'enabled'=>false,'version'=>config('f19-analytics.personal_version'),
                    'generation'=>null,'revoked_at'=>now(),'expires_at'=>null
                ]);
            }
            return self::status($id);
        },3);
    }
    // Old guest preferences cannot grant this expanded, account-specific scope.
    public static function validGuestChoice($choice): bool { return false; }
    public static function claimGuest(int $id,$choice): array { return self::status($id); }

    // Only the rendered catalog can issue a web event. No raw search input is persisted.
    public static function issueWebEvent(int $id,string $event,$value,array $titles=[],?int $matchedProductId=null): ?string {
        if (!config('f19-analytics.personal_enabled')) return null;
        if ($event==='view') {
            if (!is_numeric($value) || (int)$value<1) return null;
            $dimension=(string)(int)$value;
        } elseif ($event==='search') {
            // Numeric queries are accepted only if the rendered results already proved an exact catalog-code match.
            $code=is_string($value)?trim($value):'';
            $dimension=$matchedProductId && preg_match('/\A[0-9]{6,14}\z/D',$code)
                ? 'code:'.$code : F19CatalogSearchTerm::fromTitles($value,$titles);
            if ($dimension==='other' || $dimension==='') return null;
        } else return null;
        try {
            return Crypt::encryptString(json_encode([
                'uid'=>$id,'event'=>$event,'dimension'=>$dimension,'issued'=>now()->timestamp,
            ],JSON_THROW_ON_ERROR));
        } catch (\Throwable $e) { return null; }
    }
    // Must run under users row lock for every grant, revoke, write or cleanup.
    private static function erase(int $id): void {
        DB::table('f19_personal_daily')->where('user_id',$id)->delete();
        if (Schema::hasTable('product_views')) DB::table('product_views')->where('user_id',$id)->delete();
    }
    public static function record(int $id,array $data,string $channel): void {
        // Web and new app events use server-issued encrypted catalog tokens.
        if (!in_array($channel,['web','app'],true)||!config('f19-analytics.personal_enabled')) return;
        $token=$data['token']??null; $generation=$data['generation']??null;
        if (!is_string($token)||strlen($token)>2048||!is_string($generation)||strlen($generation)!==36) return;
        try { $eventData=json_decode(Crypt::decryptString($token),true,512,JSON_THROW_ON_ERROR); }
        catch (\Throwable $e) { return; }
        if (!is_array($eventData)||($eventData['uid']??null)!==$id||!is_int($eventData['issued']??null)
            ||$eventData['issued']>now()->timestamp||$eventData['issued']<now()->subMinutes(5)->timestamp) return;
        $event=$eventData['event']??null; $dimension=$eventData['dimension']??null;
        if (!is_string($dimension)||$dimension===''||strlen($dimension)>80) return;
        if ($event==='view') {
            if (!ctype_digit($dimension)) return;
            $label=DB::table('products')->where('id',$dimension)->value('name');
            if (!is_string($label)||$label==='') return;
            $label=mb_substr($label,0,255);
        } elseif ($event==='search') {
            // Search terms are issued only from the public catalog vocabulary or actual results.
            $isCode=(bool)preg_match('/\Acode:[0-9]{6,14}\z/D',$dimension);
            if (!$isCode && (F19CatalogSearchTerm::normalise($dimension)!==$dimension||$dimension==='other')) return;
            $label=$isCode?substr($dimension,5):$dimension;
        } else return;
        DB::transaction(function() use($id,$event,$dimension,$generation,$channel,$label,$eventData) {
            if (!self::user($id)->lockForUpdate()->first()) return;
            $consent=DB::table('f19_personal_consents')->where('user_id',$id)->first();
            if (!self::active($consent)||!hash_equals((string)$consent->generation,$generation)
                ||!$consent->granted_at||$eventData['issued']<\Illuminate\Support\Carbon::parse($consent->granted_at)->timestamp) return;
            DB::statement('INSERT INTO f19_personal_daily (user_id,day,channel,metric,dimension,label,hits) VALUES (?,?,?,?,?,?,1) ON DUPLICATE KEY UPDATE hits=hits+1',
                [$id,now('Europe/Rome')->toDateString(),$channel,$event,$dimension,$label]);
        },3);
    }
    public static function cleanup(): void {
        if (!Schema::hasTable('f19_personal_consents')) return;
        DB::table('f19_personal_consents as c')->leftJoin('users as u','u.id','=','c.user_id')
            ->where('c.enabled',true)->where(function($q){
                $q->where('c.expires_at','<=',now())->orWhereNull('c.expires_at')->orWhereNotNull('u.deleted_at')->orWhereNull('u.id')
                    ->orWhere('c.version','!=',config('f19-analytics.personal_version'));
            })->select('c.user_id')->chunkById(200,function($rows){
                foreach($rows as $item) DB::transaction(function() use($item){
                    $user=DB::table('users')->where('id',$item->user_id)->lockForUpdate()->first();
                    $row=DB::table('f19_personal_consents')->where('user_id',$item->user_id)->first();
                    if (!$row||!$row->enabled) return;
                    if ($user && !$user->deleted_at && self::active($row)) return;
                    self::erase($item->user_id);
                    DB::table('f19_personal_consents')->where('user_id',$item->user_id)->update(['enabled'=>false,'generation'=>null,'expires_at'=>null,'revoked_at'=>now()]);
                },3);
            },'c.user_id','user_id');
        DB::table('f19_personal_daily')->where('day','<',now('Europe/Rome')->subDays(89)->toDateString())->delete();
    }
}
