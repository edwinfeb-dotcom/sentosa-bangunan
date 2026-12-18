<?php

namespace App\Http\Controllers;

use App\Exports\DailyReportsExport;
use App\Models\ChecklistTemplate;
use App\Models\DailyReport;
use App\Models\PeriodLock;
use App\Services\Spreadsheet\OwnerWorkbookXlsmExporter;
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
        $todayAuthCode = in_array($user->role, ['owner', 'admin'], true)
            ? DailyReport::dailyEditAuthCode()
            : null;

        return view('daily_reports.index', compact('reports', 'canViewCash', 'todayAuthCode'));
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

        // Deteksi tugas terbawa (carried over) yang belum tercentang dari laporan hari sebelumnya
        $carriedOverTasks = collect();
        $previousReport = DailyReport::whereDate('date', '<', date('Y-m-d'))
            ->latest('date')
            ->latest('id')
            ->first();
        if ($previousReport) {
            $prevChecked = collect($previousReport->report_data['checked_items'] ?? []);
            foreach (['piket' => 'Piket', 'ceklis_sore' => 'Ceklis Sore'] as $secKey => $secPrefix) {
                foreach (($templates[$secKey] ?? collect()) as $tpl) {
                    $label = "[{$secPrefix}] {$tpl->title}";
                    if (!$prevChecked->contains($label)) {
                        $carriedOverTasks->push([
                            'section' => $secPrefix,
                            'title' => $tpl->title,
                            'label' => $label,
                            'from_date' => optional($previousReport->date)->format('d/m/Y') ?? '-',
                        ]);
                    }
                }
            }
        }

        return view('daily_reports.form', compact(
            'templates',
            'sectionRules',
            'roleDisplayName',
            'visibleSectionCount',
            'firstOpenSection',
            'carriedOverTasks'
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
            $validation['k1_amount'] = 'nullable|numeric|min:0';
            $validation['k2_amount'] = 'nullable|numeric|min:0';
            $validation['modal_minus_one'] = 'nullable|numeric|min:0';
            $validation['operasional_amount'] = 'nullable|numeric|min:0';
            $validation['tarik_tunai_agen'] = 'nullable|numeric|min:0';
        }
        $validation['retase_pasir_batu'] = 'nullable|numeric|min:0';

        $request->validate($validation);

        if ($activeLock = PeriodLock::activeLockForDate($request->date)) {
            return back()->withInput()->with('error', 'Tanggal laporan berada pada periode Tutup Buku (' . ($activeLock->reason ?: 'Dikunci Owner') . ').');
        }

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
                'k1_amount' => $rules['kasir'] !== false ? (float) $request->input('k1_amount', 0) : 0.0,
                'k2_amount' => $rules['kasir'] !== false ? (float) $request->input('k2_amount', 0) : 0.0,
                'modal_minus_one' => $rules['kasir'] !== false ? (float) $request->input('modal_minus_one', 0) : 0.0,
                'operasional_amount' => $rules['kasir'] !== false ? (float) $request->input('operasional_amount', 0) : 0.0,
                'tarik_tunai_agen' => $rules['kasir'] !== false ? (float) $request->input('tarik_tunai_agen', 0) : 0.0,
                'carry_over_petty_cash' => $rules['kasir'] !== false && $request->boolean('carry_over_petty_cash'),
            ],
            'barang_datang' => $rules['barang_datang'] !== false ? ($request->input('barang_datang') ?: '-') : null,
            'cek_aset' => $rules['cek_aset'] !== false ? ($request->input('cek_aset') ?: '-') : null,
            'absensi' => $rules['absensi'] !== false ? ($request->input('absensi') ?: '-') : null,
            'retase_pasir_batu' => (float) $request->input('retase_pasir_batu', 0),
            'foto' => $fotoPaths,
            'ceklis_sore' => $rules['ceklis_sore'] !== false ? ($request->input('ceklis_sore') ?: '-') : null,
            'checked_items' => $request->input('checked_items', []),
            'carried_over_checked' => $request->input('carried_over_checked', []),
        ];

        DailyReport::create([
            'user_id' => auth()->id(),
            'date' => $request->date,
            'verification_code' => strtoupper(Str::random(8)),
            'report_data' => $reportData,
        ]);

        return redirect()->route('daily-reports.index')->with('success', 'Laporan harian berhasil dikirim. Tunggu verifikasi Admin.');
    }

    public function update(Request $request, DailyReport $dailyReport)
    {
        $user = auth()->user();
        if (!in_array($user->role, ['owner', 'admin'], true) && (int) $dailyReport->user_id !== (int) $user->id) {
            abort(403, 'Anda tidak diizinkan mengubah laporan petugas lain.');
        }

        if ($activeLock = PeriodLock::activeLockForDate($dailyReport->date)) {
            return back()->with('error', 'Laporan berada pada periode Tutup Buku (' . ($activeLock->reason ?: 'Dikunci Owner') . ').');
        }

        $reportDateStr = \Carbon\Carbon::parse($dailyReport->date)->toDateString();
        $expectedAuthCode = DailyReport::dailyEditAuthCode($reportDateStr);

        if ($user->role !== 'owner') {
            $request->validate([
                'edit_auth_code' => 'required|string',
            ]);
            if (trim((string) $request->edit_auth_code) !== $expectedAuthCode) {
                return back()->with('error', 'Kode Otorisasi Edit Harian (6 digit) dari Owner tidak cocok.');
            }
        }

        $data = $dailyReport->report_data ?? [];
        if (DailyReport::canViewCashFigures($user->role) && isset($data['laporan_kasir'])) {
            $uangKecil = (float) $request->input('uang_kecil', $data['laporan_kasir']['uang_kecil'] ?? 0);
            $uangBesar = (float) $request->input('uang_besar', $data['laporan_kasir']['uang_besar'] ?? 0);
            $transfer = (float) $request->input('transfer', $data['laporan_kasir']['transfer'] ?? 0);
            $data['laporan_kasir']['uang_kecil'] = $uangKecil;
            $data['laporan_kasir']['uang_besar'] = $uangBesar;
            $data['laporan_kasir']['transfer'] = $transfer;
            $data['laporan_kasir']['total_kasir'] = $uangKecil + $uangBesar + $transfer;
            $data['laporan_kasir']['k1_amount'] = (float) $request->input('k1_amount', $data['laporan_kasir']['k1_amount'] ?? 0);
            $data['laporan_kasir']['k2_amount'] = (float) $request->input('k2_amount', $data['laporan_kasir']['k2_amount'] ?? 0);
            $data['laporan_kasir']['modal_minus_one'] = (float) $request->input('modal_minus_one', $data['laporan_kasir']['modal_minus_one'] ?? 0);
            $data['laporan_kasir']['operasional_amount'] = (float) $request->input('operasional_amount', $data['laporan_kasir']['operasional_amount'] ?? 0);
            $data['laporan_kasir']['tarik_tunai_agen'] = (float) $request->input('tarik_tunai_agen', $data['laporan_kasir']['tarik_tunai_agen'] ?? 0);
        }

        if ($request->filled('piket')) {
            $data['piket'] = $request->input('piket');
        }
        if ($request->filled('absensi')) {
            $data['absensi'] = $request->input('absensi');
        }
        if ($request->has('retase_pasir_batu')) {
            $data['retase_pasir_batu'] = (float) $request->input('retase_pasir_batu', 0);
        }
        if ($request->filled('ceklis_sore')) {
            $data['ceklis_sore'] = $request->input('ceklis_sore');
        }
        $data['last_edited_by'] = $user->name;
        $data['last_edited_at'] = now()->toDateTimeString();

        $dailyReport->update(['report_data' => $data]);

        return back()->with('success', 'Perubahan laporan harian berhasil disimpan dengan otorisasi valid.');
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

    public function export(Request $request, OwnerWorkbookXlsmExporter $xlsmExporter)
    {
        if ($request->query('format') === 'xlsx') {
            return Excel::download(new DailyReportsExport, 'Laporan_Harian_' . date('Y-m-d') . '.xlsx');
        }

        $year = $request->filled('year') ? (int) $request->query('year') : null;

        return $xlsmExporter->downloadResponse($year);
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
