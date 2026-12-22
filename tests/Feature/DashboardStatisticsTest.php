<?php

use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

beforeEach(function () {
    Permission::firstOrCreate(['name' => 'view_dashboard_statistics', 'guard_name' => 'web']);
});

it('rejects unauthenticated requests to dashboard statistics', function () {
    $this->getJson('/api/v1/dashboard/statistics')
        ->assertUnauthorized();
});

it('rejects users without view_dashboard_statistics permission', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $this->getJson('/api/v1/dashboard/statistics')
        ->assertForbidden();
});

it('returns zeroed statistics when there is no data', function () {
    Carbon::setTestNow('2026-12-19 14:00:00');

    $user = User::factory()->create();
    $user->givePermissionTo('view_dashboard_statistics');
    Sanctum::actingAs($user);

    $response = $this->getJson('/api/v1/dashboard/statistics');

    $response->assertOk()
        ->assertJson([
            'status' => true,
            'message' => 'dashboard statistics',
            'data' => [
                'today_revenue' => 0,
                'today_transaction' => 0,
                'monthly_revenue' => 0,
                'product_sold' => 0,
                'best_selling_product' => [],
                'low_stock_alert' => [],
            ],
        ]);

    expect($response->json('data.revenue_chart'))->toHaveCount(31);
    expect($response->json('data.revenue_chart.0'))->toBe([
        'date' => '2026-12-01',
        'revenue' => 0,
    ]);

    Carbon::setTestNow();
});

it('returns accurate dashboard statistics across all 7 metrics', function () {
    Carbon::setTestNow('2026-12-19 14:00:00');

    $user = User::factory()->create();
    $user->givePermissionTo('view_dashboard_statistics');
    Sanctum::actingAs($user);

    $category = ProductCategory::create([
        'name' => 'Cupcakes',
        'description' => 'Freshly baked cupcakes',
    ]);

    $cupcakeA = Product::create([
        'product_category_id' => $category->id,
        'name' => 'Red Velvet',
        'price' => 25000,
        'stock' => 5, // low stock
    ]);

    $cupcakeB = Product::create([
        'product_category_id' => $category->id,
        'name' => 'Choco Truffle',
        'price' => 30000,
        'stock' => 20, // sufficient stock
    ]);

    $cupcakeC = Product::create([
        'product_category_id' => $category->id,
        'name' => 'Matcha Cream',
        'price' => 28000,
        'stock' => 2, // lowest stock
    ]);

    $customer = Customer::create([
        'name' => 'Alice',
        'phone' => '081234567890',
    ]);

    // Today transaction 1
    $trxToday1 = Transaction::create([
        'code' => 'TRX-TODAY-1',
        'customer_id' => $customer->id,
        'subtotal' => 80000,
        'tax' => 8000,
        'total' => 88000,
    ]);
    TransactionItem::create([
        'transaction_id' => $trxToday1->id,
        'product_id' => $cupcakeA->id,
        'price' => 25000,
        'quantity' => 2,
        'subtotal' => 50000,
    ]);
    TransactionItem::create([
        'transaction_id' => $trxToday1->id,
        'product_id' => $cupcakeB->id,
        'price' => 30000,
        'quantity' => 1,
        'subtotal' => 30000,
    ]);

    // Today transaction 2
    $trxToday2 = Transaction::create([
        'code' => 'TRX-TODAY-2',
        'customer_id' => null,
        'subtotal' => 56000,
        'tax' => 0,
        'total' => 56000,
    ]);
    TransactionItem::create([
        'transaction_id' => $trxToday2->id,
        'product_id' => $cupcakeC->id,
        'price' => 28000,
        'quantity' => 2,
        'subtotal' => 56000,
    ]);

    // Earlier this month transaction (Dec 10)
    $trxMonth = new Transaction([
        'code' => 'TRX-MONTH-1',
        'customer_id' => $customer->id,
        'subtotal' => 150000,
        'tax' => 0,
        'total' => 150000,
    ]);
    $trxMonth->created_at = Carbon::parse('2026-12-10 10:00:00');
    $trxMonth->updated_at = Carbon::parse('2026-12-10 10:00:00');
    $trxMonth->save();

    TransactionItem::create([
        'transaction_id' => $trxMonth->id,
        'product_id' => $cupcakeB->id,
        'price' => 30000,
        'quantity' => 5,
        'subtotal' => 150000,
    ]);

    // Previous month transaction (Nov 25) - should not count toward today/monthly revenue or Dec chart
    $trxLastMonth = new Transaction([
        'code' => 'TRX-LAST-MONTH',
        'customer_id' => null,
        'subtotal' => 50000,
        'tax' => 0,
        'total' => 50000,
    ]);
    $trxLastMonth->created_at = Carbon::parse('2026-11-25 10:00:00');
    $trxLastMonth->updated_at = Carbon::parse('2026-11-25 10:00:00');
    $trxLastMonth->save();

    TransactionItem::create([
        'transaction_id' => $trxLastMonth->id,
        'product_id' => $cupcakeA->id,
        'price' => 25000,
        'quantity' => 2,
        'subtotal' => 50000,
    ]);

    $response = $this->getJson('/api/v1/dashboard/statistics');

    $response->assertOk()
        ->assertJsonPath('status', true)
        ->assertJsonPath('message', 'dashboard statistics')
        ->assertJsonPath('data.today_revenue', 144000)
        ->assertJsonPath('data.today_transaction', 2)
        ->assertJsonPath('data.monthly_revenue', 294000)
        ->assertJsonPath('data.product_sold', 12);

    // Check revenue chart values for Dec 10 and Dec 19
    $chart = collect($response->json('data.revenue_chart'))->keyBy('date');
    expect((float) $chart['2026-12-10']['revenue'])->toBe(150000.0);
    expect((float) $chart['2026-12-19']['revenue'])->toBe(144000.0);
    expect((float) $chart['2026-12-01']['revenue'])->toBe(0.0);

    // Best selling products ordered by total_sold desc: Choco Truffle (6), Red Velvet (4), Matcha Cream (2)
    $bestSelling = $response->json('data.best_selling_product');
    expect($bestSelling)->toHaveCount(3);
    expect($bestSelling[0]['id'])->toBe($cupcakeB->id);
    expect($bestSelling[0]['total_sold'])->toBe(6);
    expect((float) $bestSelling[0]['total_revenue'])->toBe(180000.0);
    expect($bestSelling[1]['id'])->toBe($cupcakeA->id);
    expect($bestSelling[1]['total_sold'])->toBe(4);
    expect($bestSelling[2]['id'])->toBe($cupcakeC->id);
    expect($bestSelling[2]['total_sold'])->toBe(2);

    // Low stock alert ordered by stock asc: Matcha Cream (2), Red Velvet (5)
    $lowStock = $response->json('data.low_stock_alert');
    expect($lowStock)->toHaveCount(2);
    expect($lowStock[0]['id'])->toBe($cupcakeC->id);
    expect($lowStock[0]['stock'])->toBe(2);
    expect($lowStock[1]['id'])->toBe($cupcakeA->id);
    expect($lowStock[1]['stock'])->toBe(5);

    Carbon::setTestNow();
});

it('supports optional chart_days, best_selling_limit, and low_stock_threshold filters', function () {
    Carbon::setTestNow('2026-12-19 14:00:00');

    $user = User::factory()->create();
    $user->givePermissionTo('view_dashboard_statistics');
    Sanctum::actingAs($user);

    $category = ProductCategory::create(['name' => 'Drinks']);
    $p1 = Product::create(['product_category_id' => $category->id, 'name' => 'Latte', 'price' => 20000, 'stock' => 3]);
    $p2 = Product::create(['product_category_id' => $category->id, 'name' => 'Mocha', 'price' => 22000, 'stock' => 4]);

    $trx = Transaction::create(['code' => 'TRX-1', 'subtotal' => 62000, 'tax' => 0, 'total' => 62000]);
    TransactionItem::create(['transaction_id' => $trx->id, 'product_id' => $p1->id, 'price' => 20000, 'quantity' => 2, 'subtotal' => 40000]);
    TransactionItem::create(['transaction_id' => $trx->id, 'product_id' => $p2->id, 'price' => 22000, 'quantity' => 1, 'subtotal' => 22000]);

    $response = $this->getJson('/api/v1/dashboard/statistics?chart_days=7&best_selling_limit=1&low_stock_threshold=3');

    $response->assertOk();
    expect($response->json('data.revenue_chart'))->toHaveCount(7);
    expect($response->json('data.best_selling_product'))->toHaveCount(1);
    expect($response->json('data.low_stock_alert'))->toHaveCount(1);
    expect($response->json('data.low_stock_alert.0.id'))->toBe($p1->id);

    Carbon::setTestNow();
});
