<?php

namespace App\Http\Controllers\Hr;

use App\Exports\PayrollExport;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\CashLedger;
use App\Models\EmployeeDebt;
use App\Models\Payroll;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class PayrollController extends Controller
{
    public function index(Request $request)
    {
        $query = Payroll::with('user')->latest('year')->latest('month');

        if ($request->filled('month')) {
            $query->where('month', $request->month);
        }
        if ($request->filled('year')) {
            $query->where('year', $request->year);
        }

        $summaryQuery = clone $query;
        $summaryBasic = (float) (clone $summaryQuery)->sum('basic_salary');
        $summaryAllowance = (float) (clone $summaryQuery)->sum('allowance');
        $summaryDeduction = (float) (clone $summaryQuery)->sum('deduction');
        $summaryNet = (float) (clone $summaryQuery)->sum('net_salary');

        $payrolls = $query->paginate(15)->withQueryString();
        $wallets = Wallet::where('is_active', true)->get();
        $employees = User::whereNotIn('role', ['owner', 'pelanggan'])->orderBy('name')->get();

        return view('hr.payroll.index', compact(
            'payrolls', 'wallets', 'employees',
            'summaryBasic', 'summaryAllowance', 'summaryDeduction', 'summaryNet'
        ));
    }

    public function updateSalaryConfig(Request $request, User $employee)
    {
        $request->validate([
            'monthly_salary' => 'required|numeric|min:0',
            'absence_deduction_per_day' => 'nullable|numeric|min:0',
            'daily_salary' => 'nullable|numeric|min:0',
        ]);

        $monthlySalary = (float) $request->monthly_salary;
        $dailySalary = $request->filled('daily_salary')
            ? (float) $request->daily_salary
            : ($monthlySalary > 0 ? round($monthlySalary / 26) : (float) ($employee->daily_salary ?? 100000));

        $employee->update([
            'monthly_salary' => $monthlySalary,
            'absence_deduction_per_day' => (float) ($request->absence_deduction_per_day ?? 0),
            'daily_salary' => $dailySalary,
        ]);

        return back()->with('success', 'Pengaturan gaji full & potongan bolos untuk ' . $employee->name . ' berhasil diperbarui.');
    }

    public function generate(Request $request)
    {
        $request->validate([
            'month' => 'required|integer|min:1|max:12',
            'year' => 'required|integer|min:2020',
            'working_days' => 'nullable|integer|min:1|max:31',
        ]);

        $month = (int) $request->month;
        $year = (int) $request->year;
        $workingDays = (int) ($request->working_days ?? 26);

        $users = User::whereNotIn('role', ['owner', 'pelanggan'])
            ->where(function ($q) {
                $q->whereNull('employee_status')->orWhere('employee_status', '!=', 'nonaktif');
            })
            ->get();
        $generatedCount = 0;

        foreach ($users as $user) {
            $processed = DB::transaction(function () use ($user, $month, $year, $workingDays) {
                $existing = Payroll::where('user_id', $user->id)
                    ->where('month', $month)
                    ->where('year', $year)
                    ->lockForUpdate()
                    ->first();

                if ($existing && $existing->status === 'paid') {
                    return false;
                }

                if ($existing) {
                    EmployeeDebt::where('payroll_id', $existing->id)
                        ->where('status', 'unpaid')
                        ->update(['payroll_id' => null]);
                }

                $attendances = Attendance::where('user_id', $user->id)
                    ->whereMonth('date', $month)
                    ->whereYear('date', $year)
                    ->get();

                $presentDays = $attendances->where('status', 'hadir')->count();
                $alphaDays = $attendances->where('status', 'alpha')->count();
                $totalHok = (float) $attendances->where('status', 'hadir')->sum('hok');
                $totalOvertimePay = (float) $attendances->sum('overtime_pay');

                $monthlyBase = (float) ($user->monthly_salary ?? 0);
                $dailySalary = (float) ($user->daily_salary ?? 100000);

                if ($monthlyBase > 0) {
                    // Gaji Full Bulanan dipasang Owner + Lembur
                    $basicSalary = $monthlyBase + $totalOvertimePay;
                    $penaltyPerDay = (float) ($user->absence_deduction_per_day ?? 0) > 0
                        ? (float) $user->absence_deduction_per_day
                        : round($monthlyBase / $workingDays);
                } else {
                    // Mode Harian (HOK) + Lembur
                    $basicSalary = ($totalHok * $dailySalary) + $totalOvertimePay;
                    $penaltyPerDay = (float) ($user->absence_deduction_per_day ?? 0) > 0
                        ? (float) $user->absence_deduction_per_day
                        : $dailySalary;
                }

                $alphaDeduction = $alphaDays * $penaltyPerDay;

                // Hanya hitung kasbon yang belum ditautkan ke slip gaji lain; ditautkan ke draft agar kasbon baru setelah generate tidak ikut terlunasi gratis
                $eligibleDebts = EmployeeDebt::where('user_id', $user->id)
                    ->where('status', 'unpaid')
                    ->whereNull('payroll_id')
                    ->lockForUpdate()
                    ->get();

                $allowance = $existing ? (float) $existing->allowance : 0;
                $debtDeduction = (float) $eligibleDebts->sum('amount');
                $totalDeduction = $alphaDeduction + $debtDeduction;
                $netSalary = max(0, $basicSalary + $allowance - $totalDeduction);

                $payroll = Payroll::updateOrCreate(
                    ['user_id' => $user->id, 'month' => $month, 'year' => $year],
                    [
                        'basic_salary' => $basicSalary,
                        'monthly_salary_base' => $monthlyBase,
                        'working_days' => $workingDays,
                        'present_days' => $presentDays,
                        'alpha_days' => $alphaDays,
                        'alpha_deduction' => $alphaDeduction,
                        'debt_deduction' => $debtDeduction,
                        'allowance' => $allowance,
                        'deduction' => $totalDeduction,
                        'net_salary' => $netSalary,
                        'status' => $existing?->status ?? 'draft',
                    ]
                );

                if ($eligibleDebts->isNotEmpty()) {
                    EmployeeDebt::whereIn('id', $eligibleDebts->pluck('id'))
                        ->update(['payroll_id' => $payroll->id]);
                }

                return true;
            });

            if ($processed) {
                $generatedCount++;
            }
        }

        return back()->with('success', "$generatedCount slip gaji berhasil digenerate/diperbarui (termasuk potongan bolos/alpha).");
    }

    public function updateBonus(Request $request, Payroll $payroll)
    {
        if ($payroll->status === 'paid') {
            return back()->with('error', 'Slip gaji yang sudah dibayar tidak dapat diubah lagi.');
        }

        $request->validate([
            'allowance' => 'required|numeric|min:0',
            'bonus_notes' => 'nullable|string|max:255',
        ]);

        $netSalary = max(0, (float) $payroll->basic_salary + (float) $request->allowance - (float) $payroll->deduction);

        $payroll->update([
            'allowance' => $request->allowance,
            'bonus_notes' => $request->bonus_notes,
            'net_salary' => $netSalary,
        ]);

        return back()->with('success', 'Bonus / insentif manual untuk ' . $payroll->user->name . ' berhasil diperbarui.');
    }

    public function markPaid(Request $request, Payroll $payroll)
    {
        $request->validate([
            'wallet_id' => 'nullable|exists:wallets,id',
        ]);

        $paidNow = DB::transaction(function () use ($request, $payroll) {
            $lockedPayroll = Payroll::with('user')->lockForUpdate()->findOrFail($payroll->id);
            if ($lockedPayroll->status === 'paid') {
                return false;
            }

            $lockedPayroll->update(['status' => 'paid']);

            // Hanya lunasi kasbon yang benar-benar terpotong pada slip gaji ini
            $debtBudget = (float) $lockedPayroll->debt_deduction;
            if ($debtBudget > 0) {
                $linkedDebts = EmployeeDebt::where('payroll_id', $lockedPayroll->id)
                    ->where('status', 'unpaid')
                    ->lockForUpdate()
                    ->get();

                if ($linkedDebts->isNotEmpty()) {
                    EmployeeDebt::whereIn('id', $linkedDebts->pluck('id'))->update(['status' => 'paid']);
                } else {
                    // Fallback aman jika payroll dibuat manual tanpa generate(): lunasi maksimal sebesar debt_deduction
                    $unlinkedDebts = EmployeeDebt::where('user_id', $lockedPayroll->user_id)
                        ->where('status', 'unpaid')
                        ->whereNull('payroll_id')
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->get();

                    $accumulated = 0.0;
                    $idsToSettle = [];
                    foreach ($unlinkedDebts as $debt) {
                        $debtAmount = (float) $debt->amount;
                        if ($accumulated + $debtAmount <= $debtBudget + 0.01) {
                            $idsToSettle[] = $debt->id;
                            $accumulated += $debtAmount;
                        }
                    }

                    if (!empty($idsToSettle)) {
                        EmployeeDebt::whereIn('id', $idsToSettle)->update([
                            'status' => 'paid',
                            'payroll_id' => $lockedPayroll->id,
                        ]);
                    }
                }
            }

            if ($lockedPayroll->net_salary > 0) {
                $walletId = $request->wallet_id ?: Wallet::where('is_active', true)->value('id');
                CashLedger::create([
                    'user_id' => auth()->id(),
                    'wallet_id' => $walletId,
                    'type' => 'out',
                    'category' => 'gaji',
                    'amount' => $lockedPayroll->net_salary,
                    'description' => "Pembayaran Gaji {$lockedPayroll->user->name} ({$lockedPayroll->month}/{$lockedPayroll->year})",
                    'reference_type' => Payroll::class,
                    'reference_id' => $lockedPayroll->id,
                    'date' => date('Y-m-d'),
                ]);
            }

            return $lockedPayroll->user->name;
        });

        if ($paidNow === false) {
            return back()->with('error', 'Slip gaji ini sudah berstatus Dibayar.');
        }

        return back()->with('success', 'Gaji ' . $paidNow . ' ditandai Dibayar dan tercatat ke Buku Kas.');
    }

    public function slip(Payroll $payroll)
    {
        $payroll->load('user');
        return view('hr.payroll.slip', compact('payroll'));
    }

    public function export(Request $request)
    {
        $query = Payroll::with('user')->latest('year')->latest('month');
        if ($request->filled('month')) {
            $query->where('month', $request->month);
        }
        if ($request->filled('year')) {
            $query->where('year', $request->year);
        }
        $rows = $query->get();

        return Excel::download(
            new PayrollExport($rows),
            'Rekap_Payroll_' . date('Y-m-d') . '.xlsx'
        );
    }
}
