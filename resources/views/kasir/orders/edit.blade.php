@extends('layouts.app')

@section('title', 'Edit Pesanan #' . str_pad((string) $order->id, 4, '0', STR_PAD_LEFT))

@section('content')
@php
    $orderCode = '#' . str_pad((string) $order->id, 4, '0', STR_PAD_LEFT);
    $statusLabels = [
        'pending' => 'Pending (Menunggu Diproses)',
        'dimasak' => 'Dimasak (Sedang Disiapkan Dapur)',
        'selesai' => 'Selesai (Transaksi Selesai)',
        'batal'   => 'Batal (Batalkan Pesanan & Kembalikan Stok)',
    ];
@endphp

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-0">Ubah Pesanan {{ $orderCode }}</h4>
        <small class="text-muted">Perbarui informasi pelanggan, pembayaran, atau progres status pesanan.</small>
    </div>
    <a href="{{ route('kasir.orders.index') }}" class="btn btn-secondary">Kembali</a>
</div>

@if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white fw-bold">Form Pembaruan Pesanan</div>
            <div class="card-body">
                <form action="{{ route('kasir.orders.update', $order) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="nomor_meja" class="form-label fw-semibold">Nomor Meja</label>
                        <input type="text" name="nomor_meja" id="nomor_meja" value="{{ old('nomor_meja', $order->nomor_meja) }}" class="form-control @error('nomor_meja') is-invalid @enderror" required>
                        @error('nomor_meja')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="nama_pelanggan" class="form-label fw-semibold">Nama Pelanggan</label>
                        <input type="text" name="nama_pelanggan" id="nama_pelanggan" value="{{ old('nama_pelanggan', $order->nama_pelanggan) }}" class="form-control @error('nama_pelanggan') is-invalid @enderror" required>
                        @error('nama_pelanggan')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="metode_pembayaran" class="form-label fw-semibold">Metode Pembayaran</label>
                        <select name="metode_pembayaran" id="metode_pembayaran" class="form-select @error('metode_pembayaran') is-invalid @enderror" required>
                            <option value="tunai" {{ old('metode_pembayaran', $order->metode_pembayaran) === 'tunai' ? 'selected' : '' }}>Tunai</option>
                            <option value="qris" {{ old('metode_pembayaran', $order->metode_pembayaran) === 'qris' ? 'selected' : '' }}>QRIS</option>
                            <option value="debit" {{ old('metode_pembayaran', $order->metode_pembayaran) === 'debit' ? 'selected' : '' }}>Debit</option>
                        </select>
                        @error('metode_pembayaran')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="status" class="form-label fw-semibold">Status Pesanan</label>
                        <select name="status" id="status" class="form-select @error('status') is-invalid @enderror" required>
                            @foreach($allowedStatuses as $st)
                                <option value="{{ $st }}" {{ old('status', $order->status) === $st ? 'selected' : '' }}>
                                    {{ $statusLabels[$st] ?? strtoupper($st) }}
                                </option>
                            @endforeach
                        </select>
                        @error('status')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">
                            Alur status: <strong>pending &rarr; dimasak &rarr; selesai</strong>. Pembatalan hanya dapat dilakukan saat status masih <strong>pending</strong> (stok menu akan dikembalikan otomatis).
                        </div>
                    </div>

                    <div id="cancelWarning" class="alert alert-warning d-none">
                        <strong>Perhatian:</strong> Mengubah status menjadi <strong>Batal</strong> akan mengembalikan seluruh stok menu pada pesanan ini dan pesanan tidak dapat diubah kembali.
                    </div>

                    <div class="d-flex justify-content-between">
                        <a href="{{ route('kasir.orders.show', $order) }}" class="btn btn-outline-secondary">Lihat Detail</a>
                        <button type="submit" class="btn btn-dark fw-semibold">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white fw-bold">Rincian Item Pesanan</div>
            <div class="card-body">
                <ul class="list-group list-group-flush mb-3">
                    @foreach($order->orderItems as $item)
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-semibold">{{ $item->menu->nama_menu ?? 'Menu dihapus' }}</div>
                                <small class="text-muted">{{ $item->jumlah }} porsi</small>
                            </div>
                            <span class="fw-semibold">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                        </li>
                    @endforeach
                </ul>

                <div class="p-3 bg-light border rounded d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">Total Harga</span>
                    <span class="fs-5 fw-bold text-success">Rp {{ number_format($order->total_harga, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const statusSelect = document.getElementById('status');
    const cancelWarning = document.getElementById('cancelWarning');

    function toggleWarning() {
        if (!statusSelect || !cancelWarning) return;
        cancelWarning.classList.toggle('d-none', statusSelect.value !== 'batal');
    }

    if (statusSelect) {
        statusSelect.addEventListener('change', toggleWarning);
        toggleWarning();
    }
});
</script>
@endsection
