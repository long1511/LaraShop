<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Back-office statistics. Every figure is one aggregate SQL query
 * (GROUP BY / SUM in the database), never a loop over loaded models.
 */
class DashboardService
{
    /**
     * @return array<string, mixed>
     */
    public function stats(int $days = 30): array
    {
        $to = CarbonImmutable::now()->endOfDay();
        $from = $to->subDays($days - 1)->startOfDay();

        $orders = Order::query()->whereBetween('created_at', [$from, $to]);

        $revenue = (int) (clone $orders)->notCancelled()->sum('total');
        $orderCount = (clone $orders)->count();
        $paidOrders = (clone $orders)->notCancelled()->count();

        $byStatus = (clone $orders)
            ->select('status', DB::raw('COUNT(*) as aggregate'))
            ->groupBy('status')
            ->toBase()
            ->pluck('aggregate', 'status');

        $revenueByDay = (clone $orders)->notCancelled()
            ->selectRaw('DATE(created_at) as day, SUM(total) as revenue, COUNT(*) as orders')
            ->groupBy('day')
            ->orderBy('day')
            ->get()
            ->map(fn ($row) => [
                'date' => (string) $row->day,
                'revenue' => (int) $row->revenue,
                'orders' => (int) $row->orders,
            ]);

        $topProducts = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereBetween('orders.created_at', [$from, $to])
            ->where('orders.status', '!=', OrderStatus::Cancelled->value)
            ->select('order_items.product_id', 'order_items.product_name')
            ->selectRaw('SUM(order_items.quantity) as quantity, SUM(order_items.line_total) as revenue')
            ->groupBy('order_items.product_id', 'order_items.product_name')
            ->orderByDesc('quantity')
            ->limit(5)
            ->get()
            ->map(fn ($row) => [
                'product_id' => $row->product_id,
                'name' => $row->product_name,
                'quantity' => (int) $row->quantity,
                'revenue' => (int) $row->revenue,
            ]);

        $lowStock = Product::query()->active()
            ->where('stock', '<=', Product::LOW_STOCK_THRESHOLD)
            ->orderBy('stock')
            ->limit(10)
            ->get(['id', 'name', 'sku', 'stock']);

        return [
            'period' => ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'days' => $days],
            'revenue' => $revenue,
            'orders' => $orderCount,
            'average_order_value' => $paidOrders > 0 ? intdiv($revenue, $paidOrders) : 0,
            'new_customers' => User::query()->where('role', UserRole::Customer->value)->whereBetween('created_at', [$from, $to])->count(),
            'orders_by_status' => collect(OrderStatus::cases())
                ->mapWithKeys(fn (OrderStatus $s) => [$s->value => (int) ($byStatus[$s->value] ?? 0)]),
            'revenue_by_day' => $revenueByDay,
            'top_products' => $topProducts,
            'low_stock' => $lowStock,
        ];
    }
}
