<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class KprSimulationController extends Controller
{
    public function __invoke(Request $request)
    {
        $inputs = array_filter(
            $request->only(['price', 'down_payment', 'annual_rate', 'years']),
            'is_scalar',
        );
        $inputs['tiers'] = $request->input('tiers', []);
        foreach (['price', 'down_payment'] as $field) {
            if (preg_match('/^\d{1,3}(\.\d{3})+$/D', (string) ($inputs[$field] ?? ''))) {
                $inputs[$field] = str_replace('.', '', $inputs[$field]);
            }
        }

        $validator = Validator::make($inputs, [
            'price' => ['required', 'integer', 'min:1', 'max:99999999999999'],
            'down_payment' => ['required', 'integer', 'min:0', 'lt:price'],
            'annual_rate' => ['required', 'numeric', 'between:0,100'],
            'years' => ['required', 'integer', 'between:1,50'],
            'tiers' => ['array', 'max:10'],
            'tiers.*' => ['required', 'array:start_year,rate'],
            'tiers.*.start_year' => ['required', 'integer', 'min:2', 'lte:years', 'distinct'],
            'tiers.*.rate' => ['required', 'numeric', 'between:0,100'],
        ], [], [
            'price' => 'harga properti',
            'down_payment' => 'uang muka',
            'annual_rate' => 'suku bunga tahunan',
            'years' => 'tenor',
            'tiers' => 'tahap bunga',
            'tiers.*.start_year' => 'tahun mulai',
            'tiers.*.rate' => 'suku bunga tahap',
        ]);

        if ($validator->fails()) {
            return to_route($request->user()->role.'.kpr')->withErrors($validator)->withInput($inputs);
        }

        $values = $validator->validated();
        $principal = $values['price'] - $values['down_payment'];
        $rates = [1 => $values['annual_rate']];
        foreach ($values['tiers'] as $tier) {
            $rates[(int) $tier['start_year']] = $tier['rate'];
        }
        $years = (int) $values['years'];
        $result = $this->amortize($principal, $years, $rates);
        $comparisonTerms = array_unique([5, 10, 15, 20, 25, 30, $years]);
        sort($comparisonTerms);
        $comparisons = [];
        foreach ($comparisonTerms as $term) {
            $comparisons[$term] = $this->payment($principal, $term * 12, $values['annual_rate'] / 1200);
        }

        return view('dashboard.kpr', [
            'values' => $values,
            'principal' => $principal,
            'comparisons' => $comparisons,
            ...$result,
        ]);
    }

    private function amortize(int $principal, int $years, array $rates): array
    {
        $months = $years * 12;
        $balance = $principal;
        $monthlyRate = 0;
        $payment = 0;
        $schedule = [];
        $stages = [];
        $totalInterest = 0;

        for ($month = 1; $month <= $months; $month++) {
            $year = intdiv($month - 1, 12) + 1;
            if (($month - 1) % 12 === 0 && isset($rates[$year])) {
                $monthlyRate = $rates[$year] / 1200;
                $payment = $this->payment($balance, $months - $month + 1, $monthlyRate);
                $stages[$year] = ['rate' => $rates[$year], 'payment' => $payment];
            }

            $interest = $balance * $monthlyRate;
            $paidPrincipal = $month === $months ? $balance : min($balance, max(0, $payment - $interest));
            $balance -= $paidPrincipal;
            $totalInterest += $interest;
            $schedule[$year][$month] = [
                'payment' => $paidPrincipal + $interest,
                'principal' => $paidPrincipal,
                'interest' => $interest,
                'balance' => $balance,
            ];
        }

        return [
            'monthlyPayment' => $stages[1]['payment'],
            'totalInterest' => $totalInterest,
            'totalPayments' => $principal + $totalInterest,
            'stages' => $stages,
            'schedule' => $schedule,
        ];
    }

    private function payment(float $balance, int $months, float $monthlyRate): float
    {
        return $monthlyRate == 0
            ? $balance / $months
            : $balance * ($monthlyRate / -expm1(-$months * log1p($monthlyRate)));
    }
}
