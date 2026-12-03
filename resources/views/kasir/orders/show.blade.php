@extends('layouts.app')

@section('title', 'Detail Pesanan #' . str_pad((string) $order->id, 4, '0', STR_PAD_LEFT))

@section('content')
@php
    $orderCode = '#' . str_pad((string) $order->id, 4, '0', STR_PAD_LEFT);
    $statusBadge = match($order->status) {
        'pending' => 'bg-warning text-dark',
        'dimasak' => 'bg-info text-dark',
        'selesai' => 'bg-success',
        'batal'   => 'bg-danger',
        default   => 'bg-secondary',
    };
@endphp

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
    }
}
</style>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 d-print-none">
    <div>
        <h4 class="fw-bold mb-0">Detail Pesanan {{ $orderCode }}</h4>
        <small class="text-muted">Rincian menu, status pengerjaan dapur, dan informasi pembayaran.</small>
    </div>
    <div class="d-flex gap-2">
        <button type="button" onclick="window.print()" class="btn btn-outline-dark">Cetak Struk</button>
        <a href="{{ route('kasir.orders.index') }}" class="btn btn-secondary">Kembali</a>
    </div>
</div>

@if(session('error'))
    <div class="alert alert-danger d-print-none">{{ session('error') }}</div>
@endif

<div class="card shadow-sm mb-4">
    <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
        <span class="fw-bold">RestoApp &mdash; Struk Pesanan {{ $orderCode }}</span>
        <span class="badge {{ $statusBadge }} text-uppercase">{{ $order->status }}</span>
    </div>
    <div class="card-body">
        {{-- Progres Status Pesanan --}}
        <div class="mb-4 d-print-none">
            @if($order->status === 'batal')
                <div class="alert alert-danger mb-0">
                    <strong>Pesanan Dibatalkan:</strong> Pesanan ini telah dibatalkan dan stok menu sudah dikembalikan.
                </div>
            @else
                <div class="d-flex justify-content-between align-items-center text-center gap-2">
                    <div class="flex-fill p-2 rounded border {{ in_array($order->status, ['pending', 'dimasak', 'selesai']) ? 'bg-warning-subtle border-warning fw-bold' : 'bg-light text-muted' }}">
                        1. Pending
                    </div>
                    <span class="fw-bold text-muted">&rarr;</span>
                    <div class="flex-fill p-2 rounded border {{ in_array($order->status, ['dimasak', 'selesai']) ? 'bg-info-subtle border-info fw-bold' : 'bg-light text-muted' }}">
                        2. Dimasak
                    </div>
                    <span class="fw-bold text-muted">&rarr;</span>
                    <div class="flex-fill p-2 rounded border {{ $order->status === 'selesai' ? 'bg-success-subtle border-success fw-bold' : 'bg-light text-muted' }}">
                        3. Selesai
                    </div>
                </div>
            @endif
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <table class="table table-sm table-borderless mb-0">
                    <tr>
                        <th width="150" class="text-muted">ID Pesanan</th>
                        <td class="fw-bold">{{ $orderCode }}</td>
                    </tr>
                    <tr>
                        <th class="text-muted">Nama Pelanggan</th>
                        <td class="fw-semibold">{{ $order->nama_pelanggan }}</td>
                    </tr>
                    <tr>
                        <th class="text-muted">Nomor Meja</th>
                        <td>{{ $order->nomor_meja }}</td>
                    </tr>
                </table>
            </div>
            <div class="col-md-6">
                <table class="table table-sm table-borderless mb-0">
                    <tr>
                        <th width="150" class="text-muted">Tanggal &amp; Waktu</th>
                        <td>{{ $order->created_at->format('d/m/Y H:i') }} WIB</td>
                    </tr>
                    <tr>
                        <th class="text-muted">Kasir</th>
                        <td>{{ $order->user->name ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th class="text-muted">Metode Pembayaran</th>
                        <td><span class="badge bg-secondary text-uppercase">{{ $order->metode_pembayaran }}</span></td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th width="55">No</th>
                        <th>Nama Menu</th>
                        <th width="150">Kategori</th>
                        <th width="140" class="text-end">Harga Satuan</th>
                        <th width="90" class="text-center">Jumlah</th>
                        <th width="150" class="text-end">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->orderItems as $item)
                        @php
                            $hargaSatuan = $item->jumlah > 0 ? (int) round($item->subtotal / $item->jumlah) : ($item->menu->harga ?? 0);
                        @endphp
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td class="fw-semibold">{{ $item->menu->nama_menu ?? 'Menu telah dihapus' }}</td>
                            <td>
                                <span class="badge bg-info text-dark">{{ $item->menu->category->nama_kategori ?? '-' }}</span>
                            </td>
                            <td class="text-end">Rp {{ number_format($hargaSatuan, 0, ',', '.') }}</td>
                            <td class="text-center fw-semibold">{{ $item->jumlah }}</td>
                            <td class="text-end fw-semibold">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="table-light">
                        <th colspan="4" class="text-end">Total Item</th>
                        <th class="text-center">{{ $order->orderItems->sum('jumlah') }}</th>
                        <th class="text-end fs-5 text-success">Rp {{ number_format($order->total_harga, 0, ',', '.') }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    @if(in_array($order->status, ['pending', 'dimasak'], true))
        <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 d-print-none">
            <div class="d-flex flex-wrap gap-2">
                @if($order->status === 'pending')
                    <form action="{{ route('kasir.orders.update', $order) }}" method="POST" class="d-inline">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="status" value="dimasak">
                        <input type="hidden" name="redirect_to" value="show">
                        <button type="submit" class="btn btn-info text-dark fw-semibold">Proses ke Dimasak</button>
                    </form>
                @elseif($order->status === 'dimasak')
                    <form action="{{ route('kasir.orders.update', $order) }}" method="POST" class="d-inline">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="status" value="selesai">
                        <input type="hidden" name="redirect_to" value="show">
                        <button type="submit" class="btn btn-success fw-semibold">Tandai Selesai</button>
                    </form>
                @endif

                <a href="{{ route('kasir.orders.edit', $order) }}" class="btn btn-warning">Edit Pesanan</a>
            </div>

            @if($order->status === 'pending')
                <form action="{{ route('kasir.orders.destroy', $order) }}" method="POST" class="d-inline" onsubmit="return confirm('Batalkan pesanan {{ $orderCode }} dan kembalikan stok menu?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">Batalkan Pesanan</button>
                </form>
            @endif
        </div>
    @endif
</div>
@endsection
