<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Order;
use App\Models\Outlet;
use App\Models\Payment;
use App\Support\ResponseJson;
use Carbon\Carbon;
use Exception;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DashboardController extends Controller
{
    use AuthorizesRequests, ResponseJson;

    /**
     * Get dashboard summary for the outlet.
     */
    public function summary(Outlet $outlet, Request $request): JsonResponse
    {
        try {
            $this->authorize('view', $outlet);            // Get date parameter or default to today in application timezone
            $date = $request->input('date');

            if ($date) {
                $targetDate = Carbon::createFromFormat('Y-m-d', $date, config('app.timezone'));
            } else {
                $targetDate = Carbon::now(config('app.timezone'));
            }

            // Set date range for today
            $startOfDay = $targetDate->copy()->startOfDay();
            $endOfDay = $targetDate->copy()->endOfDay();
            $now = Carbon::now(config('app.timezone'));

            // Calculate masuk: COUNT orders created today (status <> BATAL)
            $masuk = Order::where('outlet_id', $outlet->id)
                ->where('status', '!=', Order::STATUS_BATAL)
                ->whereBetween('created_at', [$startOfDay, $endOfDay])
                ->count();

            // Calculate harus_selesai: COUNT orders date(eta_at)=today AND status NOT IN (SELESAI,BATAL)
            $harusSelesai = Order::where('outlet_id', $outlet->id)
                ->whereNotIn('status', [Order::STATUS_SELESAI, Order::STATUS_BATAL])
                ->whereDate('eta_at', $targetDate->toDateString())
                ->count();

            // Calculate terlambat: COUNT orders eta_at<now AND status NOT IN (SELESAI,BATAL)
            $terlambat = Order::where('outlet_id', $outlet->id)
                ->whereNotIn('status', [Order::STATUS_SELESAI, Order::STATUS_BATAL])
                ->where('eta_at', '<', $now)
                ->count();

            // Calculate omset: SUM orders.total where created today and status<>BATAL
            $omset = Order::where('outlet_id', $outlet->id)
                ->where('status', '!=', Order::STATUS_BATAL)
                ->whereBetween('created_at', [$startOfDay, $endOfDay])
                ->sum('total') ?? 0;

            // Calculate pendapatan: SUM payments.amount where paid_at today and join outlet
            $pendapatan = Payment::join('orders', 'payments.order_id', '=', 'orders.id')
                ->where('orders.outlet_id', $outlet->id)
                ->where('payments.status', Payment::STATUS_SUCCESS)
                ->whereBetween('payments.paid_at', [$startOfDay, $endOfDay])
                ->sum('payments.amount') ?? 0;

            // Calculate pengeluaran: SUM expenses.amount where date today
            $pengeluaran = Expense::where('outlet_id', $outlet->id)
                ->whereDate('date', $targetDate->toDateString())
                ->sum('amount') ?? 0;

            // Calculate item_diambil: COUNT orders where collected_at today
            $itemDiambil = Order::where('outlet_id', $outlet->id)
                ->whereBetween('collected_at', [$startOfDay, $endOfDay])
                ->count();

            $summary = [
                'date' => $targetDate->toDateString(),
                'masuk' => $masuk,
                'harus_selesai' => $harusSelesai,
                'terlambat' => $terlambat,
                'omset' => (float) $omset,
                'pendapatan' => (float) $pendapatan,
                'pengeluaran' => (float) $pengeluaran,
                'item_diambil' => $itemDiambil,
            ];

            return $this->ok(
                data: $summary,
                message: 'Ringkasan dashboard berhasil diambil'
            );
        } catch (Exception $e) {
            return $this->serverError(
                message: 'Gagal mengambil ringkasan dashboard'
            );
        }
    }

    /**
     * Get daily report for the outlet.
     */
    public function dailyReport(Outlet $outlet, Request $request): JsonResponse
    {
        try {
            $this->authorize('view', $outlet);

            // Get date parameter or default to today in application timezone
            $date = $request->input('date');

            if ($date) {
                $targetDate = Carbon::createFromFormat('Y-m-d', $date, config('app.timezone'));
            } else {
                $targetDate = Carbon::now(config('app.timezone'));
            }

            // Set date range for today
            $startOfDay = $targetDate->copy()->startOfDay();
            $endOfDay = $targetDate->copy()->endOfDay();

            // 1. Total transaksi masuk hari ini (semua transaksi yang dibuat hari ini)
            $totalTransaksiMasuk = Order::where('outlet_id', $outlet->id)
                ->whereBetween('created_at', [$startOfDay, $endOfDay])
                ->count();

            // 2. Total transaksi selesai hari ini (transaksi yang status berubah menjadi SELESAI hari ini)
            $totalTransaksiSelesai = DB::table('order_status_histories')
                ->join('orders', 'order_status_histories.order_id', '=', 'orders.id')
                ->where('orders.outlet_id', $outlet->id)
                ->where('order_status_histories.to_status', Order::STATUS_SELESAI)
                ->whereBetween('order_status_histories.changed_at', [$startOfDay, $endOfDay])
                ->count();

            // 3. Total transaksi batal hari ini (transaksi yang status berubah menjadi BATAL hari ini)
            $totalTransaksiBatal = DB::table('order_status_histories')
                ->join('orders', 'order_status_histories.order_id', '=', 'orders.id')
                ->where('orders.outlet_id', $outlet->id)
                ->where('order_status_histories.to_status', Order::STATUS_BATAL)
                ->whereBetween('order_status_histories.changed_at', [$startOfDay, $endOfDay])
                ->count();

            // 4. Total pendapatan hari ini (semua pembayaran yang berhasil hari ini, terlepas dari status order)
            $totalPendapatan = Payment::join('orders', 'payments.order_id', '=', 'orders.id')
                ->where('orders.outlet_id', $outlet->id)
                ->where('payments.status', Payment::STATUS_SUCCESS)
                ->whereBetween('payments.paid_at', [$startOfDay, $endOfDay])
                ->sum('payments.amount') ?? 0;

            // 5. Total omset (semua transaksi yang dibuat hari ini, kecuali BATAL)
            $totalOmset = Order::where('outlet_id', $outlet->id)
                ->where('status', '!=', Order::STATUS_BATAL)
                ->whereBetween('created_at', [$startOfDay, $endOfDay])
                ->sum('total') ?? 0;

            // 6. Total pengeluaran hari ini
            $totalPengeluaran = Expense::where('outlet_id', $outlet->id)
                ->whereDate('date', $targetDate->toDateString())
                ->sum('amount') ?? 0;

            $report = [
                'date' => $targetDate->toDateString(),
                'total_transaksi_masuk' => $totalTransaksiMasuk,
                'total_transaksi_selesai' => $totalTransaksiSelesai,
                'total_transaksi_batal' => $totalTransaksiBatal,
                'total_pendapatan' => (float) $totalPendapatan,
                'total_omset' => (float) $totalOmset,
                'total_pengeluaran' => (float) $totalPengeluaran,
            ];

            return $this->ok(
                data: $report,
                message: 'Report harian berhasil diambil'
            );
        } catch (Exception $e) {
            Log::error('DashboardController::dailyReport - Error', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return $this->serverError(
                message: 'Gagal mengambil report harian'
            );
        }
    }

    /**
     * Get financial summary for the outlet.
     */
    public function financialSummary(Outlet $outlet, Request $request): JsonResponse
    {
        try {
            $this->authorize('view', $outlet);

            // Get date parameter or default to today
            $date = $request->input('date');

            if ($date) {
                $targetDate = Carbon::createFromFormat('Y-m-d', $date, config('app.timezone'));
            } else {
                $targetDate = Carbon::now(config('app.timezone'));
            }

            // Set date range for today
            $startOfDay = $targetDate->copy()->startOfDay();
            $endOfDay = $targetDate->copy()->endOfDay();

            // 1. Pendapatan hari ini (dari payment yang berhasil)
            $pendapatan = Payment::join('orders', 'payments.order_id', '=', 'orders.id')
                ->where('orders.outlet_id', $outlet->id)
                ->where('payments.status', Payment::STATUS_SUCCESS)
                ->whereBetween('payments.paid_at', [$startOfDay, $endOfDay])
                ->sum('payments.amount') ?? 0;

            // 2. Pengeluaran hari ini
            $pengeluaran = Expense::where('outlet_id', $outlet->id)
                ->whereDate('date', $targetDate->toDateString())
                ->sum('amount') ?? 0;

            // 3. Total keuangan hari ini (pendapatan - pengeluaran)
            $totalKeuangan = $pendapatan - $pengeluaran;

            // 4. 5 transaksi terakhir (gabungan pendapatan dan pengeluaran)
            $transaksiTerakhir = collect();

            // Ambil 5 payment terakhir (pendapatan)
            $paymentsRecent = Payment::join('orders', 'payments.order_id', '=', 'orders.id')
                ->join('customers', 'orders.customer_id', '=', 'customers.id')
                ->where('orders.outlet_id', $outlet->id)
                ->where('payments.status', Payment::STATUS_SUCCESS)
                ->whereBetween('payments.paid_at', [$startOfDay, $endOfDay])
                ->select(
                    'payments.amount as total_harga',
                    'payments.paid_at as waktu',
                    'customers.name as nama_pelanggan',
                    'orders.payment_status as status_pembayaran'
                )
                ->selectRaw("'pendapatan' as tipe")
                ->selectRaw("'Pembayaran Laundry' as nama_service")
                ->orderBy('payments.paid_at', 'desc')
                ->limit(5)
                ->get();

            // Ambil 5 expense terakhir (pengeluaran)
            $expensesRecent = Expense::where('outlet_id', $outlet->id)
                ->whereDate('date', $targetDate->toDateString())
                ->select(
                    'amount as total_harga',
                    'created_at as waktu',
                    'kategori as nama_service',
                    'description'
                )
                ->selectRaw("'pengeluaran' as tipe")
                ->selectRaw("'-' as nama_pelanggan")
                ->selectRaw("'-' as status_pembayaran")
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get();

            // Gabungkan dan sort berdasarkan waktu terbaru
            $transaksiTerakhir = $paymentsRecent->concat($expensesRecent)
                ->sortByDesc('waktu')
                ->take(5)
                ->map(function ($item) {
                    return [
                        'nama_service' => $item->nama_service,
                        'nama_pelanggan' => $item->nama_pelanggan,
                        'total_harga' => (float) $item->total_harga,
                        'status_pembayaran' => $item->status_pembayaran,
                        'tipe' => $item->tipe,
                        'waktu' => $item->waktu,
                        'description' => $item->description ?? null,
                    ];
                })
                ->values();

            $financialSummary = [
                'date' => $targetDate->toDateString(),
                'total_keuangan' => (float) $totalKeuangan,
                'pendapatan' => (float) $pendapatan,
                'pengeluaran' => (float) $pengeluaran,
                'transaksi_terakhir' => $transaksiTerakhir,
            ];

            return $this->ok(
                data: $financialSummary,
                message: 'Ringkasan keuangan berhasil diambil'
            );
        } catch (Exception $e) {
            Log::error('DashboardController::financialSummary - Error', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return $this->serverError(
                message: 'Gagal mengambil ringkasan keuangan'
            );
        }
    }

    /**
     * Get revenue summary for the outlet.
     */
    public function revenueSummary(Outlet $outlet, Request $request): JsonResponse
    {
        try {
            $this->authorize('view', $outlet);

            $now = Carbon::now(config('app.timezone'));

            // Periode saat ini
            $todayStart = $now->copy()->startOfDay();
            $todayEnd = $now->copy()->endOfDay();
            $monthStart = $now->copy()->startOfMonth();
            $monthEnd = $now->copy()->endOfMonth();
            $yearStart = $now->copy()->startOfYear();
            $yearEnd = $now->copy()->endOfYear();

            // Periode sebelumnya untuk pertumbuhan
            $yesterdayStart = $now->copy()->subDay()->startOfDay();
            $yesterdayEnd = $now->copy()->subDay()->endOfDay();
            $lastMonthStart = $now->copy()->subMonth()->startOfMonth();
            $lastMonthEnd = $now->copy()->subMonth()->endOfMonth();
            $lastYearStart = $now->copy()->subYear()->startOfYear();
            $lastYearEnd = $now->copy()->subYear()->endOfYear();

            // Base query untuk orders yang tidak dibatalkan
            $baseQuery = Order::where('outlet_id', $outlet->id)
                ->where('status', '!=', Order::STATUS_BATAL);

            // 1. Total omset per periode
            $omsetHariIni = (clone $baseQuery)
                ->whereBetween('created_at', [$todayStart, $todayEnd])
                ->sum('total') ?? 0;

            $omsetBulanIni = (clone $baseQuery)
                ->whereBetween('created_at', [$monthStart, $monthEnd])
                ->sum('total') ?? 0;

            $omsetTahunIni = (clone $baseQuery)
                ->whereBetween('created_at', [$yearStart, $yearEnd])
                ->sum('total') ?? 0;

            // Omset periode sebelumnya untuk pertumbuhan
            $omsetKemarin = (clone $baseQuery)
                ->whereBetween('created_at', [$yesterdayStart, $yesterdayEnd])
                ->sum('total') ?? 0;

            $omsetBulanLalu = (clone $baseQuery)
                ->whereBetween('created_at', [$lastMonthStart, $lastMonthEnd])
                ->sum('total') ?? 0;

            $omsetTahunLalu = (clone $baseQuery)
                ->whereBetween('created_at', [$lastYearStart, $lastYearEnd])
                ->sum('total') ?? 0;

            // 2. Total transaksi per periode
            $transaksiHariIni = (clone $baseQuery)
                ->whereBetween('created_at', [$todayStart, $todayEnd])
                ->count();

            $transaksiBulanIni = (clone $baseQuery)
                ->whereBetween('created_at', [$monthStart, $monthEnd])
                ->count();

            $transaksiTahunIni = (clone $baseQuery)
                ->whereBetween('created_at', [$yearStart, $yearEnd])
                ->count();

            // Transaksi periode sebelumnya
            $transaksiKemarin = (clone $baseQuery)
                ->whereBetween('created_at', [$yesterdayStart, $yesterdayEnd])
                ->count();

            $transaksiBulanLalu = (clone $baseQuery)
                ->whereBetween('created_at', [$lastMonthStart, $lastMonthEnd])
                ->count();

            $transaksiTahunLalu = (clone $baseQuery)
                ->whereBetween('created_at', [$lastYearStart, $lastYearEnd])
                ->count();

            // 3. Rata-rata transaksi
            $rataRataHariIni = $transaksiHariIni > 0 ? $omsetHariIni / $transaksiHariIni : 0;
            $rataRataBulanIni = $transaksiBulanIni > 0 ? $omsetBulanIni / $transaksiBulanIni : 0;
            $rataRataTahunIni = $transaksiTahunIni > 0 ? $omsetTahunIni / $transaksiTahunIni : 0;

            // 4. Perhitungan pertumbuhan
            $pertumbuhanHari = $this->calculateGrowth($omsetHariIni, $omsetKemarin);
            $pertumbuhanBulan = $this->calculateGrowth($omsetBulanIni, $omsetBulanLalu);
            $pertumbuhanTahun = $this->calculateGrowth($omsetTahunIni, $omsetTahunLalu);

            // 5. Top 5 layanan berdasarkan omset bulan ini
            $topLayanan = Order::join('order_items', 'orders.id', '=', 'order_items.order_id')
                ->join('service_variants', 'order_items.service_variant_id', '=', 'service_variants.id')
                ->join('services', 'service_variants.service_id', '=', 'services.id')
                ->where('orders.outlet_id', $outlet->id)
                ->where('orders.status', '!=', Order::STATUS_BATAL)
                ->whereBetween('orders.created_at', [$monthStart, $monthEnd])
                ->groupBy('services.id', 'services.name')
                ->select(
                    'services.name as nama_layanan',
                    DB::raw('SUM(order_items.line_total) as total_omset'),
                    DB::raw('COUNT(DISTINCT orders.id) as total_transaksi')
                )
                ->orderByDesc('total_omset')
                ->limit(5)
                ->get()
                ->map(function ($item) {
                    return [
                        'nama_layanan' => $item->nama_layanan,
                        'total_omset' => (float) $item->total_omset,
                        'total_transaksi' => (int) $item->total_transaksi,
                    ];
                });

            // 6. Top 5 pelanggan berdasarkan omset bulan ini
            $topPelanggan = Order::join('customers', 'orders.customer_id', '=', 'customers.id')
                ->where('orders.outlet_id', $outlet->id)
                ->where('orders.status', '!=', Order::STATUS_BATAL)
                ->whereBetween('orders.created_at', [$monthStart, $monthEnd])
                ->groupBy('customers.id', 'customers.name')
                ->select(
                    'customers.name as nama_pelanggan',
                    DB::raw('SUM(orders.total) as total_omset'),
                    DB::raw('COUNT(orders.id) as total_transaksi')
                )
                ->orderByDesc('total_omset')
                ->limit(5)
                ->get()
                ->map(function ($item) {
                    return [
                        'nama_pelanggan' => $item->nama_pelanggan,
                        'total_omset' => (float) $item->total_omset,
                        'total_transaksi' => (int) $item->total_transaksi,
                    ];
                });

            $revenueSummary = [
                'periode' => [
                    'hari_ini' => $now->format('Y-m-d'),
                    'bulan_ini' => $now->format('Y-m'),
                    'tahun_ini' => $now->format('Y'),
                ],
                'omset' => [
                    'hari_ini' => (float) $omsetHariIni,
                    'bulan_ini' => (float) $omsetBulanIni,
                    'tahun_ini' => (float) $omsetTahunIni,
                ],
                'total_transaksi' => [
                    'hari_ini' => $transaksiHariIni,
                    'bulan_ini' => $transaksiBulanIni,
                    'tahun_ini' => $transaksiTahunIni,
                ],
                'rata_rata_transaksi' => [
                    'hari_ini' => (float) $rataRataHariIni,
                    'bulan_ini' => (float) $rataRataBulanIni,
                    'tahun_ini' => (float) $rataRataTahunIni,
                ],
                'pertumbuhan' => [
                    'hari_ini' => $pertumbuhanHari,
                    'bulan_ini' => $pertumbuhanBulan,
                    'tahun_ini' => $pertumbuhanTahun,
                ],
                'top_layanan' => $topLayanan,
                'top_pelanggan' => $topPelanggan,
            ];

            return $this->ok(
                data: $revenueSummary,
                message: 'Ringkasan omset berhasil diambil'
            );
        } catch (Exception $e) {
            Log::error('DashboardController::revenueSummary - Error', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return $this->serverError(
                message: 'Gagal mengambil ringkasan omset'
            );
        }
    }

    /**
     * Get profit/loss summary for the outlet.
     */
    public function profitLossSummary(Outlet $outlet, Request $request): JsonResponse
    {
        try {
            $this->authorize('view', $outlet);

            $now = Carbon::now(config('app.timezone'));

            // Periode saat ini
            $todayStart = $now->copy()->startOfDay();
            $todayEnd = $now->copy()->endOfDay();
            $monthStart = $now->copy()->startOfMonth();
            $monthEnd = $now->copy()->endOfMonth();
            $yearStart = $now->copy()->startOfYear();
            $yearEnd = $now->copy()->endOfYear();

            // Periode 3 bulan lalu untuk perbandingan
            $threeMonthsAgoStart = $now->copy()->subMonths(3)->startOfMonth();
            $threeMonthsAgoEnd = $now->copy()->subMonths(3)->endOfMonth();

            // Base query untuk orders yang tidak dibatalkan
            $baseOrderQuery = Order::where('outlet_id', $outlet->id)
                ->where('status', '!=', Order::STATUS_BATAL);

            // Base query untuk payments yang berhasil
            $basePaymentQuery = Payment::join('orders', 'payments.order_id', '=', 'orders.id')
                ->where('orders.outlet_id', $outlet->id)
                ->where('payments.status', Payment::STATUS_SUCCESS);

            // Base query untuk expenses
            $baseExpenseQuery = Expense::where('outlet_id', $outlet->id);

            // 1. Laba hari ini, bulan ini, tahun ini
            $pendapatanHariIni = (clone $basePaymentQuery)
                ->whereBetween('payments.paid_at', [$todayStart, $todayEnd])
                ->sum('payments.amount') ?? 0;

            $pengeluaranHariIni = (clone $baseExpenseQuery)
                ->whereDate('date', $now->toDateString())
                ->sum('amount') ?? 0;

            $labaHariIni = $pendapatanHariIni - $pengeluaranHariIni;

            $pendapatanBulanIni = (clone $basePaymentQuery)
                ->whereBetween('payments.paid_at', [$monthStart, $monthEnd])
                ->sum('payments.amount') ?? 0;

            $pengeluaranBulanIni = (clone $baseExpenseQuery)
                ->whereBetween('date', [$monthStart, $monthEnd])
                ->sum('amount') ?? 0;

            $labaBulanIni = $pendapatanBulanIni - $pengeluaranBulanIni;

            $pendapatanTahunIni = (clone $basePaymentQuery)
                ->whereBetween('payments.paid_at', [$yearStart, $yearEnd])
                ->sum('payments.amount') ?? 0;

            $pengeluaranTahunIni = (clone $baseExpenseQuery)
                ->whereBetween('date', [$yearStart, $yearEnd])
                ->sum('amount') ?? 0;

            $labaTahunIni = $pendapatanTahunIni - $pengeluaranTahunIni;

            // 2. Margin % berbanding omset
            $omsetHariIni = (clone $baseOrderQuery)
                ->whereBetween('created_at', [$todayStart, $todayEnd])
                ->sum('total') ?? 0;

            $omsetBulanIni = (clone $baseOrderQuery)
                ->whereBetween('created_at', [$monthStart, $monthEnd])
                ->sum('total') ?? 0;

            $omsetTahunIni = (clone $baseOrderQuery)
                ->whereBetween('created_at', [$yearStart, $yearEnd])
                ->sum('total') ?? 0;

            $marginHariIni = $omsetHariIni > 0 ? ($labaHariIni / $omsetHariIni) * 100 : 0;
            $marginBulanIni = $omsetBulanIni > 0 ? ($labaBulanIni / $omsetBulanIni) * 100 : 0;
            $marginTahunIni = $omsetTahunIni > 0 ? ($labaTahunIni / $omsetTahunIni) * 100 : 0;

            // 3. ROI % berdasarkan modal awal (asumsi modal awal dari total pengeluaran pertama)
            // Karena tidak ada field modal awal, kita asumsikan modal awal adalah total pengeluaran 3 bulan pertama
            $threeMonthsAgoRevenue = (clone $basePaymentQuery)
                ->whereBetween('payments.paid_at', [$threeMonthsAgoStart, $threeMonthsAgoEnd])
                ->sum('payments.amount') ?? 0;

            $threeMonthsAgoExpense = (clone $baseExpenseQuery)
                ->whereBetween('date', [$threeMonthsAgoStart, $threeMonthsAgoEnd])
                ->sum('amount') ?? 0;

            $threeMonthsAgoProfit = $threeMonthsAgoRevenue - $threeMonthsAgoExpense;
            $modalAwal = abs($threeMonthsAgoExpense); // Gunakan nilai absolut

            $roiHariIni = $modalAwal > 0 ? ($labaHariIni / $modalAwal) * 100 : 0;
            $roiBulanIni = $modalAwal > 0 ? ($labaBulanIni / $modalAwal) * 100 : 0;
            $roiTahunIni = $modalAwal > 0 ? ($labaTahunIni / $modalAwal) * 100 : 0;

            // 4. Ringkasan keuangan
            $ringkasanKeuangan = [
                'hari_ini' => [
                    'pendapatan' => (float) $pendapatanHariIni,
                    'pengeluaran' => (float) $pengeluaranHariIni,
                    'laba_bersih' => (float) $labaHariIni,
                ],
                'bulan_ini' => [
                    'pendapatan' => (float) $pendapatanBulanIni,
                    'pengeluaran' => (float) $pengeluaranBulanIni,
                    'laba_bersih' => (float) $labaBulanIni,
                ],
                'tahun_ini' => [
                    'pendapatan' => (float) $pendapatanTahunIni,
                    'pengeluaran' => (float) $pengeluaranTahunIni,
                    'laba_bersih' => (float) $labaTahunIni,
                ],
            ];

            // 5. Rincian pengeluaran berdasarkan kategori
            $pengeluaranPerKategoriHariIni = (clone $baseExpenseQuery)
                ->whereDate('date', $now->toDateString())
                ->groupBy('kategori')
                ->select('kategori', DB::raw('SUM(amount) as total'))
                ->get()
                ->map(function ($item) {
                    return [
                        'kategori' => $item->kategori,
                        'total' => (float) $item->total,
                    ];
                });

            $pengeluaranPerKategoriBulanIni = (clone $baseExpenseQuery)
                ->whereBetween('date', [$monthStart, $monthEnd])
                ->groupBy('kategori')
                ->select('kategori', DB::raw('SUM(amount) as total'))
                ->get()
                ->map(function ($item) {
                    return [
                        'kategori' => $item->kategori,
                        'total' => (float) $item->total,
                    ];
                });

            $pengeluaranPerKategoriTahunIni = (clone $baseExpenseQuery)
                ->whereBetween('date', [$yearStart, $yearEnd])
                ->groupBy('kategori')
                ->select('kategori', DB::raw('SUM(amount) as total'))
                ->get()
                ->map(function ($item) {
                    return [
                        'kategori' => $item->kategori,
                        'total' => (float) $item->total,
                    ];
                });

            // 6. Perbandingan bulanan ini vs 3 bulan lalu
            $bulanIni = $now->format('F Y');
            $tigaBulanLalu = $now->copy()->subMonths(3)->format('F Y');

            $pendapatanBulanLalu = (clone $basePaymentQuery)
                ->whereBetween('payments.paid_at', [$threeMonthsAgoStart, $threeMonthsAgoEnd])
                ->sum('payments.amount') ?? 0;

            $pengeluaranBulanLalu = (clone $baseExpenseQuery)
                ->whereBetween('date', [$threeMonthsAgoStart, $threeMonthsAgoEnd])
                ->sum('amount') ?? 0;

            $labaBulanLalu = $pendapatanBulanLalu - $pengeluaranBulanLalu;

            $perbandinganBulanan = [
                [
                    'bulan_tahun' => $bulanIni,
                    'nominal' => (float) $labaBulanIni,
                    'persentase' => $labaBulanLalu != 0 ? (($labaBulanIni - $labaBulanLalu) / abs($labaBulanLalu)) * 100 : 0,
                ],
                [
                    'bulan_tahun' => $tigaBulanLalu,
                    'nominal' => (float) $labaBulanLalu,
                    'persentase' => 0, // Tidak ada perbandingan untuk bulan terlama
                ],
            ];

            // 7. Metrik utama
            // Break event point nominal (asumsi BEP = total fixed cost)
            $fixedCostCategories = ['Sewa', 'Gaji', 'Listrik', 'Air', 'Internet']; // Asumsi kategori biaya tetap
            $fixedCostMonthly = (clone $baseExpenseQuery)
                ->whereBetween('date', [$monthStart, $monthEnd])
                ->whereIn('kategori', $fixedCostCategories)
                ->sum('amount') ?? 0;

            // Cost per transaction nominal
            $totalTransaksiBulanIni = (clone $baseOrderQuery)
                ->whereBetween('created_at', [$monthStart, $monthEnd])
                ->count();

            $costPerTransaction = $totalTransaksiBulanIni > 0 ? $pengeluaranBulanIni / $totalTransaksiBulanIni : 0;

            $metrikUtama = [
                'break_event_point_nominal' => (float) $fixedCostMonthly,
                'cost_per_transaction_nominal' => (float) $costPerTransaction,
            ];

            $profitLossSummary = [
                'laba' => [
                    'hari_ini' => (float) $labaHariIni,
                    'bulan_ini' => (float) $labaBulanIni,
                    'tahun_ini' => (float) $labaTahunIni,
                ],
                'margin_persen' => [
                    'hari_ini' => (float) $marginHariIni,
                    'bulan_ini' => (float) $marginBulanIni,
                    'tahun_ini' => (float) $marginTahunIni,
                ],
                'roi_persen' => [
                    'hari_ini' => (float) $roiHariIni,
                    'bulan_ini' => (float) $roiBulanIni,
                    'tahun_ini' => (float) $roiTahunIni,
                ],
                'ringkasan_keuangan' => $ringkasanKeuangan,
                'rincian_pengeluaran' => [
                    'hari_ini' => $pengeluaranPerKategoriHariIni,
                    'bulan_ini' => $pengeluaranPerKategoriBulanIni,
                    'tahun_ini' => $pengeluaranPerKategoriTahunIni,
                ],
                'perbandingan_bulanan' => $perbandinganBulanan,
                'metrik_utama' => $metrikUtama,
            ];

            return $this->ok(
                data: $profitLossSummary,
                message: 'Ringkasan laba/rugi berhasil diambil'
            );
        } catch (Exception $e) {
            Log::error('DashboardController::profitLossSummary - Error', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return $this->serverError(
                message: 'Gagal mengambil ringkasan laba/rugi'
            );
        }
    }

    /**
     * Get customer report for the outlet.
     */
    public function customerReport(Outlet $outlet, Request $request): JsonResponse
    {
        try {
            $this->authorize('view', $outlet);

            // Get filter parameters from request
            $search = $request->input('search'); // For name or phone search
            $status = $request->input('status', 'all'); // all, active, inactive
            $dateFrom = $request->input('date_from'); // Registration date from
            $dateTo = $request->input('date_to'); // Registration date to

            // Base query for customers of this outlet
            $baseQuery = Customer::where('outlet_id', $outlet->id);

            // Apply search filter (name or phone)
            if ($search) {
                $baseQuery->where(function ($query) use ($search) {
                    $query->where('name', 'like', '%' . $search . '%')
                        ->orWhere('phone', 'like', '%' . $search . '%');
                });
            }

            // Apply status filter
            if ($status !== 'all') {
                $isActive = ($status === 'active');
                $baseQuery->where('is_active', $isActive);
            }

            // Apply registration date filter
            if ($dateFrom) {
                $baseQuery->whereDate('created_at', '>=', Carbon::parse($dateFrom)->startOfDay());
            }

            if ($dateTo) {
                $baseQuery->whereDate('created_at', '<=', Carbon::parse($dateTo)->endOfDay());
            }

            // Get total counts for all, active, and inactive customers
            $totalAll = Customer::where('outlet_id', $outlet->id)->count();
            $totalActive = Customer::where('outlet_id', $outlet->id)->where('is_active', true)->count();
            $totalInactive = Customer::where('outlet_id', $outlet->id)->where('is_active', false)->count();

            // Get filtered customers with required fields
            $customers = (clone $baseQuery)
                ->select('id', 'name', 'phone', 'email', 'address', 'is_active', 'created_at')
                ->orderBy('name')
                ->get()
                ->map(function ($customer) {
                    return [
                        'id' => $customer->id,
                        'nama' => $customer->name,
                        'nomor_telepon' => $customer->phone,
                        'email' => $customer->email,
                        'status' => $customer->is_active ? 'aktif' : 'non-aktif',
                        'alamat' => $customer->address,
                        'tanggal_bergabung' => $customer->created_at->format('Y-m-d'),
                    ];
                });

            $customerReport = [
                'total_pelanggan' => [
                    'semua' => $totalAll,
                    'aktif' => $totalActive,
                    'non_aktif' => $totalInactive,
                ],
                'filter' => [
                    'search' => $search,
                    'status' => $status,
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                ],
                'daftar_pelanggan' => $customers,
            ];

            return $this->ok(
                data: $customerReport,
                message: 'Laporan pelanggan berhasil diambil'
            );
        } catch (Exception $e) {
            Log::error('DashboardController::customerReport - Error', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return $this->serverError(
                message: 'Gagal mengambil laporan pelanggan'
            );
        }
    }

    /**
     * Search and filter customers for the outlet.
     */
    public function customerSearch(Outlet $outlet, Request $request): JsonResponse
    {
        try {
            $this->authorize('view', $outlet);

            // Get filter parameters from request
            $search = $request->input('search'); // For name or phone search
            $status = $request->input('status', 'all'); // all, active, inactive
            $dateFrom = $request->input('date_from'); // Registration date from
            $dateTo = $request->input('date_to'); // Registration date to
            $page = $request->input('page', 1);
            $perPage = $request->input('per_page', 15);

            // Base query for customers of this outlet
            $baseQuery = Customer::where('outlet_id', $outlet->id);

            // Apply search filter (name or phone)
            if ($search) {
                $baseQuery->where(function ($query) use ($search) {
                    $query->where('name', 'like', '%' . $search . '%')
                        ->orWhere('phone', 'like', '%' . $search . '%');
                });
            }

            // Apply status filter
            if ($status !== 'all') {
                $isActive = ($status === 'active');
                $baseQuery->where('is_active', $isActive);
            }

            // Apply registration date filter
            if ($dateFrom) {
                $baseQuery->whereDate('created_at', '>=', Carbon::parse($dateFrom)->startOfDay());
            }

            if ($dateTo) {
                $baseQuery->whereDate('created_at', '<=', Carbon::parse($dateTo)->endOfDay());
            }

            // Get total counts for all, active, and inactive customers
            $totalAll = Customer::where('outlet_id', $outlet->id)->count();
            $totalActive = Customer::where('outlet_id', $outlet->id)->where('is_active', true)->count();
            $totalInactive = Customer::where('outlet_id', $outlet->id)->where('is_active', false)->count();

            // Get paginated results
            $customers = $baseQuery
                ->select('id', 'name', 'phone', 'email', 'address', 'is_active', 'created_at')
                ->orderBy('name')
                ->paginate($perPage, ['*'], 'page', $page);

            // Format the response
            $formattedCustomers = $customers->map(function ($customer) {
                return [
                    'id' => $customer->id,
                    'nama' => $customer->name,
                    'nomor_telepon' => $customer->phone,
                    'email' => $customer->email,
                    'status' => $customer->is_active ? 'aktif' : 'non-aktif',
                    'alamat' => $customer->address,
                    'tanggal_bergabung' => $customer->created_at->format('Y-m-d'),
                ];
            });

            $response = [
                'total_pelanggan' => [
                    'semua' => $totalAll,
                    'aktif' => $totalActive,
                    'non_aktif' => $totalInactive,
                ],
                'data' => $formattedCustomers,
                'meta' => [
                    'current_page' => $customers->currentPage(),
                    'from' => $customers->firstItem(),
                    'last_page' => $customers->lastPage(),
                    'path' => $request->url(),
                    'per_page' => $customers->perPage(),
                    'to' => $customers->lastItem(),
                    'total' => $customers->total(),
                ],
                'filter' => [
                    'search' => $search,
                    'status' => $status,
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                ],
            ];

            return $this->ok(
                data: $response,
                message: 'Data pelanggan berhasil diambil'
            );
        } catch (Exception $e) {
            Log::error('DashboardController::customerSearch - Error', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return $this->serverError(
                message: 'Gagal mengambil data pelanggan'
            );
        }
    }

    /**
     * Calculate growth percentage and nominal difference.
     */
    private function calculateGrowth(float $current, float $previous): array
    {
        $nominal = $current - $previous;

        if ($previous > 0) {
            $persentase = ($nominal / $previous) * 100;
        } else {
            $persentase = $current > 0 ? 100 : 0;
        }

        return [
            'nominal' => (float) $nominal,
            'persentase' => (float) $persentase,
        ];
    }
}
