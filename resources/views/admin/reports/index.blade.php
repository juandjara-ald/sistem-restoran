@extends('layouts.app')

@section('title', 'Laporan Transaksi Penjualan')

@section('content')
<style>
@media print {
    .navbar, .d-print-none {
        display: none !important;
    }
    body {
        background: #fff !important;
    }
    .card {
        border: 1px solid #dee2e6 !important;
        box-shadow: none !important;
        break-inside: avoid;
    }
}
</style>

<div class="d-none d-print-block mb-3 border-bottom pb-2">
    <h4 class="fw-bold mb-1">RestoApp &mdash; Laporan Rekapitulasi Transaksi Penjualan</h4>
    <div class="small text-muted">
        Periode:
        {{ $tanggalMulai ? \Carbon\Carbon::parse($tanggalMulai)->format('d/m/Y') : 'Semua' }}
        s/d
        {{ $tanggalSelesai ? \Carbon\Carbon::parse($tanggalSelesai)->format('d/m/Y') : 'Sekarang' }}
        &middot; Dicetak: {{ now()->format('d/m/Y H:i') }} WIB
    </div>
</div>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 d-print-none">
    <div>
        <h4 class="fw-bold mb-0">Laporan Transaksi Penjualan</h4>
        <small class="text-muted">Rekap pendapatan, statistik metode pembayaran, menu terlaris, dan riwayat transaksi restoran.</small>
    </div>
    <button type="button" onclick="window.print()" class="btn btn-dark">Cetak Laporan</button>
</div>

@if(session('error'))
    <div class="alert alert-danger d-print-none">{{ session('error') }}</div>
@endif

{{-- Filter Laporan --}}
<div class="card shadow-sm mb-4 d-print-none">
    <div class="card-body">
        <form action="{{ route('admin.reports.index') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label for="tanggal_mulai" class="form-label small fw-semibold mb-1">Tanggal Mulai</label>
                <input type="date" name="tanggal_mulai" id="tanggal_mulai" value="{{ $tanggalMulai }}" class="form-control">
            </div>
            <div class="col-md-3">
                <label for="tanggal_selesai" class="form-label small fw-semibold mb-1">Tanggal Selesai</label>
                <input type="date" name="tanggal_selesai" id="tanggal_selesai" value="{{ $tanggalSelesai }}" class="form-control">
            </div>
            <div class="col-md-2">
                <label for="status" class="form-label small fw-semibold mb-1">Status</label>
                <select name="status" id="status" class="form-select">
                    <option value="">Semua Status</option>
                    <option value="selesai" {{ $status === 'selesai' ? 'selected' : '' }}>Selesai</option>
                    <option value="dimasak" {{ $status === 'dimasak' ? 'selected' : '' }}>Dimasak</option>
                    <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="batal" {{ $status === 'batal' ? 'selected' : '' }}>Batal</option>
                </select>
            </div>
            <div class="col-md-2">
                <label for="metode_pembayaran" class="form-label small fw-semibold mb-1">Pembayaran</label>
                <select name="metode_pembayaran" id="metode_pembayaran" class="form-select">
                    <option value="">Semua Metode</option>
                    <option value="tunai" {{ $metodePembayaran === 'tunai' ? 'selected' : '' }}>Tunai</option>
                    <option value="qris" {{ $metodePembayaran === 'qris' ? 'selected' : '' }}>QRIS</option>
                    <option value="debit" {{ $metodePembayaran === 'debit' ? 'selected' : '' }}>Debit</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-dark flex-fill">Tampilkan</button>
                <a href="{{ route('admin.reports.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

{{-- Kartu Ringkasan Statistik --}}
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card text-bg-dark shadow-sm h-100">
            <div class="card-body">
                <div class="small text-white-50">Total Pendapatan (Selesai)</div>
                <h4 class="fw-bold my-1">Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</h4>
                <small class="text-white-50">Dari {{ $jumlahSelesai }} transaksi selesai</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-bg-primary shadow-sm h-100">
            <div class="card-body">
                <div class="small text-white-50">Total Transaksi</div>
                <h4 class="fw-bold my-1">{{ $jumlahTransaksi }}</h4>
                <small class="text-white-50">{{ $jumlahSelesai }} selesai &middot; {{ $jumlahProses }} proses &middot; {{ $jumlahBatal }} batal</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-bg-success shadow-sm h-100">
            <div class="card-body">
                <div class="small text-white-50">Total Porsi Terjual</div>
                <h4 class="fw-bold my-1">{{ number_format($totalItemTerjual, 0, ',', '.') }} porsi</h4>
                <small class="text-white-50">Akumulasi menu berstatus selesai</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-bg-warning shadow-sm h-100">
            <div class="card-body">
                <div class="small">Rata-rata Transaksi</div>
                <h4 class="fw-bold my-1">Rp {{ number_format($rataRataTransaksi, 0, ',', '.') }}</h4>
                <small>Per transaksi selesai</small>
            </div>
        </div>
    </div>
</div>

{{-- Rekap Pembayaran & Menu Terlaris --}}
<div class="row g-3 mb-4">
    <div class="col-lg-5">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-dark text-white fw-bold">Rekap Metode Pembayaran (Selesai)</div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Metode</th>
                                <th class="text-center" width="110">Transaksi</th>
                                <th class="text-end">Total Pendapatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach(['tunai' => 'Tunai', 'qris' => 'QRIS', 'debit' => 'Debit'] as $kode => $label)
                                @php
                                    $row = $rekapPembayaran->get($kode);
                                @endphp
                                <tr>
                                    <td class="fw-semibold">{{ $label }}</td>
                                    <td class="text-center">{{ $row->jumlah_transaksi ?? 0 }}</td>
                                    <td class="text-end fw-semibold">Rp {{ number_format($row->total_pendapatan ?? 0, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-dark text-white fw-bold">Top 5 Menu Terlaris (Transaksi Selesai)</div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th width="45">No</th>
                                <th>Menu</th>
                                <th>Kategori</th>
                                <th class="text-center" width="90">Terjual</th>
                                <th class="text-end" width="140">Omzet</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($menuTerlaris as $item)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td class="fw-semibold">{{ $item->menu->nama_menu ?? 'Menu dihapus' }}</td>
                                    <td><span class="badge bg-info text-dark">{{ $item->menu->category->nama_kategori ?? '-' }}</span></td>
                                    <td class="text-center fw-semibold">{{ $item->total_terjual }} porsi</td>
                                    <td class="text-end fw-semibold">Rp {{ number_format($item->total_omzet, 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-3">Belum ada transaksi selesai pada periode ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Rekap Pendapatan Harian --}}
@if($rekapHarian->isNotEmpty())
<div class="card shadow-sm mb-4">
    <div class="card-header bg-dark text-white fw-bold">Rekap Pendapatan Harian (Transaksi Selesai)</div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-sm table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th width="60">No</th>
                        <th>Tanggal</th>
                        <th class="text-center" width="160">Jumlah Transaksi</th>
                        <th class="text-end" width="200">Pendapatan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rekapHarian as $harian)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td class="fw-semibold">{{ \Carbon\Carbon::parse($harian->tanggal)->format('d/m/Y') }}</td>
                            <td class="text-center">{{ $harian->jumlah_transaksi }}</td>
                            <td class="text-end fw-semibold">Rp {{ number_format($harian->total_pendapatan, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif

{{-- Tabel Rincian Transaksi --}}
<div class="card shadow-sm">
    <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
        <span class="fw-bold">Riwayat Transaksi Pesanan</span>
        <span class="badge bg-light text-dark">{{ $orders->count() }} data</span>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th width="50">No</th>
                        <th width="85">ID</th>
                        <th width="140">Tanggal &amp; Waktu</th>
                        <th>Kasir</th>
                        <th>Pelanggan &amp; Meja</th>
                        <th>Rincian Menu</th>
                        <th width="105">Pembayaran</th>
                        <th width="100">Status</th>
                        <th width="140" class="text-end">Total Harga</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $totalDitampilkanSelesai = 0;
                    @endphp
                    @forelse($orders as $order)
                        @php
                            if ($order->status === 'selesai') {
                                $totalDitampilkanSelesai += $order->total_harga;
                            }
                            $statusBadge = match($order->status) {
                                'pending' => 'bg-warning text-dark',
                                'dimasak' => 'bg-info text-dark',
                                'selesai' => 'bg-success',
                                'batal'   => 'bg-danger',
                                default   => 'bg-secondary',
                            };
                        @endphp
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td class="fw-bold">#{{ str_pad((string) $order->id, 4, '0', STR_PAD_LEFT) }}</td>
                            <td class="small">
                                <div>{{ $order->created_at->format('d/m/Y') }}</div>
                                <div class="text-muted">{{ $order->created_at->format('H:i') }} WIB</div>
                            </td>
                            <td>{{ $order->user->name ?? '-' }}</td>
                            <td>
                                <div class="fw-semibold">{{ $order->nama_pelanggan }}</div>
                                <small class="text-muted">Meja: {{ $order->nomor_meja }}</small>
                            </td>
                            <td>
                                <ul class="list-unstyled mb-0 small">
                                    @foreach($order->orderItems as $item)
                                        <li>
                                            <span class="fw-semibold">{{ $item->jumlah }}x</span>
                                            {{ $item->menu->nama_menu ?? 'Menu dihapus' }}
                                            <span class="text-muted">(Rp {{ number_format($item->subtotal, 0, ',', '.') }})</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </td>
                            <td>
                                <span class="badge bg-secondary text-uppercase">{{ $order->metode_pembayaran }}</span>
                            </td>
                            <td>
                                <span class="badge {{ $statusBadge }} text-uppercase">{{ $order->status }}</span>
                            </td>
                            <td class="text-end fw-bold {{ $order->status === 'batal' ? 'text-decoration-line-through text-muted' : '' }}">
                                Rp {{ number_format($order->total_harga, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">
                                Belum ada data transaksi yang sesuai dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if($orders->isNotEmpty())
                    <tfoot>
                        <tr class="table-light">
                            <th colspan="8" class="text-end">Total Pendapatan (Transaksi Selesai yang Ditampilkan)</th>
                            <th class="text-end fs-6 text-success">Rp {{ number_format($totalDitampilkanSelesai, 0, ',', '.') }}</th>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection
