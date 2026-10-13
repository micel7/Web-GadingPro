<?php

namespace App\Http\Controllers;

use App\Models\AgentRevenue;
use App\Models\Property;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RevenueController extends Controller
{
    public function index()
    {
        return view('dashboard.revenues', [
            'revenues' => AgentRevenue::with('agent')->latest()->paginate(20),
            'agents' => User::where('role', 'agent')->orderBy('name')->pluck('name', 'id')->all(),
            'totals' => AgentRevenue::where('status', 'selesai')
                ->selectRaw(
                    'COALESCE(SUM(deal_price),0) as deals, COALESCE(SUM(fee_amount),0) as fees',
                )
                ->first(),
        ]);
    }

    private function data(Request $r): array
    {
        return $r->validate([
            'agent_id' => ['required', Rule::exists('users', 'id')->where('role', 'agent')],
            'status' => 'required|in:proses,selesai,batal',
            'transaction_type' => 'required|in:sell,rent',
            'property_type' => ['required', Rule::in(Property::TYPES)],
            'address' => 'required|string|max:255',
            'deal_price' => 'required|numeric|min:1|max:99999999999999',
            'contract_date' => ['nullable', 'date', Rule::requiredIf($r->status === 'selesai')],
            'rental_months' => [
                'nullable',
                'integer',
                'min:1',
                'max:1200',
                Rule::requiredIf($r->transaction_type === 'rent'),
            ],
            'fee_percent' => 'required|numeric|min:0|max:100',
            'fee_amount' => 'required|numeric|min:0|max:99999999999999',
        ]);
    }

    public function store(Request $r)
    {
        $data = $this->data($r);
        if ($data['transaction_type'] === 'sell') {
            $data['rental_months'] = null;
        }
        AgentRevenue::create($data);

        return back()->with('success', 'Omzet agent dicatat.');
    }

    public function update(Request $r, AgentRevenue $revenue)
    {
        $data = $this->data($r);
        if ($data['transaction_type'] === 'sell') {
            $data['rental_months'] = null;
        }
        $revenue->update($data);

        return back()->with('success', 'Omzet diperbarui.');
    }
}
