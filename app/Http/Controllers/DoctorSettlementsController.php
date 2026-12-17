<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Services\DoctorSettlementService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DoctorSettlementsController extends Controller
{
    public function index($id, DoctorSettlementService $service)
    {
        $doctor = Doctor::where('token', $id)->firstOrFail();
        $history = $service->history($doctor);
        $rows = $service->historyRows($history->getCollection()->pluck('id'));
        return response()->view('doctors.settlements', compact('doctor', 'history', 'rows'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, $id, DoctorSettlementService $service)
    {
        $doctor = Doctor::where('token', $id)->firstOrFail();
        if ($request->input('action') === 'retroactive') return app(DoctorRetroactiveController::class)->store($request,$doctor);
        $data = $request->validate([
            'mode' => ['required', Rule::in(['selected', 'period'])],
            'order_ids' => ['exclude_unless:mode,selected', 'required', 'array', 'min:1', 'max:10'],
            'order_ids.*' => ['exclude_unless:mode,selected', 'integer', 'min:1', 'distinct'],
            'from' => ['nullable', 'required_with:to', 'date_format:Y-m-d'],
            'to' => ['nullable', 'required_with:from', 'date_format:Y-m-d', 'after_or_equal:from'],
            'paid_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.today()->toDateString()],
            'notes' => ['nullable', 'string', 'max:2000'],
            'expected_count' => ['required', 'integer', 'min:1'],
            'expected_cents' => ['required', 'integer', 'min:1', 'max:99999999999999'],
            'fingerprint' => ['exclude_unless:mode,period', 'required', 'regex:/^[a-f0-9]{64}$/'],
        ], [
            'paid_on.before_or_equal' => 'La data di pagamento non può essere futura.',
            'paid_on.required' => 'Indicare la data di pagamento.',
            'order_ids.required' => 'Selezionare almeno un ordine.',
        ]);
        $settlementId = $service->register($doctor, $data, (string) $request->user()->getAuthIdentifier());
        $filters = ['id' => $doctor->token, 'type' => 'tot', 'payment' => 'all'];
        if (!empty($data['from']) && !empty($data['to'])) {
            $filters = array_merge($filters, ['type' => 'custom', 'from' => $data['from'], 'to' => $data['to']]);
        }
        return redirect()->route('doctorsview', $filters)->with('success', 'Liquidazione #'.$settlementId.' registrata.');
    }

    public function destroy(Request $request, $id, $settlement, DoctorSettlementService $service)
    {
        $doctor = Doctor::where('token', $id)->firstOrFail();
        $request->validate(['confirm_void' => ['required', 'accepted']]);
        $service->void($doctor, (int) $settlement, (string) $request->user()->getAuthIdentifier());
        return redirect()->route('doctorssettlements', ['id' => $doctor->token])
            ->with('success', 'Liquidazione annullata. Le vendite ancora valide sono nuovamente da pagare.');
    }
}
