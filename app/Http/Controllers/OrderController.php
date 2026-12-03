<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    private const VALID_STATUSES = ['pending', 'dimasak', 'selesai', 'batal'];

    private const ALLOWED_TRANSITIONS = [
        'pending' => ['pending', 'dimasak', 'batal'],
        'dimasak' => ['dimasak', 'selesai'],
        'selesai' => [],
        'batal'   => [],
    ];

    /**
     * Tampilkan daftar pesanan kasir beserta filter status dan pencarian.
     */
    public function index(Request $request)
    {
        $status = $request->query('status');
        $search = trim((string) $request->query('search', ''));

        $query = Order::with(['user', 'orderItems.menu'])->latest();

        if ($status && in_array($status, self::VALID_STATUSES, true)) {
            $query->where('status', $status);
        } else {
            $status = null;
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama_pelanggan', 'like', "%{$search}%")
                    ->orWhere('nomor_meja', 'like', "%{$search}%");

                $numericSearch = ltrim($search, '#');
                if (ctype_digit($numericSearch)) {
                    $q->orWhere('id', (int) $numericSearch);
                }
            });
        }

        $orders = $query->get();

        $counts = Order::selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $ringkasan = [
            'pending' => (int) ($counts['pending'] ?? 0),
            'dimasak' => (int) ($counts['dimasak'] ?? 0),
            'selesai' => (int) ($counts['selesai'] ?? 0),
            'batal'   => (int) ($counts['batal'] ?? 0),
        ];

        return view('kasir.orders.index', compact('orders', 'ringkasan', 'status', 'search'));
    }

    /**
     * Tampilkan form pembuatan pesanan baru dengan pilihan beberapa menu.
     */
    public function create()
    {
        $categories = Category::orderBy('nama_kategori')->get();
        $menus = Menu::with('category')
            ->orderBy('category_id')
            ->orderBy('nama_menu')
            ->get();

        return view('kasir.orders.create', compact('menus', 'categories'));
    }

    /**
     * Simpan pesanan baru, hitung total_harga otomatis, dan kurangi stok menu.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nomor_meja'        => ['required', 'string', 'max:50'],
            'nama_pelanggan'    => ['required', 'string', 'max:255'],
            'metode_pembayaran' => ['required', Rule::in(['tunai', 'qris', 'debit'])],
            'items'             => ['required', 'array'],
        ], [
            'nomor_meja.required'        => 'Nomor meja wajib diisi.',
            'nama_pelanggan.required'    => 'Nama pelanggan wajib diisi.',
            'metode_pembayaran.required' => 'Metode pembayaran wajib dipilih.',
            'items.required'             => 'Minimal pilih satu menu untuk dipesan.',
        ]);

        $selectedItems = $this->normalizeSelectedItems($request->input('items', []));

        if (empty($selectedItems)) {
            throw ValidationException::withMessages([
                'items' => 'Pilih minimal satu menu dengan jumlah porsi lebih dari 0.',
            ]);
        }

        $order = DB::transaction(function () use ($validated, $selectedItems) {
            $menuIds = array_keys($selectedItems);
            $menus = Menu::whereIn('id', $menuIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $errors = [];
            $totalHarga = 0;
            $preparedItems = [];

            foreach ($selectedItems as $menuId => $jumlah) {
                $menu = $menus->get($menuId);

                if (!$menu) {
                    $errors[] = "Menu dengan ID {$menuId} tidak ditemukan.";
                    continue;
                }

                if ($menu->stok < $jumlah) {
                    $errors[] = "Stok {$menu->nama_menu} tidak mencukupi (diminta {$jumlah}, tersisa {$menu->stok}).";
                    continue;
                }

                $subtotal = $menu->harga * $jumlah;
                $totalHarga += $subtotal;

                $preparedItems[] = [
                    'menu'     => $menu,
                    'jumlah'   => $jumlah,
                    'subtotal' => $subtotal,
                ];
            }

            if (!empty($errors)) {
                throw ValidationException::withMessages(['items' => $errors]);
            }

            $order = Order::create([
                'user_id'           => Auth::id(),
                'nomor_meja'        => $validated['nomor_meja'],
                'nama_pelanggan'    => $validated['nama_pelanggan'],
                'total_harga'       => $totalHarga,
                'status'            => 'pending',
                'metode_pembayaran' => $validated['metode_pembayaran'],
            ]);

            foreach ($preparedItems as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'menu_id'  => $item['menu']->id,
                    'jumlah'   => $item['jumlah'],
                    'subtotal' => $item['subtotal'],
                ]);

                $item['menu']->decrement('stok', $item['jumlah']);
            }

            return $order;
        });

        return redirect()->route('kasir.orders.index')
            ->with('success', 'Pesanan #' . str_pad((string) $order->id, 4, '0', STR_PAD_LEFT) . ' berhasil dibuat. Total: Rp ' . number_format($order->total_harga, 0, ',', '.'));
    }

    /**
     * Tampilkan detail pesanan beserta rincian itemnya.
     */
    public function show(Order $order)
    {
        $order->load(['user', 'orderItems.menu.category']);

        return view('kasir.orders.show', compact('order'));
    }

    /**
     * Tampilkan form ubah data atau status pesanan.
     */
    public function edit(Order $order)
    {
        if (in_array($order->status, ['selesai', 'batal'], true)) {
            return redirect()->route('kasir.orders.show', $order)
                ->with('error', 'Pesanan yang sudah selesai atau dibatalkan tidak dapat diubah.');
        }

        $order->load(['user', 'orderItems.menu.category']);
        $allowedStatuses = self::ALLOWED_TRANSITIONS[$order->status] ?? [];

        return view('kasir.orders.edit', compact('order', 'allowedStatuses'));
    }

    /**
     * Perbarui informasi pesanan atau status (pending -> dimasak -> selesai, atau pending -> batal).
     */
    public function update(Request $request, Order $order)
    {
        if (in_array($order->status, ['selesai', 'batal'], true)) {
            return back()->with('error', 'Pesanan yang sudah selesai atau dibatalkan tidak dapat diubah.');
        }

        $allowedStatuses = self::ALLOWED_TRANSITIONS[$order->status] ?? [];

        $validated = $request->validate([
            'nomor_meja'        => ['sometimes', 'required', 'string', 'max:50'],
            'nama_pelanggan'    => ['sometimes', 'required', 'string', 'max:255'],
            'metode_pembayaran' => ['sometimes', 'required', Rule::in(['tunai', 'qris', 'debit'])],
            'status'            => ['required', Rule::in($allowedStatuses)],
        ], [
            'nomor_meja.required'     => 'Nomor meja wajib diisi.',
            'nama_pelanggan.required' => 'Nama pelanggan wajib diisi.',
            'status.in'               => 'Perubahan status tidak valid. Alur status: pending → dimasak → selesai (pembatalan hanya dari pending).',
        ]);

        $wasCancelled = false;

        DB::transaction(function () use ($order, $validated, &$wasCancelled) {
            $lockedOrder = Order::with('orderItems')->lockForUpdate()->findOrFail($order->id);

            $currentAllowed = self::ALLOWED_TRANSITIONS[$lockedOrder->status] ?? [];
            if (!in_array($validated['status'], $currentAllowed, true)) {
                throw ValidationException::withMessages([
                    'status' => 'Status pesanan sudah berubah dan tidak dapat diperbarui ke status tersebut.',
                ]);
            }

            if ($lockedOrder->status === 'pending' && $validated['status'] === 'batal') {
                $this->restoreMenuStock($lockedOrder);
                $wasCancelled = true;
            }

            $lockedOrder->update($validated);
        });

        $orderCode = '#' . str_pad((string) $order->id, 4, '0', STR_PAD_LEFT);
        $message = $wasCancelled
            ? "Pesanan {$orderCode} berhasil dibatalkan dan stok menu telah dikembalikan."
            : "Pesanan {$orderCode} berhasil diperbarui ke status " . strtoupper($validated['status']) . '.';

        if ($request->input('redirect_to') === 'show') {
            return redirect()->route('kasir.orders.show', $order)->with('success', $message);
        }

        return redirect()->route('kasir.orders.index')->with('success', $message);
    }

    /**
     * Batalkan pesanan berstatus pending dan kembalikan stok menu.
     */
    public function destroy(Order $order)
    {
        $cancelled = DB::transaction(function () use ($order) {
            $lockedOrder = Order::with('orderItems')->lockForUpdate()->findOrFail($order->id);

            if ($lockedOrder->status !== 'pending') {
                return false;
            }

            $this->restoreMenuStock($lockedOrder);
            $lockedOrder->update(['status' => 'batal']);

            return true;
        });

        if (!$cancelled) {
            return redirect()->route('kasir.orders.index')
                ->with('error', 'Hanya pesanan dengan status pending yang dapat dibatalkan.');
        }

        $orderCode = '#' . str_pad((string) $order->id, 4, '0', STR_PAD_LEFT);

        return redirect()->route('kasir.orders.index')
            ->with('success', "Pesanan {$orderCode} berhasil dibatalkan dan stok menu telah dikembalikan.");
    }

    /**
     * Normalisasi input items baik format [menu_id => jumlah] maupun [['menu_id' => ..., 'jumlah' => ...]].
     *
     * @return array<int, int>
     */
    private function normalizeSelectedItems(array $rawItems): array
    {
        $normalized = [];

        foreach ($rawItems as $key => $value) {
            if (is_array($value)) {
                $menuId = isset($value['menu_id']) ? (int) $value['menu_id'] : (int) $key;
                $jumlah = isset($value['jumlah']) ? (int) $value['jumlah'] : 0;
            } else {
                $menuId = (int) $key;
                $jumlah = (int) $value;
            }

            if ($jumlah < 0) {
                throw ValidationException::withMessages([
                    'items' => 'Jumlah pesanan menu tidak boleh bernilai negatif.',
                ]);
            }

            if ($menuId > 0 && $jumlah > 0) {
                $normalized[$menuId] = ($normalized[$menuId] ?? 0) + $jumlah;
            }
        }

        return $normalized;
    }

    /**
     * Kembalikan stok menu dari seluruh item pesanan yang dibatalkan.
     */
    private function restoreMenuStock(Order $order): void
    {
        foreach ($order->orderItems as $item) {
            $menu = Menu::lockForUpdate()->find($item->menu_id);
            if ($menu) {
                $menu->increment('stok', $item->jumlah);
            }
        }
    }
}
