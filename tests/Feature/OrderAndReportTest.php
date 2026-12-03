<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Menu;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderAndReportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $kasir;
    private Menu $nasiGoreng;
    private Menu $esTeh;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name'     => 'Admin Test',
            'email'    => 'admin@test.com',
            'password' => bcrypt('password'),
            'role'     => 'admin',
        ]);

        $this->kasir = User::create([
            'name'     => 'Kasir Test',
            'email'    => 'kasir@test.com',
            'password' => bcrypt('password'),
            'role'     => 'kasir',
        ]);

        $makanan = Category::create(['nama_kategori' => 'Makanan Berat']);
        $minuman = Category::create(['nama_kategori' => 'Minuman']);

        $this->nasiGoreng = Menu::create([
            'category_id' => $makanan->id,
            'nama_menu'   => 'Nasi Goreng Spesial',
            'harga'       => 25000,
            'stok'        => 10,
        ]);

        $this->esTeh = Menu::create([
            'category_id' => $minuman->id,
            'nama_menu'   => 'Es Teh Manis',
            'harga'       => 6000,
            'stok'        => 20,
        ]);
    }

    public function test_role_access_control_for_orders_and_reports(): void
    {
        $this->get(route('kasir.orders.index'))->assertRedirect(route('login'));
        $this->get(route('admin.reports.index'))->assertRedirect(route('login'));

        $this->actingAs($this->admin)->get(route('kasir.orders.index'))->assertForbidden();
        $this->actingAs($this->kasir)->get(route('admin.reports.index'))->assertForbidden();

        $this->actingAs($this->kasir)->get(route('kasir.orders.index'))->assertOk();
        $this->actingAs($this->kasir)->get(route('kasir.orders.create'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.reports.index'))->assertOk();
    }

    public function test_kasir_can_create_multi_menu_order_with_auto_total_and_stock_deduction(): void
    {
        $response = $this->actingAs($this->kasir)->post(route('kasir.orders.store'), [
            'nomor_meja'        => 'Meja 05',
            'nama_pelanggan'    => 'Budi Santoso',
            'metode_pembayaran' => 'qris',
            'items'             => [
                $this->nasiGoreng->id => 2,
                $this->esTeh->id      => 3,
            ],
        ]);

        $response->assertRedirect(route('kasir.orders.index'));
        $response->assertSessionHas('success');

        $order = Order::with('orderItems')->first();
        $this->assertNotNull($order);
        $this->assertEquals($this->kasir->id, $order->user_id);
        $this->assertEquals('Meja 05', $order->nomor_meja);
        $this->assertEquals('Budi Santoso', $order->nama_pelanggan);
        $this->assertEquals('qris', $order->metode_pembayaran);
        $this->assertEquals('pending', $order->status);
        $this->assertEquals(68000, $order->total_harga);
        $this->assertCount(2, $order->orderItems);

        // Pastikan stok berkurang
        $this->assertEquals(8, $this->nasiGoreng->fresh()->stok);
        $this->assertEquals(17, $this->esTeh->fresh()->stok);
    }

    public function test_creating_order_fails_atomically_when_stock_is_insufficient(): void
    {
        $response = $this->actingAs($this->kasir)->post(route('kasir.orders.store'), [
            'nomor_meja'        => 'Meja 02',
            'nama_pelanggan'    => 'Ani',
            'metode_pembayaran' => 'tunai',
            'items'             => [
                $this->nasiGoreng->id => 99,
                $this->esTeh->id      => 2,
            ],
        ]);

        $response->assertSessionHasErrors('items');
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertEquals(10, $this->nasiGoreng->fresh()->stok);
        $this->assertEquals(20, $this->esTeh->fresh()->stok);
    }

    public function test_kasir_can_progress_order_status_pending_to_dimasak_to_selesai(): void
    {
        $this->actingAs($this->kasir)->post(route('kasir.orders.store'), [
            'nomor_meja'        => 'Meja 01',
            'nama_pelanggan'    => 'Siti',
            'metode_pembayaran' => 'tunai',
            'items'             => [
                $this->nasiGoreng->id => 1,
            ],
        ]);

        $order = Order::firstOrFail();

        // Tidak boleh lompat pending -> selesai
        $this->actingAs($this->kasir)
            ->put(route('kasir.orders.update', $order), ['status' => 'selesai'])
            ->assertSessionHasErrors('status');
        $this->assertEquals('pending', $order->fresh()->status);

        // pending -> dimasak
        $this->actingAs($this->kasir)
            ->put(route('kasir.orders.update', $order), ['status' => 'dimasak'])
            ->assertRedirect(route('kasir.orders.index'));
        $this->assertEquals('dimasak', $order->fresh()->status);

        // dimasak tidak bisa dibatalkan
        $this->actingAs($this->kasir)
            ->delete(route('kasir.orders.destroy', $order))
            ->assertSessionHas('error');
        $this->assertEquals('dimasak', $order->fresh()->status);
        $this->assertEquals(9, $this->nasiGoreng->fresh()->stok);

        // dimasak -> selesai
        $this->actingAs($this->kasir)
            ->put(route('kasir.orders.update', $order), ['status' => 'selesai'])
            ->assertRedirect(route('kasir.orders.index'));
        $this->assertEquals('selesai', $order->fresh()->status);

        // selesai tidak bisa diubah lagi
        $this->actingAs($this->kasir)
            ->get(route('kasir.orders.edit', $order))
            ->assertRedirect(route('kasir.orders.show', $order));
    }

    public function test_cancelling_pending_order_restores_stock_and_prevents_double_restore(): void
    {
        $this->actingAs($this->kasir)->post(route('kasir.orders.store'), [
            'nomor_meja'        => 'Meja 03',
            'nama_pelanggan'    => 'Rina',
            'metode_pembayaran' => 'debit',
            'items'             => [
                $this->nasiGoreng->id => 4,
                $this->esTeh->id      => 5,
            ],
        ]);

        $order = Order::firstOrFail();
        $this->assertEquals(6, $this->nasiGoreng->fresh()->stok);
        $this->assertEquals(15, $this->esTeh->fresh()->stok);

        // Batalkan lewat destroy
        $this->actingAs($this->kasir)
            ->delete(route('kasir.orders.destroy', $order))
            ->assertRedirect(route('kasir.orders.index'))
            ->assertSessionHas('success');

        $this->assertEquals('batal', $order->fresh()->status);
        $this->assertEquals(10, $this->nasiGoreng->fresh()->stok);
        $this->assertEquals(20, $this->esTeh->fresh()->stok);

        // Batalkan ulang tidak mengembalikan stok lagi
        $this->actingAs($this->kasir)
            ->delete(route('kasir.orders.destroy', $order))
            ->assertSessionHas('error');

        $this->assertEquals(10, $this->nasiGoreng->fresh()->stok);
        $this->assertEquals(20, $this->esTeh->fresh()->stok);
    }

    public function test_admin_report_calculates_revenue_from_completed_orders_and_supports_filters(): void
    {
        // Order 1: selesai (tunai, 2x Nasi Goreng = 50.000)
        $this->actingAs($this->kasir)->post(route('kasir.orders.store'), [
            'nomor_meja'        => 'Meja 01',
            'nama_pelanggan'    => 'Pelanggan Selesai',
            'metode_pembayaran' => 'tunai',
            'items'             => [$this->nasiGoreng->id => 2],
        ]);
        $order1 = Order::latest('id')->firstOrFail();
        $this->actingAs($this->kasir)->put(route('kasir.orders.update', $order1), ['status' => 'dimasak']);
        $this->actingAs($this->kasir)->put(route('kasir.orders.update', $order1), ['status' => 'selesai']);

        // Order 2: batal (qris, 1x Es Teh = 6.000) -> tidak masuk pendapatan
        $this->actingAs($this->kasir)->post(route('kasir.orders.store'), [
            'nomor_meja'        => 'Meja 02',
            'nama_pelanggan'    => 'Pelanggan Batal',
            'metode_pembayaran' => 'qris',
            'items'             => [$this->esTeh->id => 1],
        ]);
        $order2 = Order::latest('id')->firstOrFail();
        $this->actingAs($this->kasir)->delete(route('kasir.orders.destroy', $order2));

        // Order 3: pending (qris, 2x Es Teh = 12.000) -> belum masuk pendapatan
        $this->actingAs($this->kasir)->post(route('kasir.orders.store'), [
            'nomor_meja'        => 'Meja 03',
            'nama_pelanggan'    => 'Pelanggan Pending',
            'metode_pembayaran' => 'qris',
            'items'             => [$this->esTeh->id => 2],
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.reports.index'));
        $response->assertOk();
        $response->assertViewHas('totalPendapatan', 50000);
        $response->assertViewHas('jumlahTransaksi', 3);
        $response->assertViewHas('jumlahSelesai', 1);
        $response->assertViewHas('jumlahProses', 1);
        $response->assertViewHas('jumlahBatal', 1);
        $response->assertViewHas('totalItemTerjual', 2);
        $response->assertSee('Pelanggan Selesai');
        $response->assertSee('Pelanggan Batal');
        $response->assertSee('Pelanggan Pending');

        // Filter status=selesai
        $filtered = $this->actingAs($this->admin)->get(route('admin.reports.index', ['status' => 'selesai']));
        $filtered->assertOk();
        $filtered->assertSee('Pelanggan Selesai');
        $filtered->assertDontSee('Pelanggan Batal');

        // Filter metode pembayaran qris (tidak ada transaksi selesai dengan qris)
        $qrisReport = $this->actingAs($this->admin)->get(route('admin.reports.index', ['metode_pembayaran' => 'qris']));
        $qrisReport->assertOk();
        $qrisReport->assertViewHas('totalPendapatan', 0);
        $qrisReport->assertViewHas('jumlahTransaksi', 2);
    }

    public function test_kasir_can_view_show_edit_update_metadata_and_cancel_via_edit(): void
    {
        // Pesanan dengan 0 item harus ditolak
        $this->actingAs($this->kasir)->post(route('kasir.orders.store'), [
            'nomor_meja'        => 'Meja 09',
            'nama_pelanggan'    => 'Kosong',
            'metode_pembayaran' => 'tunai',
            'items'             => [
                $this->nasiGoreng->id => 0,
            ],
        ])->assertSessionHasErrors('items');

        // Buat pesanan valid
        $this->actingAs($this->kasir)->post(route('kasir.orders.store'), [
            'nomor_meja'        => 'Meja 07',
            'nama_pelanggan'    => 'Dedi',
            'metode_pembayaran' => 'tunai',
            'items'             => [
                $this->nasiGoreng->id => 3,
            ],
        ])->assertRedirect(route('kasir.orders.index'));

        $order = Order::firstOrFail();
        $this->assertEquals(7, $this->nasiGoreng->fresh()->stok);

        // Halaman detail & edit dapat dibuka
        $this->actingAs($this->kasir)->get(route('kasir.orders.show', $order))
            ->assertOk()
            ->assertSee('Dedi')
            ->assertSee('Nasi Goreng Spesial');

        $this->actingAs($this->kasir)->get(route('kasir.orders.edit', $order))
            ->assertOk()
            ->assertSee('Meja 07');

        // Filter pencarian di halaman index
        $this->actingAs($this->kasir)->get(route('kasir.orders.index', ['search' => 'Dedi', 'status' => 'pending']))
            ->assertOk()
            ->assertSee('Dedi');

        // Update metadata sambil tetap pending
        $this->actingAs($this->kasir)->put(route('kasir.orders.update', $order), [
            'nomor_meja'        => 'Meja 10',
            'nama_pelanggan'    => 'Dedi Kurniawan',
            'metode_pembayaran' => 'qris',
            'status'            => 'pending',
        ])->assertRedirect(route('kasir.orders.index'));

        $order->refresh();
        $this->assertEquals('Meja 10', $order->nomor_meja);
        $this->assertEquals('Dedi Kurniawan', $order->nama_pelanggan);
        $this->assertEquals('qris', $order->metode_pembayaran);
        $this->assertEquals(7, $this->nasiGoreng->fresh()->stok);

        // Batalkan lewat update (status = batal) harus mengembalikan stok
        $this->actingAs($this->kasir)->put(route('kasir.orders.update', $order), [
            'nomor_meja'        => 'Meja 10',
            'nama_pelanggan'    => 'Dedi Kurniawan',
            'metode_pembayaran' => 'qris',
            'status'            => 'batal',
        ])->assertRedirect(route('kasir.orders.index'));

        $this->assertEquals('batal', $order->fresh()->status);
        $this->assertEquals(10, $this->nasiGoreng->fresh()->stok);
    }
}
