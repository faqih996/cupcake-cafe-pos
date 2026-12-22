<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetDashboardStatisticsRequest;
use App\Http\Resources\ProductCategoryResource;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Carbon\CarbonPeriod;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Middleware\PermissionMiddleware;

class DashboardController extends Controller implements HasMiddleware
{
    public static function middleware()
    {
        return [
            new Middleware(PermissionMiddleware::using('view_dashboard_statistics'), only: ['statistics']),
        ];
    }

    /**
     * Display dashboard statistics.
     */
    public function statistics(GetDashboardStatisticsRequest $request)
    {
        $now = now();
        $todayStart = $now->copy()->startOfDay();
        $todayEnd = $now->copy()->endOfDay();
        $monthStart = $now->copy()->startOfMonth();
        $monthEnd = $now->copy()->endOfMonth();

        $lowStockThreshold = (int) $request->input('low_stock_threshold', 10);
        $bestSellingLimit = (int) $request->input('best_selling_limit', 5);

        // 1. Today revenue & 2. Today transaction count
        $todaySummary = Transaction::query()
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->selectRaw('COALESCE(SUM(total), 0) as revenue, COUNT(*) as transaction_count')
            ->first();

        $todayRevenue = (float) ($todaySummary->revenue ?? 0);
        $todayTransaction = (int) ($todaySummary->transaction_count ?? 0);

        // 3. Monthly revenue
        $monthlyRevenue = (float) Transaction::query()
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->sum('total');

        // 4. Revenue chart (daily revenue for current month or last N days if chart_days is provided)
        $chartStart = $request->filled('chart_days')
            ? $now->copy()->subDays(((int) $request->chart_days) - 1)->startOfDay()
            : $monthStart;
        $chartEnd = $request->filled('chart_days')
            ? $todayEnd
            : $monthEnd;

        $dailyRevenues = Transaction::query()
            ->whereBetween('created_at', [$chartStart, $chartEnd])
            ->selectRaw('DATE(created_at) as date, COALESCE(SUM(total), 0) as revenue')
            ->groupByRaw('DATE(created_at)')
            ->pluck('revenue', 'date');

        $revenueChart = [];
        foreach (CarbonPeriod::create($chartStart->copy()->startOfDay(), $chartEnd->copy()->startOfDay()) as $date) {
            $dateString = $date->toDateString();
            $revenueChart[] = [
                'date' => $dateString,
                'revenue' => (float) ($dailyRevenues[$dateString] ?? 0),
            ];
        }

        // 5. Product sold (total quantity sold)
        $productSold = (int) TransactionItem::query()->sum('quantity');

        // 6. Best selling products
        $bestSellingProducts = TransactionItem::query()
            ->select(
                'product_id',
                DB::raw('SUM(quantity) as total_sold'),
                DB::raw('SUM(subtotal) as total_revenue')
            )
            ->with('product.category')
            ->groupBy('product_id')
            ->orderByDesc('total_sold')
            ->limit($bestSellingLimit)
            ->get()
            ->filter(fn ($item) => $item->product !== null)
            ->values()
            ->map(function ($item) {
                $product = $item->product;

                return [
                    'id' => $product->id,
                    'product_category_id' => $product->product_category_id,
                    'category' => $product->category ? new ProductCategoryResource($product->category) : null,
                    'name' => $product->name,
                    'image' => $product->image ? asset(Storage::url($product->image)) : null,
                    'price' => $product->price,
                    'stock' => $product->stock,
                    'total_sold' => (int) $item->total_sold,
                    'total_revenue' => (float) $item->total_revenue,
                ];
            })
            ->all();

        // 7. Low stock alert
        $lowStockProducts = Product::query()
            ->with('category')
            ->where('stock', '<=', $lowStockThreshold)
            ->orderBy('stock')
            ->get();

        return ApiResponse::success([
            'today_revenue' => $todayRevenue,
            'today_transaction' => $todayTransaction,
            'monthly_revenue' => $monthlyRevenue,
            'revenue_chart' => $revenueChart,
            'product_sold' => $productSold,
            'best_selling_product' => $bestSellingProducts,
            'low_stock_alert' => ProductResource::collection($lowStockProducts),
        ], 'dashboard statistics');
    }
}
