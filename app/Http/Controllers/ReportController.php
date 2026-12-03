<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    private const VALID_STATUSES = ['pending', 'dimasak', 'selesai', 'batal'];
    private const VALID_PAYMENTS = ['tunai', 'qris', 'debit'];

    /**
     * Tampilkan rekap laporan transaksi penjualan untuk Admin.
     */
    public function index(Request $request)
    {
        $tanggalMulai = $this->sanitizeDate($request->query('tanggal_mulai'));
        $tanggalSelesai = $this->sanitizeDate($request->query('tanggal_selesai'));
        $status = $request->query('status');
        $metodePembayaran = $request->query('metode_pembayaran');

        if (!in_array($status, self::VALID_STATUSES, true)) {
            $status = null;
        }

        if (!in_array($metodePembayaran, self::VALID_PAYMENTS, true)) {
            $metodePembayaran = null;
        }

        if ($tanggalMulai && $tanggalSelesai && $tanggalMulai > $tanggalSelesai) {
            [$tanggalMulai, $tanggalSelesai] = [$tanggalSelesai, $tanggalMulai];
        }

        $baseQuery = Order::query();

        if ($tanggalMulai) {
            $baseQuery->whereDate('created_at', '>=', $tanggalMulai);
        }

        if ($tanggalSelesai) {
            $baseQuery->whereDate('created_at', '<=', $tanggalSelesai);
        }

        if ($metodePembayaran) {
            $baseQuery->where('metode_pembayaran', $metodePembayaran);
        }

        $ordersQuery = (clone $baseQuery)->with(['user', 'orderItems.menu'])->latest();

        if ($status) {
            $ordersQuery->where('status', $status);
        }

        $orders = $ordersQuery->get();

        // Rekap keuangan selalu dihitung dari transaksi berstatus 'selesai'
        $completedQuery = (clone $baseQuery)->where('status', 'selesai');
        $completedOrderIds = (clone $completedQuery)->pluck('id');

        $totalPendapatan = (int) (clone $completedQuery)->sum('total_harga');
        $jumlahTransaksi = (int) (clone $baseQuery)->count();
        $jumlahSelesai = (int) $completedOrderIds->count();
        $jumlahProses = (int) (clone $baseQuery)->whereIn('status', ['pending', 'dimasak'])->count();
        $jumlahBatal = (int) (clone $baseQuery)->where('status', 'batal')->count();
        $rataRataTransaksi = $jumlahSelesai > 0 ? (int) round($totalPendapatan / $jumlahSelesai) : 0;

        $totalItemTerjual = $completedOrderIds->isNotEmpty()
            ? (int) OrderItem::whereIn('order_id', $completedOrderIds)->sum('jumlah')
            : 0;

        $rekapPembayaran = (clone $completedQuery)
            ->selectRaw('metode_pembayaran, COUNT(*) as jumlah_transaksi, SUM(total_harga) as total_pendapatan')
            ->groupBy('metode_pembayaran')
            ->get()
            ->keyBy('metode_pembayaran');

        $menuTerlaris = $completedOrderIds->isNotEmpty()
            ? OrderItem::whereIn('order_id', $completedOrderIds)
                ->selectRaw('menu_id, SUM(jumlah) as total_terjual, SUM(subtotal) as total_omzet')
                ->groupBy('menu_id')
                ->orderByDesc('total_terjual')
                ->with('menu.category')
                ->limit(5)
                ->get()
            : collect();

        $rekapHarian = (clone $completedQuery)
            ->selectRaw('DATE(created_at) as tanggal, COUNT(*) as jumlah_transaksi, SUM(total_harga) as total_pendapatan')
            ->groupByRaw('DATE(created_at)')
            ->orderByDesc('tanggal')
            ->get();

        return view('admin.reports.index', compact(
            'orders',
            'tanggalMulai',
            'tanggalSelesai',
            'status',
            'metodePembayaran',
            'totalPendapatan',
            'jumlahTransaksi',
            'jumlahSelesai',
            'jumlahProses',
            'jumlahBatal',
            'rataRataTransaksi',
            'totalItemTerjual',
            'rekapPembayaran',
            'menuTerlaris',
            'rekapHarian'
        ));
    }

    private function sanitizeDate(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        [$year, $month, $day] = array_map('intval', explode('-', $value));

        return checkdate($month, $day, $year) ? $value : null;
    }
}
