<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Attendance;
use App\Models\CashLedger;
use App\Models\CashSession;
use App\Models\Customer;
use App\Models\DailyReport;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Project;
use App\Models\PublicOrder;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalesTarget;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Models\TransportJob;
use App\Models\User;
use App\Models\Wallet;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ControlCenterController extends Controller
{
    public function index(Request $request)
    {
        if (auth()->user()->role === 'kasir') {
            return $this->kasirDashboard();
        }
        if (auth()->user()->role === 'gudang') {
            return $this->gudangDashboard();
        }
        if (auth()->user()->role === 'driver') {
            return $this->driverDashboard();
        }
        if (auth()->user()->role === 'karyawan') {
            return redirect()->route('hr.attendance.index');
        }

        $now = Carbon::now('Asia/Pontianak');
        $filter = $request->get('filter', 'today');

        $queryDate = function ($query, $column = 'created_at') use ($filter, $now) {
            if ($filter === 'today') {
                return $query->whereDate($column, $now->toDateString());
            } elseif ($filter === 'this_month') {
                return $query->whereMonth($column, $now->month)
                             ->whereYear($column, $now->year);
            }
            return $query;
        };

        $totalTransactions = $queryDate(Sale::where('status', 'completed'))->count();
        $omzet = (float) $queryDate(Sale::where('status', 'completed'))->sum('total_amount');

        $recordedDays = $queryDate(Sale::where('status', 'completed'))
            ->select(DB::raw('DATE(created_at) as date'))
            ->distinct()
            ->count();

        $verifiedReports = $queryDate(DailyReport::where('status', 'verified'), 'date')->count();

        $totalMargin = 0;
        $sales = $queryDate(Sale::with('items.product')->where('status', 'completed'))->get();
        foreach ($sales as $sale) {
            foreach ($sale->items as $item) {
                if ($item->product) {
                    $totalMargin += ((float) $item->subtotal) - $item->hpp_total;
                }
            }
            $totalMargin -= (float) ($sale->discount_amount ?? 0) + (float) ($sale->manual_discount ?? 0);
        }

        $totalExpenses = (float) $queryDate(CashLedger::where('type', 'out'), 'date')->sum('amount');
        $netMargin = $totalMargin - $totalExpenses;
        $persepuluhan = round(max(0, $netMargin) * 0.10);
        $netAfterPersepuluhan = $netMargin - $persepuluhan;

        $filteredReports = $queryDate(DailyReport::query(), 'date')->get();
        $totalK1 = 0.0;
        $totalK2 = 0.0;
        $totalModalMinusOne = 0.0;
        $totalOpsReport = 0.0;
        $totalTarikTunaiAgen = 0.0;
        foreach ($filteredReports as $rep) {
            $kasirData = $rep->report_data['laporan_kasir'] ?? [];
            $totalK1 += (float) ($kasirData['k1_amount'] ?? 0);
            $totalK2 += (float) ($kasirData['k2_amount'] ?? 0);
            $totalModalMinusOne += (float) ($kasirData['modal_minus_one'] ?? 0);
            $totalOpsReport += (float) ($kasirData['operasional_amount'] ?? 0);
            $totalTarikTunaiAgen += (float) ($kasirData['tarik_tunai_agen'] ?? 0);
        }

        $kasTunai = (float) $queryDate(Payment::where('method', 'cash'))->sum('amount');
        $kasBank = (float) $queryDate(Payment::whereIn('method', ['transfer', 'qris']))->sum('amount');

        $salesTarget = SalesTarget::with('focusCategory')->where('month', $now->month)->where('year', $now->year)->first();
        $targetAmount = (float) ($salesTarget->target_amount ?? 0);
        $monthlyOmzet = (float) Sale::where('status', 'completed')
            ->whereMonth('created_at', $now->month)
            ->whereYear('created_at', $now->year)
            ->sum('total_amount');
        $targetPercentage = $targetAmount > 0 ? min(100, round(($monthlyOmzet / $targetAmount) * 100, 1)) : 0;
        $dailyTargetNeeded = $targetAmount > 0
            ? round($targetAmount / max(1, (int) ($salesTarget->working_days ?? 26)))
            : 0;

        $wallets = Wallet::where('is_active', true)->get();

        $totalSuppliers = Supplier::count();
        $totalProducts = Product::count();
        $belanjaHariIni = (float) PurchaseOrder::whereDate('created_at', $now->toDateString())->sum('total_amount');

        $stokKritis = Product::withStock()
            ->where('is_active', true)
            ->whereRaw("COALESCE((SELECT SUM(CASE WHEN type = 'in' THEN qty ELSE -qty END) FROM stock_ledgers WHERE stock_ledgers.product_id = products.id), 0) <= products.stock_minimum")
            ->orderBy('name')
            ->limit(5)
            ->get();

        // Rekomendasi Pembelian Otomatis berdasarkan stok minimum, PO aktif & penjualan 30 hari terakhir
        $since30 = $now->copy()->subDays(30)->startOfDay();
        $sold30ByProduct = SaleItem::query()
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->where('sales.status', 'completed')
            ->where('sales.created_at', '>=', $since30)
            ->whereNotNull('sale_items.product_id')
            ->groupBy('sale_items.product_id')
            ->selectRaw('sale_items.product_id, SUM(sale_items.qty) as qty_sold')
            ->pluck('qty_sold', 'product_id');

        $incomingPoByProduct = PurchaseOrderItem::query()
            ->join('purchase_orders', 'purchase_order_items.purchase_order_id', '=', 'purchase_orders.id')
            ->whereIn('purchase_orders.status', ['ordered', 'partial'])
            ->groupBy('purchase_order_items.product_id')
            ->selectRaw('purchase_order_items.product_id, SUM(GREATEST(0, purchase_order_items.qty - COALESCE(purchase_order_items.received_qty, 0))) as qty_incoming')
            ->pluck('qty_incoming', 'product_id');

        $reorderRecommendations = Product::with('supplier:id,name')
            ->withStock()
            ->where('is_active', true)
            ->get()
            ->map(function ($prod) use ($sold30ByProduct, $incomingPoByProduct) {
                $stock = (int) $prod->current_stock;
                $minStock = max(0, (int) $prod->stock_minimum);
                $sold30 = (int) ($sold30ByProduct[$prod->id] ?? 0);
                $incoming = (int) ($incomingPoByProduct[$prod->id] ?? 0);
                $targetBuffer = max($minStock > 0 ? $minStock * 2 : 5, (int) ceil($sold30 / 2), (int) ($prod->stock_maximum ?? 0));
                $needsReorder = $stock <= $minStock || ($sold30 > 0 && ($stock + $incoming) < $targetBuffer);
                $recommendedQty = $needsReorder ? max(1, $targetBuffer - $stock - $incoming) : 0;

                return [
                    'product' => $prod,
                    'current_stock' => $stock,
                    'stock_minimum' => $minStock,
                    'sold_30d' => $sold30,
                    'incoming_po' => $incoming,
                    'recommended_qty' => $recommendedQty,
                    'needs_reorder' => $needsReorder && $recommendedQty > 0,
                ];
            })
            ->filter(fn ($row) => $row['needs_reorder'])
            ->sortByDesc(fn ($row) => ($row['current_stock'] <= $row['stock_minimum'] ? 1000000 : 0) + ($row['sold_30d'] * 1000) + max(0, $row['stock_minimum'] - $row['current_stock']))
            ->take(10)
            ->values();

        $pendingOnlineOrders = PublicOrder::where('status', 'pending')->count();
        $topCustomers = Customer::orderBy('points', 'desc')->take(3)->get();

        $salesTrend = [];
        $dailyRecapRows = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = $now->copy()->subDays($i);
            $dayDate = $day->toDateString();
            $daySalesQuery = Sale::with('items.product')->where('status', 'completed')->whereDate('created_at', $dayDate);
            $daySalesList = (clone $daySalesQuery)->get();
            $dayTotal = (float) $daySalesList->sum('total_amount');
            $dayCount = $daySalesList->count();
            $dayMargin = 0.0;
            foreach ($daySalesList as $dSale) {
                foreach ($dSale->items as $dItem) {
                    if ($dItem->product) {
                        $dayMargin += ((float) $dItem->subtotal) - $dItem->hpp_total;
                    }
                }
                $dayMargin -= (float) ($dSale->discount_amount ?? 0) + (float) ($dSale->manual_discount ?? 0);
            }
            $dayExpense = (float) CashLedger::where('type', 'out')->whereDate('date', $dayDate)->sum('amount');
            $dayReports = DailyReport::whereDate('date', $dayDate)->get();
            $dayK1 = $dayReports->sum(fn ($r) => (float) ($r->report_data['laporan_kasir']['k1_amount'] ?? 0));
            $dayK2 = $dayReports->sum(fn ($r) => (float) ($r->report_data['laporan_kasir']['k2_amount'] ?? 0));
            $dayModal = $dayReports->sum(fn ($r) => (float) ($r->report_data['laporan_kasir']['modal_minus_one'] ?? 0));
            $dayFBersih = $dayMargin - $dayExpense;
            $dayPersepuluhan = round(max(0, $dayFBersih) * 0.10);
            $dayReportStatus = $dayReports->contains('status', 'verified')
                ? 'Terverifikasi'
                : ($dayReports->isNotEmpty() ? 'Menunggu' : '-');

            $salesTrend[] = [
                'label' => $day->translatedFormat('D'),
                'date' => $day->format('d/m'),
                'total' => $dayTotal,
            ];
            $dailyRecapRows[] = [
                'date_label' => $day->translatedFormat('d M Y'),
                'day_label' => $day->translatedFormat('l'),
                'tx_count' => $dayCount,
                'omzet' => $dayTotal,
                'margin' => $dayMargin,
                'k1' => $dayK1,
                'k2' => $dayK2,
                'modal_minus_one' => $dayModal,
                'expense' => $dayExpense,
                'f_bersih' => $dayFBersih,
                'persepuluhan' => $dayPersepuluhan,
                'net' => $dayTotal - $dayExpense,
                'report_status' => $dayReportStatus,
            ];
        }
        $dailyRecapRows = array_reverse($dailyRecapRows);
        $maxTrend = max(1, collect($salesTrend)->max('total'));

        $activeEmployeesCount = User::where('role', '!=', 'pelanggan')
            ->where(fn ($q) => $q->whereNull('employee_status')->orWhere('employee_status', '!=', 'nonaktif'))
            ->count();
        $todayPresentCount = Attendance::whereDate('date', $now->toDateString())->where('status', 'hadir')->count();
        $runningProjectsCount = Project::where('is_active', true)->count();
        $activeTripsCount = TransportJob::where('status', 'on_trip')->count();

        $unpaidInvoicesQuery = SupplierInvoice::where('status', '!=', 'paid');
        $unpaidInvoicesCount = (clone $unpaidInvoicesQuery)->count();
        $unpaidInvoicesDebt = (float) (clone $unpaidInvoicesQuery)
            ->selectRaw('COALESCE(SUM(total_amount - paid_amount), 0) as remaining_total')
            ->value('remaining_total');

        $totalAssetsCount = Asset::count();
        $totalAssetsValue = (float) Asset::sum('purchase_price');

        $unverifiedReportsCount = DailyReport::where('status', 'pending')->count();
        $zeroStockCount = Product::where('is_active', true)
            ->whereRaw("COALESCE((SELECT SUM(CASE WHEN type = 'in' THEN qty ELSE -qty END) FROM stock_ledgers WHERE stock_ledgers.product_id = products.id), 0) <= 0")
            ->count();
        $healthPenalty = ($zeroStockCount > 0 ? 10 : 0)
            + ($unverifiedReportsCount > 0 ? 10 : 0)
            + ($unpaidInvoicesCount > 0 ? 10 : 0)
            + ($pendingOnlineOrders > 0 ? 5 : 0);
        $operationalHealthPct = max(0, 100 - $healthPenalty);

        $isSuperAdmin = auth()->user()->isSuperAdmin();
        $allowedTabs = $isSuperAdmin ? ['operasional', 'inventory'] : ['keuangan', 'operasional', 'inventory'];
        $defaultTab = $isSuperAdmin ? 'operasional' : 'keuangan';
        $activeTab = in_array($request->get('tab'), $allowedTabs, true) ? $request->get('tab') : $defaultTab;

        return view('dashboard', compact(
            'filter', 'activeTab', 'totalTransactions', 'omzet', 'recordedDays', 'verifiedReports',
            'totalMargin', 'totalExpenses', 'netMargin', 'persepuluhan', 'netAfterPersepuluhan',
            'totalK1', 'totalK2', 'totalModalMinusOne', 'totalOpsReport', 'totalTarikTunaiAgen',
            'kasTunai', 'kasBank', 'totalSuppliers', 'totalProducts', 'belanjaHariIni',
            'stokKritis', 'reorderRecommendations', 'topCustomers',
            'targetAmount', 'monthlyOmzet', 'targetPercentage', 'salesTarget', 'dailyTargetNeeded', 'wallets',
            'pendingOnlineOrders', 'salesTrend', 'maxTrend', 'dailyRecapRows',
            'activeEmployeesCount', 'todayPresentCount', 'runningProjectsCount', 'activeTripsCount',
            'unpaidInvoicesCount', 'unpaidInvoicesDebt', 'totalAssetsCount', 'totalAssetsValue',
            'unverifiedReportsCount', 'zeroStockCount', 'operationalHealthPct'
        ));
    }

    private function kasirDashboard()
    {
        $now = Carbon::now('Asia/Pontianak');
        $user = auth()->user();

        $activeSession = CashSession::where('user_id', $user->id)
            ->where('status', 'open')
            ->first();

        $shiftCashSales = 0;
        $shiftTransactions = 0;
        $expectedDrawer = 0;

        if ($activeSession) {
            $shiftTransactions = Sale::where('cash_session_id', $activeSession->id)
                ->where('status', 'completed')
                ->count();
            $shiftCashSales = (float) Payment::whereHas('sale', function ($q) use ($activeSession) {
                $q->where('cash_session_id', $activeSession->id)->where('status', 'completed');
            })->where('method', 'cash')->sum('amount');
            $expectedDrawer = (float) $activeSession->opening_balance + $shiftCashSales;
        }

        $todaySales = Sale::where('status', 'completed')
            ->whereDate('created_at', $now->toDateString());
        $todayOmzet = (float) (clone $todaySales)->sum('total_amount');
        $todayCount = (clone $todaySales)->count();

        $pendingOnlineOrders = PublicOrder::where('status', 'pending')->count();
        $unpaidSupplierCount = SupplierInvoice::where('status', '!=', 'paid')->count();

        $recentSales = Sale::with(['payments', 'customer'])
            ->where('status', 'completed')
            ->whereDate('created_at', $now->toDateString())
            ->latest()
            ->take(8)
            ->get();

        $attendanceToday = Attendance::where('user_id', $user->id)
            ->where('date', $now->toDateString())
            ->first();

        $stokKritis = Product::withStock()
            ->where('is_active', true)
            ->whereRaw("COALESCE((SELECT SUM(CASE WHEN type = 'in' THEN qty ELSE -qty END) FROM stock_ledgers WHERE stock_ledgers.product_id = products.id), 0) <= products.stock_minimum")
            ->orderBy('name')
            ->limit(6)
            ->get();

        return view('kasir.dashboard', compact(
            'activeSession', 'shiftCashSales', 'shiftTransactions', 'expectedDrawer',
            'todayOmzet', 'todayCount', 'pendingOnlineOrders', 'unpaidSupplierCount',
            'recentSales', 'attendanceToday', 'stokKritis'
        ));
    }

    private function gudangDashboard()
    {
        $now = Carbon::now('Asia/Pontianak');
        $totalProducts = Product::where('is_active', true)->count();
        $orderedPoCount = PurchaseOrder::where('status', 'ordered')->count();
        $pendingOnlineOrders = PublicOrder::where('status', 'pending')->count();
        $stokKritis = Product::withStock()
            ->where('is_active', true)
            ->whereRaw("COALESCE((SELECT SUM(CASE WHEN type = 'in' THEN qty ELSE -qty END) FROM stock_ledgers WHERE stock_ledgers.product_id = products.id), 0) <= products.stock_minimum")
            ->orderBy('name')
            ->limit(10)
            ->get();
        $pendingPOs = PurchaseOrder::with('supplier')->where('status', 'ordered')->latest()->limit(6)->get();
        $attendanceToday = Attendance::where('user_id', auth()->id())->where('date', $now->toDateString())->first();

        return view('gudang.dashboard', compact(
            'totalProducts', 'orderedPoCount', 'pendingOnlineOrders',
            'stokKritis', 'pendingPOs', 'attendanceToday'
        ));
    }

    private function driverDashboard()
    {
        $now = Carbon::now('Asia/Pontianak');
        $user = auth()->user();

        $activeJobs = TransportJob::with('vehicle')
            ->where('driver_id', $user->id)
            ->where('status', 'on_trip')
            ->latest()
            ->get();

        $completedJobs = TransportJob::with('vehicle')
            ->where('driver_id', $user->id)
            ->where('status', 'completed')
            ->latest()
            ->limit(8)
            ->get();

        $totalCommissionMonth = (float) TransportJob::where('driver_id', $user->id)
            ->whereMonth('departure_date', $now->month)
            ->whereYear('departure_date', $now->year)
            ->sum('driver_commission');

        $attendanceToday = Attendance::where('user_id', $user->id)->where('date', $now->toDateString())->first();

        return view('driver.dashboard', compact(
            'activeJobs', 'completedJobs', 'totalCommissionMonth', 'attendanceToday'
        ));
    }
}
