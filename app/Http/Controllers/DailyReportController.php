<?php

namespace App\Http\Controllers;

use App\Exports\DailyReportsExport;
use App\Models\ChecklistTemplate;
use App\Models\DailyReport;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class DailyReportController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $query = DailyReport::with(['user', 'verifier'])->latest();

        if (!DailyReport::canViewAllReports($user->role)) {
            $query->where('user_id', $user->id);
        }

        $reports = $query->paginate(10);
        $canViewCash = DailyReport::canViewCashFigures($user->role);

        return view('daily_reports.index', compact('reports', 'canViewCash'));
    }

    public function create()
    {
        $role = auth()->user()->role;
        $sectionRules = DailyReport::sectionRulesForRole($role);
        $roleDisplayName = DailyReport::roleDisplayName($role);
        $visibleSectionCount = count(array_filter($sectionRules, fn ($r) => $r !== false));

        $firstOpenSection = 'piket';
        foreach (['piket', 'kasir', 'barang_datang', 'cek_aset', 'absensi', 'foto', 'ceklis_sore'] as $key) {
            if (!empty($sectionRules[$key])) {
                $firstOpenSection = $key;
                break;
            }
        }

        $templates = ChecklistTemplate::where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->groupBy('section');

        return view('daily_reports.form', compact(
            'templates',
            'sectionRules',
            'roleDisplayName',
            'visibleSectionCount',
            'firstOpenSection'
        ));
    }

    public function store(Request $request)
    {
        $role = auth()->user()->role;
        $rules = DailyReport::sectionRulesForRole($role);

        $validation = [
            'date' => 'required|date',
            'foto1' => 'nullable|image|max:2048',
            'foto2' => 'nullable|image|max:2048',
            'foto3' => 'nullable|image|max:2048',
        ];

        $textSections = ['piket', 'barang_datang', 'cek_aset', 'absensi', 'ceklis_sore'];
        foreach ($textSections as $field) {
            if ($rules[$field] === 'required') {
                $validation[$field] = 'required|string';
            } elseif ($rules[$field] === 'optional') {
                $validation[$field] = 'nullable|string';
            }
        }

        if ($rules['kasir'] !== false) {
            $cashRule = $rules['kasir'] === 'required' ? 'required|numeric|min:0' : 'nullable|numeric|min:0';
            $validation['uang_kecil'] = $cashRule;
            $validation['uang_besar'] = $cashRule;
            $validation['transfer'] = $cashRule;
        }

        $request->validate($validation);

        $fotoPaths = [];
        for ($i = 1; $i <= 3; $i++) {
            $field = 'foto' . $i;
            if ($request->hasFile($field)) {
                $fotoPaths[$field] = $request->file($field)->store('reports', 'public');
            }
        }

        $uangKecil = $rules['kasir'] !== false ? (float) $request->input('uang_kecil', 0) : 0.0;
        $uangBesar = $rules['kasir'] !== false ? (float) $request->input('uang_besar', 0) : 0.0;
        $transfer = $rules['kasir'] !== false ? (float) $request->input('transfer', 0) : 0.0;
        $totalKasir = $uangKecil + $uangBesar + $transfer;

        $reportData = [
            'submitted_role' => $role,
            'piket' => $rules['piket'] !== false ? ($request->input('piket') ?: '-') : null,
            'laporan_kasir' => [
                'uang_kecil' => $uangKecil,
                'uang_besar' => $uangBesar,
                'transfer' => $transfer,
                'total_kasir' => $totalKasir,
            ],
            'barang_datang' => $rules['barang_datang'] !== false ? ($request->input('barang_datang') ?: '-') : null,
            'cek_aset' => $rules['cek_aset'] !== false ? ($request->input('cek_aset') ?: '-') : null,
            'absensi' => $rules['absensi'] !== false ? ($request->input('absensi') ?: '-') : null,
            'foto' => $fotoPaths,
            'ceklis_sore' => $rules['ceklis_sore'] !== false ? ($request->input('ceklis_sore') ?: '-') : null,
            'checked_items' => $request->input('checked_items', []),
        ];

        DailyReport::create([
            'user_id' => auth()->id(),
            'date' => $request->date,
            'verification_code' => strtoupper(Str::random(8)),
            'report_data' => $reportData,
        ]);

        return redirect()->route('daily-reports.index')->with('success', 'Laporan harian berhasil dikirim. Tunggu verifikasi Admin.');
    }

    public function verify(Request $request, DailyReport $dailyReport)
    {
        $request->validate(['code' => 'required|string']);

        if (strtoupper(trim($request->code)) !== $dailyReport->verification_code) {
            return back()->with('error', 'Kode verifikasi salah!');
        }

        $dailyReport->update([
            'status' => 'verified',
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ]);

        return back()->with('success', 'Laporan berhasil diverifikasi.');
    }

    public function export()
    {
        return Excel::download(new DailyReportsExport, 'Laporan_Harian_' . date('Y-m-d') . '.xlsx');
    }

    public function posSummary(Request $request)
    {
        $date = $request->get('date', date('Y-m-d'));

        $openingCash = (float) \App\Models\CashSession::whereDate('start_time', $date)->sum('opening_balance');
        $cashSales = (float) \App\Models\Payment::where('method', 'cash')
            ->whereHas('sale', fn ($q) => $q->where('status', 'completed')->whereDate('created_at', $date))
            ->sum('amount');
        $transferSales = (float) \App\Models\Payment::whereIn('method', ['transfer', 'qris'])
            ->whereHas('sale', fn ($q) => $q->where('status', 'completed')->whereDate('created_at', $date))
            ->sum('amount');
        $qrisSales = (float) \App\Models\Payment::where('method', 'qris')
            ->whereHas('sale', fn ($q) => $q->where('status', 'completed')->whereDate('created_at', $date))
            ->sum('amount');

        return response()->json([
            'uang_kecil' => $openingCash,
            'uang_besar' => $cashSales,
            'transfer' => $transferSales,
            'qris' => $qrisSales,
        ]);
    }

    public function destroy(DailyReport $dailyReport)
    {
        $user = auth()->user();
        if (!in_array($user->role, ['owner', 'admin'], true) && (int) $dailyReport->user_id !== (int) $user->id) {
            abort(403, 'Anda tidak diizinkan menghapus laporan petugas lain.');
        }

        if ($dailyReport->status === 'verified') {
            return back()->with('error', 'Laporan yang sudah diverifikasi tidak dapat dihapus.');
        }

        $dailyReport->delete();
        return back()->with('success', 'Draft laporan harian berhasil dihapus.');
    }
}
