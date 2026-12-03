@extends('layouts.app')

@section('title', 'Transaksi Pesanan Kasir')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Transaksi Pesanan Kasir</h4>
        <small class="text-muted">Kelola pesanan pelanggan, antrean dapur, dan pembatalan pesanan.</small>
    </div>
    <a href="{{ route('kasir.orders.create') }}" class="btn btn-dark">+ Buat Pesanan Baru</a>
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

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <a href="{{ route('kasir.orders.index', ['status' => 'pending']) }}" class="text-decoration-none">
            <div class="card text-bg-warning shadow-sm {{ $status === 'pending' ? 'border border-dark border-2' : '' }}">
                <div class="card-body py-3">
                    <div class="small fw-semibold">Pending</div>
                    <h3 class="fw-bold mb-0">{{ $ringkasan['pending'] }}</h3>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="{{ route('kasir.orders.index', ['status' => 'dimasak']) }}" class="text-decoration-none">
            <div class="card text-bg-info shadow-sm {{ $status === 'dimasak' ? 'border border-dark border-2' : '' }}">
                <div class="card-body py-3">
                    <div class="small fw-semibold">Sedang Dimasak</div>
                    <h3 class="fw-bold mb-0">{{ $ringkasan['dimasak'] }}</h3>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="{{ route('kasir.orders.index', ['status' => 'selesai']) }}" class="text-decoration-none">
            <div class="card text-bg-success shadow-sm {{ $status === 'selesai' ? 'border border-dark border-2' : '' }}">
                <div class="card-body py-3">
                    <div class="small fw-semibold">Selesai</div>
                    <h3 class="fw-bold mb-0">{{ $ringkasan['selesai'] }}</h3>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="{{ route('kasir.orders.index', ['status' => 'batal']) }}" class="text-decoration-none">
            <div class="card text-bg-danger shadow-sm {{ $status === 'batal' ? 'border border-dark border-2' : '' }}">
                <div class="card-body py-3">
                    <div class="small fw-semibold">Dibatalkan</div>
                    <h3 class="fw-bold mb-0">{{ $ringkasan['batal'] }}</h3>
                </div>
            </div>
        </a>
    </div>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-body">
        <form action="{{ route('kasir.orders.index') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label for="search" class="form-label small fw-semibold mb-1">Cari Pesanan</label>
                <input type="text" name="search" id="search" value="{{ $search }}" class="form-control" placeholder="Nama pelanggan, nomor meja, atau ID pesanan...">
            </div>
            <div class="col-md-4">
                <label for="status" class="form-label small fw-semibold mb-1">Filter Status</label>
                <select name="status" id="status" class="form-select">
                    <option value="">Semua Status</option>
                    <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="dimasak" {{ $status === 'dimasak' ? 'selected' : '' }}>Dimasak</option>
                    <option value="selesai" {{ $status === 'selesai' ? 'selected' : '' }}>Selesai</option>
                    <option value="batal" {{ $status === 'batal' ? 'selected' : '' }}>Batal</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-dark flex-fill">Filter</button>
                <a href="{{ route('kasir.orders.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th width="90">ID</th>
                        <th width="145">Waktu</th>
                        <th>Meja &amp; Pelanggan</th>
                        <th>Item Pesanan</th>
                        <th width="110">Pembayaran</th>
                        <th width="135">Total Harga</th>
                        <th width="105">Status</th>
                        <th width="250">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                        @php
                            $statusBadge = match($order->status) {
                                'pending' => 'bg-warning text-dark',
                                'dimasak' => 'bg-info text-dark',
                                'selesai' => 'bg-success',
                                'batal'   => 'bg-danger',
                                default   => 'bg-secondary',
                            };
                        @endphp
                        <tr>
                            <td class="fw-bold">#{{ str_pad((string) $order->id, 4, '0', STR_PAD_LEFT) }}</td>
                            <td class="small">
                                <div>{{ $order->created_at->format('d/m/Y') }}</div>
                                <div class="text-muted">{{ $order->created_at->format('H:i') }} WIB</div>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $order->nama_pelanggan }}</div>
                                <small class="text-muted">Meja: {{ $order->nomor_meja }} &middot; Kasir: {{ $order->user->name ?? '-' }}</small>
                            </td>
                            <td>
                                <ul class="list-unstyled mb-0 small">
                                    @foreach($order->orderItems as $item)
                                        <li>
                                            <span class="fw-semibold">{{ $item->jumlah }}x</span>
                                            {{ $item->menu->nama_menu ?? 'Menu dihapus' }}
                                        </li>
                                    @endforeach
                                </ul>
                            </td>
                            <td>
                                <span class="badge bg-secondary text-uppercase">{{ $order->metode_pembayaran }}</span>
                            </td>
                            <td class="fw-bold">
                                Rp {{ number_format($order->total_harga, 0, ',', '.') }}
                            </td>
                            <td>
                                <span class="badge {{ $statusBadge }} text-uppercase">{{ $order->status }}</span>
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    <a href="{{ route('kasir.orders.show', $order) }}" class="btn btn-outline-dark btn-sm">Detail</a>

                                    @if($order->status === 'pending')
                                        <form action="{{ route('kasir.orders.update', $order) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="status" value="dimasak">
                                            <button type="submit" class="btn btn-info btn-sm text-dark fw-semibold">Masak</button>
                                        </form>

                                        <a href="{{ route('kasir.orders.edit', $order) }}" class="btn btn-warning btn-sm">Edit</a>

                                        <form action="{{ route('kasir.orders.destroy', $order) }}" method="POST" class="d-inline" onsubmit="return confirm('Batalkan pesanan #{{ str_pad((string) $order->id, 4, '0', STR_PAD_LEFT) }} dan kembalikan stok menu?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm">Batalkan</button>
                                        </form>
                                    @elseif($order->status === 'dimasak')
                                        <form action="{{ route('kasir.orders.update', $order) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="status" value="selesai">
                                            <button type="submit" class="btn btn-success btn-sm fw-semibold">Selesai</button>
                                        </form>

                                        <a href="{{ route('kasir.orders.edit', $order) }}" class="btn btn-warning btn-sm">Edit</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                Belum ada data pesanan yang sesuai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
