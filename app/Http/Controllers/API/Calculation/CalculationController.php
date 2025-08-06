<?php

namespace App\Http\Controllers\API\Calculation;

use App\Http\Controllers\Controller;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class CalculationController extends Controller
{
    use ApiResponse;

    public function calculate(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:0',
            'term_months' => 'required|integer|min:1',
            'interest_rate' => 'required|numeric|min:0',
        ]);

        $result = $this->calculateLoanDetails(
            $request->amount,
            $request->term_months,
            $request->interest_rate
        );

        return $this->ok('Calculation result', $result);
    }


    public function calculateLoanDetails(float $loanAmount, int $loanTermMonths, float $annualInterestRate): array
    {
        // Convert annual interest rate to monthly decimal
        $monthlyInterestRate = $annualInterestRate / 100 / 12;

        // Total number of payments
        $n = $loanTermMonths;

        // Edge case: if interest rate is 0
        if ($monthlyInterestRate == 0) {
            $monthlyPayment = $loanAmount / $n;
        } else {
            // Amortization formula
            $monthlyPayment = $loanAmount * ($monthlyInterestRate * pow(1 + $monthlyInterestRate, $n)) / (pow(1 + $monthlyInterestRate, $n) - 1);
        }

        // Total paid and interest
        $totalPaid = $monthlyPayment * $n;
        $totalInterest = $totalPaid - $loanAmount;

        return [
            'monthly_payment' => round($monthlyPayment, 2),
            'total_paid' => round($totalPaid, 2),
            'total_interest' => round($totalInterest, 2),
            'principal' => round($loanAmount, 2),
            'term_months' => $loanTermMonths,
            'interest_rate' => $annualInterestRate,
        ];
    }

}
