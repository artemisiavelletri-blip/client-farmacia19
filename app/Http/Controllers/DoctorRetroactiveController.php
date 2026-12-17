<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\Brand;
use App\Services\DoctorRetroactiveService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DoctorRetroactiveController extends Controller
{
    private function criteria(Request $request): array
    {
        return $request->validate([
            'from'=>['required','date_format:Y-m-d'],
            'to'=>['required','date_format:Y-m-d','after_or_equal:from','before_or_equal:'.today()->toDateString()],
            'scope'=>['required',Rule::in(['all','brand','product'])],
            'brand_id'=>['exclude_unless:scope,brand','required','integer','exists:brands,id'],
            'product_id'=>['exclude_unless:scope,product','required','integer','min:1','exists:products,id'],
            'rate'=>['required','numeric','min:0','max:100','regex:/^\d{1,3}(\.\d{1,2})?$/'],
            'payments'=>['required',Rule::in(['unpaid','all'])],
        ]);
    }

    public function screen(Request $request, Doctor $doctor)
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable(DoctorRetroactiveService::TABLE)) {
            return redirect()->route('doctorsview',['id'=>$doctor->token])->withErrors(['retroactive'=>'Eseguire prima la migrazione del ricalcolo commissioni.']);
        }
        $service=app(DoctorRetroactiveService::class);
        $preview=null;
        $data=['from'=>now()->startOfMonth()->toDateString(),'to'=>today()->toDateString(),
            'scope'=>'brand','rate'=>$doctor->percentage,'payments'=>'unpaid'];
        if ($request->boolean('preview')) {
            $data=$this->criteria($request);
            $preview=$service->preview($doctor,$data);
        }
        // Only previously sold products, no catalog-wide select.
        $products=DB::table('order_items as i')->join('orders as o','o.id','=','i.order_id')
            ->join('products as p','p.id','=','i.product_id')
            ->where('o.prescriber_id',$doctor->token)->where('o.status','!=','cancelled')
            ->select('p.id','p.name')->distinct()->orderBy('p.name')->get();
        $brands=Brand::orderBy('name')->get(['id','name']);
        $history=DB::table(DoctorRetroactiveService::TABLE)->where('doctor_id',$doctor->id)
            ->selectRaw('batch_id, MAX(created_at) as created_at, MAX(new_rate) as rate, MAX(scope) as scope, MAX(scope_id) as scope_id, MAX(period_from) as period_from, MAX(period_to) as period_to, COUNT(*) as lines, SUM(new_cents-old_cents) as delta')
            ->groupBy('batch_id')->orderByDesc('created_at')->limit(30)->get();
        return response()->view('doctors.retroactive',compact('doctor','data','preview','products','brands','history'))
            ->header('Cache-Control','private, no-store');
    }

    public function store(Request $request, Doctor $doctor)
    {
        $data=$this->criteria($request);
        if (!\Illuminate\Support\Facades\Schema::hasTable(DoctorRetroactiveService::TABLE)) {
            return redirect()->route('doctorsview',['id'=>$doctor->token])->withErrors(['retroactive'=>'Eseguire prima la migrazione del ricalcolo commissioni.']);
        }
        $request->validate(['fingerprint'=>['required','regex:/^[a-f0-9]{64}$/'],'confirm_recalc'=>['required','accepted']]);
        $count=app(DoctorRetroactiveService::class)->apply($doctor,$data,$request->input('fingerprint'),(string)$request->user()->getAuthIdentifier());
        return redirect()->route('doctorsview',['id'=>$doctor->token,'type'=>'custom','from'=>$data['from'],'to'=>$data['to']])
            ->with('success',"$count righe ricalcolate. Controlla il saldo da pagare prima di registrare una liquidazione.");
    }
}
