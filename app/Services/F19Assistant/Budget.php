<?php
namespace App\Services\F19Assistant;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class Budget {
    public function reserve(object $settings, bool $test=false): array {
        $day=now('Europe/Rome')->toDateString();
        $month=substr($day,0,7).'-01';
        $rate=Settings::modelRate($settings->model);
        $estimate=(int)ceil(4096*$rate['in']+(int)$settings->max_output*$rate['out']);
        DB::transaction(function () use ($day,$month,$estimate,$settings,$test) {
            $current=DB::table('f19_ai_settings')->where('id',1)->lockForUpdate()->first();
            if (!$current || (!$test && !$current->enabled) || $current->model!==$settings->model || (int)$current->max_output!==(int)$settings->max_output) throw new RuntimeException('settings_changed');
            DB::table('f19_ai_usage')->insertOrIgnore(['day'=>$day]);
            $today=DB::table('f19_ai_usage')->where('day',$day)->first();
            $monthly=DB::table('f19_ai_usage')->whereBetween('day',[$month,$day])->selectRaw('COALESCE(SUM(calls),0) AS calls, COALESCE(SUM(cost_micro),0) AS cost')->first();
            if (self::limitReached($current, (int)$today->calls, (int)$monthly->calls, (int)$monthly->cost, $estimate)) {
                throw new RuntimeException('budget_limit');
            }
            DB::table('f19_ai_usage')->where('day',$day)->incrementEach(['calls'=>1,'cost_micro'=>$estimate]);
        },3);
        return ['day'=>$day,'estimate'=>$estimate,'rate'=>$rate];
    }
    /** Disable only the monetary ceiling. Daily/monthly request limits remain active. */
    public static function limitReached(object $settings, int $dailyCalls, int $monthlyCalls, int $costMicro, int $estimateMicro): bool {
        if ($dailyCalls >= (int)$settings->daily_limit || $monthlyCalls >= (int)$settings->monthly_limit) return true;
        return !(bool)($settings->unlimited_budget ?? false)
            && ($costMicro + $estimateMicro > (int)$settings->monthly_budget_micro);
    }

    // A chiamata incerta si conserva la prenotazione; niente retry automatico.
    public function finish(array $reservation, ?array $counts, bool $error): void {
        $delta=0;$input=0;$output=0;
        if ($counts!==null) {
            $input=max(0,(int)$counts['input']);$output=max(0,(int)$counts['output']);
            $actual=(int)ceil($input*$reservation['rate']['in']+$output*$reservation['rate']['out']);
            $delta=$actual-$reservation['estimate'];
        }
        DB::transaction(function () use ($reservation,$delta,$input,$output,$error) {
            DB::table('f19_ai_settings')->where('id',1)->lockForUpdate()->first();
            $row=DB::table('f19_ai_usage')->where('day',$reservation['day'])->lockForUpdate()->first();
            if (!$row) return;
            DB::table('f19_ai_usage')->where('day',$reservation['day'])->update([
                'cost_micro'=>max(0,(int)$row->cost_micro+$delta),
                'errors'=>(int)$row->errors+($error?1:0),
                'input_tokens'=>(int)$row->input_tokens+$input,
                'output_tokens'=>(int)$row->output_tokens+$output,
            ]);
        },3);
    }
}
