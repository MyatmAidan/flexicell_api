<?php

declare(strict_types=1);

namespace App\Services\Dashboard;

use App\Models\Brands;
use App\Models\Category;
use App\Models\Device;
use App\Models\Installment;
use App\Models\InstallmentPayment;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Services\Telegram\TelegramServiceInterface;
use Carbon\Carbon;

class DashboardService implements DashboardServiceInterface
{
    public function __construct(
        private TelegramServiceInterface $telegramService
    ) {}

    public function getStats(): array
    {
        $now = Carbon::now();
        $startOfMonth = $now->copy()->startOfMonth();
        $startOfLastMonth = $now->copy()->subMonth()->startOfMonth();
        $endOfLastMonth = $now->copy()->subMonth()->endOfMonth();

        $totalRevenue = (float) Order::sum('grand_total');
        $revenueThisMonth = (float) Order::where('created_at', '>=', $startOfMonth)->sum('grand_total');
        $revenueLastMonth = (float) Order::whereBetween('created_at', [$startOfLastMonth, $endOfLastMonth])->sum('grand_total');
        $revenueGrowth = $this->growthPercent($revenueThisMonth, $revenueLastMonth);

        $totalDevices = Device::where('status', 'available')->whereNull('order_id')->count();
        $newDevices = Device::where('status', 'available')->whereNull('order_id')
            ->whereHas('productVariant.product', fn ($q) => $q->where('product_type', 'new'))
            ->count();
        $secondHandDevices = Device::where('status', 'available')->whereNull('order_id')
            ->whereHas('productVariant.product', fn ($q) => $q->where('product_type', 'second hand'))
            ->count();

        $totalOrders = Order::count();
        $ordersThisMonth = Order::where('created_at', '>=', $startOfMonth)->count();
        $ordersLastMonth = Order::whereBetween('created_at', [$startOfLastMonth, $endOfLastMonth])->count();
        $orderGrowth = $this->growthPercent($ordersThisMonth, $ordersLastMonth);

        $totalCustomers = User::whereHas('assignedRole', fn ($q) => $q->where('code', 'user'))->count();
        $newCustomersThisMonth = User::whereHas('assignedRole', fn ($q) => $q->where('code', 'user'))
            ->where('created_at', '>=', $startOfMonth)
            ->count();

        $totalProducts = Product::count();
        $activeProducts = Product::whereHas('devices', function ($q) {
            $q->where('status', 'available')->whereNull('order_id');
        })->count();
        $lowStockProducts = Product::withCount([
            'devices as available_device_count' => function ($q) {
                $q->where('status', 'available')->whereNull('order_id');
            },
        ])->havingBetween('available_device_count', [1, 5])->count();
        $outOfStockProducts = Product::whereDoesntHave('devices', function ($q) {
            $q->where('status', 'available')->whereNull('order_id');
        })->count();

        $completedPayments = (float) (Payment::whereIn('status', ['paid', 'completed'])->sum('amount') ?? 0);
        $pendingPayments = (float) (Payment::where('status', 'pending')->sum('amount') ?? 0);
        $totalPaymentAmount = (float) (Payment::sum('amount') ?? 0);

        $upcomingPaymentsCount = InstallmentPayment::where('status', 'pending')
            ->where('paid_date', '>=', Carbon::now())
            ->where('paid_date', '<', Carbon::now()->addDays(7))
            ->count();
        $overduePaymentsCount = InstallmentPayment::where('status', 'pending')
            ->where('paid_date', '<', Carbon::now())
            ->count();
        $totalInstallmentAmount = (float) (Installment::sum('remaining_amount') ?? 0);

        $recentOrders = Order::with('customer')
            ->orderByDesc('created_at')
            ->take(5)
            ->get()
            ->map(fn (Order $order) => [
                'id' => $order->id,
                'customer_name' => $order->customer?->name,
                'grand_total' => (float) $order->grand_total,
                'order_status' => $order->order_status,
                'order_date' => $order->order_date?->toIso8601String(),
                'created_at' => $order->created_at?->toIso8601String(),
            ]);

        $topProducts = Product::with(['phoneModel.brand', 'phoneModel.category'])
            ->withCount([
                'devices as available_device_count' => function ($q) {
                    $q->where('status', 'available')->whereNull('order_id');
                },
            ])
            ->orderByDesc('available_device_count')
            ->take(5)
            ->get()
            ->map(fn (Product $product) => [
                'id' => $product->id,
                'model_name' => $product->phoneModel?->model_name,
                'brand_name' => $product->phoneModel?->brand?->brand_name,
                'category_name' => $product->phoneModel?->category?->name,
                'available_device_count' => (int) $product->available_device_count,
            ]);

        $chartLabels = [];
        $revenueData = [];
        $orderData = [];

        for ($i = 5; $i >= 0; $i--) {
            $monthStart = $now->copy()->subMonths($i)->startOfMonth();
            $monthEnd = $now->copy()->subMonths($i)->endOfMonth();

            $chartLabels[] = $monthStart->format('M Y');
            $revenueData[] = (float) Order::whereBetween('created_at', [$monthStart, $monthEnd])->sum('grand_total');
            $orderData[] = Order::whereBetween('created_at', [$monthStart, $monthEnd])->count();
        }

        $orderStatusBreakdown = Order::query()
            ->selectRaw('order_status, COUNT(*) as total')
            ->groupBy('order_status')
            ->orderByDesc('total')
            ->get();

        return [
            'telegram_configured' => $this->telegramService->isConfigured(),
            'revenue' => [
                'total' => $totalRevenue,
                'this_month' => $revenueThisMonth,
                'last_month' => $revenueLastMonth,
                'growth_percent' => round($revenueGrowth, 2),
            ],
            'orders' => [
                'total' => $totalOrders,
                'this_month' => $ordersThisMonth,
                'last_month' => $ordersLastMonth,
                'growth_percent' => round($orderGrowth, 2),
            ],
            'customers' => [
                'total' => $totalCustomers,
                'new_this_month' => $newCustomersThisMonth,
            ],
            'products' => [
                'total' => $totalProducts,
                'active' => $activeProducts,
                'low_stock' => $lowStockProducts,
                'out_of_stock' => $outOfStockProducts,
            ],
            'devices' => [
                'total_available' => $totalDevices,
                'new' => $newDevices,
                'second_hand' => $secondHandDevices,
            ],
            'system' => [
                'categories' => Category::count(),
                'brands' => Brands::count(),
                'payment_methods' => 2,
            ],
            'payments' => [
                'completed_amount' => $completedPayments,
                'pending_amount' => $pendingPayments,
                'total_amount' => $totalPaymentAmount,
            ],
            'installments' => [
                'upcoming_payments_count' => $upcomingPaymentsCount,
                'overdue_payments_count' => $overduePaymentsCount,
                'total_remaining_amount' => $totalInstallmentAmount,
            ],
            'recent_orders' => $recentOrders,
            'top_products' => $topProducts,
            'charts' => [
                'revenue_orders' => [
                    'labels' => $chartLabels,
                    'revenue' => $revenueData,
                    'orders' => $orderData,
                ],
                'stock_status' => [
                    'labels' => ['Active Stock', 'Low Stock', 'Out of Stock'],
                    'data' => [$activeProducts, $lowStockProducts, $outOfStockProducts],
                ],
                'devices_inventory' => [
                    'labels' => ['New', 'Second Hand'],
                    'data' => [$newDevices, $secondHandDevices],
                ],
                'payments' => [
                    'labels' => ['Completed', 'Pending'],
                    'data' => [$completedPayments, $pendingPayments],
                ],
                'order_status' => [
                    'labels' => $orderStatusBreakdown->pluck('order_status')->map(fn (string $status) => ucfirst($status))->values()->all(),
                    'data' => $orderStatusBreakdown->pluck('total')->map(fn ($count) => (int) $count)->values()->all(),
                ],
            ],
        ];
    }

    private function growthPercent(float|int $current, float|int $previous): float
    {
        if ($previous > 0) {
            return (($current - $previous) / $previous) * 100;
        }

        return $current > 0 ? 100.0 : 0.0;
    }
}
