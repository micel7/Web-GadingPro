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
        $validator = Validator::make($inputs, [
            'price' => ['required', 'integer', 'min:1', 'max:99999999999999'],
            'down_payment' => ['required', 'integer', 'min:0', 'lt:price'],
            'annual_rate' => ['required', 'numeric', 'between:0,100'],
            'years' => ['required', 'integer', 'between:1,50'],
        ], [], [
            'price' => 'harga properti',
            'down_payment' => 'uang muka',
            'annual_rate' => 'suku bunga tahunan',
            'years' => 'tenor',
        ]);

        if ($validator->fails()) {
            return to_route($request->user()->role.'.kpr')->withErrors($validator)->withInput($inputs);
        }

        $values = $validator->validated();
        $principal = $values['price'] - $values['down_payment'];
        $months = $values['years'] * 12;
        $monthlyRate = $values['annual_rate'] / 1200;
        $monthlyPayment = $monthlyRate == 0
            ? $principal / $months
            : $principal * ($monthlyRate / -expm1(-$months * log1p($monthlyRate)));
        $totalPayments = $monthlyPayment * $months;

        return view('dashboard.kpr', [
            'values' => $values,
            'principal' => $principal,
            'monthlyPayment' => $monthlyPayment,
            'totalInterest' => max(0, $totalPayments - $principal),
            'totalPayments' => $totalPayments,
        ]);
    }
}
