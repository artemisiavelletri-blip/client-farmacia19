<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
class F19PersonalStatistics {
    private static function active($row): bool {
        return config('f19-analytics.personal_enabled') && $row && $row->enabled &&
            $row->version===config('f19-analytics.personal_version') &&
            $row->expires_at && now()->lt($row->expires_at);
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
            'products'=>$active?array_values(array_map('strval',array_keys(config('f19-analytics.personal_products',[])))):[],
            'terms'=>$active?config('f19-analytics.personal_terms',[]):[],
            'expires_at'=>$active?$row->expires_at:null];
    }
    public static function change(int $id,bool $enabled,string $version): array {
        return DB::transaction(function() use($id,$enabled,$version) {
            abort_unless(self::user($id)->lockForUpdate()->first(),403);
            $row=DB::table('f19_personal_consents')->where('user_id',$id)->first();
            if ($enabled) {
                abort_unless(config('f19-analytics.personal_enabled') && $version===config('f19-analytics.personal_version'),409);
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
    public const GUEST_KEY = 'f19_guest_personal_choice';
    public static function validGuestChoice($choice): bool {
        return config('f19-analytics.personal_enabled') && is_array($choice)
            && ($choice['version']??null)===config('f19-analytics.personal_version')
            && is_int($choice['chosen_at']??null)
            && $choice['chosen_at']<=now()->timestamp
            && $choice['chosen_at']>now()->subDay()->timestamp;
    }
    // A guest's explicit choice applies once, to the next customer of the same session.
    // Never override a previous account decision, including an expired or revoked grant.
    public static function claimGuest(int $id,$choice): array {
        return DB::transaction(function() use ($id,$choice) {
            abort_unless(self::user($id)->lockForUpdate()->first(),403);
            $row=DB::table('f19_personal_consents')->where('user_id',$id)->first();
            if (!$row && self::validGuestChoice($choice)) {
                self::erase($id);
                $granted=\Illuminate\Support\Carbon::createFromTimestamp($choice['chosen_at'],config('app.timezone','UTC'));
                DB::table('f19_personal_consents')->insert([
                    'user_id'=>$id,'enabled'=>true,'version'=>$choice['version'],
                    'generation'=>(string)Str::uuid(),'granted_at'=>$granted,'revoked_at'=>null,
                    'expires_at'=>$granted->copy()->addDays((int)config('f19-analytics.personal_days',90)),
                ]);
            }
            return self::status($id);
        },3);
    }
    // Must run under users row lock for every grant, revoke, write or cleanup.
    private static function erase(int $id): void {
        DB::table('f19_personal_daily')->where('user_id',$id)->delete();
        if (Schema::hasTable('product_views')) DB::table('product_views')->where('user_id',$id)->delete();
    }
    public static function record(int $id,array $data,string $channel): void {
        if (!config('f19-analytics.personal_enabled')) return;
        $event=$data['event']??null; $dimension=$data['dimension']??null;
        $generation=$data['generation']??null; $label=$dimension;
        if (!is_string($dimension)||strlen($dimension)>80||!is_string($generation)||strlen($generation)!==36) return;
        if ($event==='search') {
            if (!in_array($dimension,config('f19-analytics.personal_terms',[]),true)) return;
        } elseif ($event==='view') {
            $approved=config('f19-analytics.personal_products',[]);
            if (!ctype_digit($dimension)||!isset($approved[$dimension])||!is_string($approved[$dimension])) return;
            $name=DB::table('products')->where('id',$dimension)->value('name');
            if ($name!==$approved[$dimension]||mb_strlen($name)>255) return;
            $label=$name;
        } else return;
        DB::transaction(function() use($id,$event,$dimension,$generation,$channel,$label) {
            if (!self::user($id)->lockForUpdate()->first()) return;
            $consent=DB::table('f19_personal_consents')->where('user_id',$id)->first();
            if (!self::active($consent)||!hash_equals((string)$consent->generation,$generation)) return;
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
