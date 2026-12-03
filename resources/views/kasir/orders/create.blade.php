@extends('layouts.app')

@section('title', 'Buat Pesanan Baru')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-0">Buat Pesanan Baru</h4>
        <small class="text-muted">Pilih satu atau beberapa menu sekaligus; total harga dihitung otomatis dan stok berkurang saat pesanan disimpan.</small>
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

<form action="{{ route('kasir.orders.store') }}" method="POST" id="orderForm">
    @csrf
    <div class="row g-4">
        {{-- Kiri: Katalog Pilihan Menu --}}
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-header bg-dark text-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span class="fw-bold">Pilih Menu Pesanan</span>
                    <input type="text" id="menuSearchInput" class="form-control form-control-sm" style="max-width: 240px;" placeholder="Cari nama menu...">
                </div>
                <div class="card-body">
                    <div class="d-flex flex-wrap gap-2 mb-3" id="categoryFilterBar">
                        <button type="button" class="btn btn-sm btn-dark category-filter-btn" data-category="all">Semua</button>
                        @foreach($categories as $category)
                            <button type="button" class="btn btn-sm btn-outline-dark category-filter-btn" data-category="{{ $category->id }}">
                                {{ $category->nama_kategori }}
                            </button>
                        @endforeach
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th width="70">Foto</th>
                                    <th>Menu</th>
                                    <th width="120">Harga</th>
                                    <th width="90" class="text-center">Stok</th>
                                    <th width="150" class="text-center">Jumlah</th>
                                    <th width="130" class="text-end">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody id="menuTableBody">
                                @forelse($menus as $menu)
                                    @php
                                        $oldQty = (int) old('items.' . $menu->id, 0);
                                        $isHabis = $menu->stok <= 0;
                                        $stokBadge = $isHabis ? 'bg-danger' : ($menu->stok <= 5 ? 'bg-warning text-dark' : 'bg-success');
                                    @endphp
                                    <tr class="menu-row {{ $isHabis ? 'table-secondary opacity-75' : '' }}"
                                        data-category="{{ $menu->category_id }}"
                                        data-name="{{ strtolower($menu->nama_menu) }}">
                                        <td class="text-center">
                                            @if($menu->gambar)
                                                <img src="{{ asset('storage/' . $menu->gambar) }}" alt="{{ $menu->nama_menu }}" class="img-thumbnail" style="width: 56px; height: 56px; object-fit: cover;">
                                            @else
                                                <span class="badge bg-secondary">No Foto</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="fw-semibold">{{ $menu->nama_menu }}</div>
                                            <span class="badge bg-info text-dark">{{ $menu->category->nama_kategori ?? '-' }}</span>
                                            @if($menu->deskripsi)
                                                <div class="small text-muted mt-1">{{ \Illuminate\Support\Str::limit($menu->deskripsi, 55) }}</div>
                                            @endif
                                        </td>
                                        <td class="fw-semibold">Rp {{ number_format($menu->harga, 0, ',', '.') }}</td>
                                        <td class="text-center">
                                            <span class="badge {{ $stokBadge }}">{{ $isHabis ? 'Habis' : $menu->stok }}</span>
                                        </td>
                                        <td>
                                            @if($isHabis)
                                                <div class="text-center small text-danger fw-semibold">Stok habis</div>
                                            @else
                                                <div class="input-group input-group-sm">
                                                    <button type="button" class="btn btn-outline-secondary btn-qty-minus" data-menu-id="{{ $menu->id }}">-</button>
                                                    <input type="number"
                                                           name="items[{{ $menu->id }}]"
                                                           id="qty-{{ $menu->id }}"
                                                           value="{{ min($oldQty, $menu->stok) }}"
                                                           min="0"
                                                           max="{{ $menu->stok }}"
                                                           data-menu-id="{{ $menu->id }}"
                                                           data-name="{{ $menu->nama_menu }}"
                                                           data-price="{{ $menu->harga }}"
                                                           data-stock="{{ $menu->stok }}"
                                                           class="form-control text-center qty-input">
                                                    <button type="button" class="btn btn-outline-secondary btn-qty-plus" data-menu-id="{{ $menu->id }}">+</button>
                                                </div>
                                            @endif
                                        </td>
                                        <td class="text-end fw-semibold row-subtotal" id="subtotal-{{ $menu->id }}">
                                            Rp 0
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">Belum ada data menu tersedia.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- Kanan: Detail Pelanggan & Ringkasan Keranjang --}}
        <div class="col-lg-4">
            <div class="card shadow-sm sticky-top" style="top: 1rem;">
                <div class="card-header bg-dark text-white fw-bold">Detail &amp; Ringkasan Pesanan</div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="nomor_meja" class="form-label fw-semibold">Nomor Meja</label>
                        <input type="text" name="nomor_meja" id="nomor_meja" value="{{ old('nomor_meja') }}" class="form-control @error('nomor_meja') is-invalid @enderror" placeholder="Contoh: Meja 01 / Takeaway" required>
                        @error('nomor_meja')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="nama_pelanggan" class="form-label fw-semibold">Nama Pelanggan</label>
                        <input type="text" name="nama_pelanggan" id="nama_pelanggan" value="{{ old('nama_pelanggan') }}" class="form-control @error('nama_pelanggan') is-invalid @enderror" placeholder="Masukkan nama pelanggan" required>
                        @error('nama_pelanggan')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="metode_pembayaran" class="form-label fw-semibold">Metode Pembayaran</label>
                        <select name="metode_pembayaran" id="metode_pembayaran" class="form-select @error('metode_pembayaran') is-invalid @enderror" required>
                            <option value="tunai" {{ old('metode_pembayaran', 'tunai') === 'tunai' ? 'selected' : '' }}>Tunai</option>
                            <option value="qris" {{ old('metode_pembayaran') === 'qris' ? 'selected' : '' }}>QRIS</option>
                            <option value="debit" {{ old('metode_pembayaran') === 'debit' ? 'selected' : '' }}>Debit</option>
                        </select>
                        @error('metode_pembayaran')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <hr>

                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-semibold">Item Dipilih</span>
                        <span class="badge bg-dark" id="totalItemsBadge">0 porsi</span>
                    </div>

                    <div id="cartSummary" class="mb-3 small">
                        <div class="text-muted fst-italic">Belum ada menu yang dipilih.</div>
                    </div>

                    <div class="p-3 bg-light border rounded mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-semibold">Total Harga</span>
                            <span class="fs-5 fw-bold text-success" id="grandTotal">Rp 0</span>
                        </div>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-dark fw-bold py-2" id="submitOrderBtn">Simpan Pesanan</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="resetOrderBtn">Reset Pilihan Menu</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const qtyInputs = Array.from(document.querySelectorAll('.qty-input'));
    const cartSummary = document.getElementById('cartSummary');
    const grandTotalEl = document.getElementById('grandTotal');
    const totalItemsBadge = document.getElementById('totalItemsBadge');
    const resetOrderBtn = document.getElementById('resetOrderBtn');
    const menuSearchInput = document.getElementById('menuSearchInput');
    const categoryButtons = Array.from(document.querySelectorAll('.category-filter-btn'));
    const menuRows = Array.from(document.querySelectorAll('.menu-row'));

    let activeCategory = 'all';

    function formatRupiah(amount) {
        return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function recalculateOrder() {
        let grandTotal = 0;
        let totalQty = 0;
        const selectedItems = [];

        qtyInputs.forEach(function (input) {
            const maxStock = parseInt(input.dataset.stock, 10) || 0;
            let qty = parseInt(input.value, 10);

            if (isNaN(qty) || qty < 0) {
                qty = 0;
            } else if (qty > maxStock) {
                qty = maxStock;
            }
            input.value = qty;

            const price = parseInt(input.dataset.price, 10) || 0;
            const subtotal = qty * price;
            const subtotalEl = document.getElementById('subtotal-' + input.dataset.menuId);

            if (subtotalEl) {
                subtotalEl.textContent = formatRupiah(subtotal);
                subtotalEl.classList.toggle('text-success', qty > 0);
            }

            const row = input.closest('tr');
            if (row) {
                row.classList.toggle('table-success', qty > 0);
            }

            if (qty > 0) {
                grandTotal += subtotal;
                totalQty += qty;
                selectedItems.push({
                    id: input.dataset.menuId,
                    name: input.dataset.name,
                    qty: qty,
                    subtotal: subtotal
                });
            }
        });

        grandTotalEl.textContent = formatRupiah(grandTotal);
        totalItemsBadge.textContent = totalQty + ' porsi';

        if (selectedItems.length === 0) {
            cartSummary.innerHTML = '<div class="text-muted fst-italic">Belum ada menu yang dipilih.</div>';
        } else {
            cartSummary.innerHTML = selectedItems.map(function (item) {
                return '<div class="d-flex justify-content-between align-items-center py-1 border-bottom">' +
                    '<div><span class="fw-semibold">' + item.qty + 'x</span> ' + escapeHtml(item.name) + '</div>' +
                    '<div class="d-flex align-items-center gap-2">' +
                        '<span class="fw-semibold">' + formatRupiah(item.subtotal) + '</span>' +
                        '<button type="button" class="btn btn-sm btn-link text-danger p-0 text-decoration-none btn-remove-item" data-menu-id="' + item.id + '" title="Hapus">&times;</button>' +
                    '</div>' +
                '</div>';
            }).join('');

            cartSummary.querySelectorAll('.btn-remove-item').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const targetInput = document.getElementById('qty-' + btn.dataset.menuId);
                    if (targetInput) {
                        targetInput.value = 0;
                        recalculateOrder();
                    }
                });
            });
        }
    }

    function applyMenuFilter() {
        const keyword = (menuSearchInput.value || '').trim().toLowerCase();

        menuRows.forEach(function (row) {
            const matchCategory = activeCategory === 'all' || row.dataset.category === activeCategory;
            const matchKeyword = keyword === '' || row.dataset.name.includes(keyword);
            row.style.display = (matchCategory && matchKeyword) ? '' : 'none';
        });
    }

    document.querySelectorAll('.btn-qty-plus').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const input = document.getElementById('qty-' + btn.dataset.menuId);
            if (!input) return;
            const maxStock = parseInt(input.dataset.stock, 10) || 0;
            const current = parseInt(input.value, 10) || 0;
            if (current < maxStock) {
                input.value = current + 1;
                recalculateOrder();
            }
        });
    });

    document.querySelectorAll('.btn-qty-minus').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const input = document.getElementById('qty-' + btn.dataset.menuId);
            if (!input) return;
            const current = parseInt(input.value, 10) || 0;
            if (current > 0) {
                input.value = current - 1;
                recalculateOrder();
            }
        });
    });

    qtyInputs.forEach(function (input) {
        input.addEventListener('input', recalculateOrder);
        input.addEventListener('change', recalculateOrder);
    });

    if (resetOrderBtn) {
        resetOrderBtn.addEventListener('click', function () {
            qtyInputs.forEach(function (input) {
                input.value = 0;
            });
            recalculateOrder();
        });
    }

    categoryButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            activeCategory = btn.dataset.category;
            categoryButtons.forEach(function (b) {
                b.classList.remove('btn-dark');
                b.classList.add('btn-outline-dark');
            });
            btn.classList.remove('btn-outline-dark');
            btn.classList.add('btn-dark');
            applyMenuFilter();
        });
    });

    if (menuSearchInput) {
        menuSearchInput.addEventListener('input', applyMenuFilter);
    }

    recalculateOrder();
});
</script>
@endsection
