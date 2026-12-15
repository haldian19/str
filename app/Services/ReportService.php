<?php

namespace App\Services;

use App\Models\CashEntry;
use App\Models\Ingredient;
use App\Models\Order;
use App\Models\OrderItem;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public function summary(string $period = 'daily'): array
    {
        [$start, $end] = $this->range($period);

        $base = Order::query()->paid()->whereBetween('created_at', [$start, $end]);

        $ordersCount = (clone $base)->count();
        $revenue = (int) (clone $base)->sum('total');
        $subtotal = (int) (clone $base)->sum('subtotal');
        $tax = (int) (clone $base)->sum('tax');

        $cogs = (int) DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.status', Order::PAID_STATUSES)
            ->whereBetween('orders.created_at', [$start, $end])
            ->sum(DB::raw('order_items.unit_cost * order_items.qty'));

        $expenses = (int) CashEntry::query()
            ->expense()
            ->whereBetween('occurred_on', [$start->toDateString(), $end->toDateString()])
            ->sum('amount');

        $capital = (int) CashEntry::query()->capital()->sum('amount');
        $allRevenue = (int) Order::query()->paid()->sum('total');
        $allExpenses = (int) CashEntry::query()->expense()->sum('amount');

        $grossProfit = $subtotal - $cogs;
        $netProfit = $grossProfit - $expenses;

        $payments = (clone $base)
            ->select('payment_method', DB::raw('COUNT(*) as count'), DB::raw('SUM(total) as total'))
            ->groupBy('payment_method')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row): array => [
                'method' => $row->payment_method,
                'count' => (int) $row->count,
                'total' => (int) $row->total,
            ])->all();

        $topMenus = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.status', Order::PAID_STATUSES)
            ->whereBetween('orders.created_at', [$start, $end])
            ->selectRaw('order_items.menu_name, SUM(order_items.qty) as qty, SUM(order_items.line_total) as revenue')
            ->groupBy('order_items.menu_name')
            ->orderByDesc('qty')
            ->limit(6)
            ->get()
            ->map(fn ($row): array => [
                'name' => $row->menu_name,
                'qty' => (int) $row->qty,
                'revenue' => (int) $row->revenue,
            ])->all();

        $lowStock = Ingredient::query()
            ->lowStock()
            ->orderBy('stock')
            ->limit(10)
            ->get(['id', 'name', 'unit', 'stock', 'min_stock'])
            ->map(fn (Ingredient $ingredient): array => [
                'id' => $ingredient->id,
                'name' => $ingredient->name,
                'unit' => $ingredient->unit,
                'stock' => (float) $ingredient->stock,
                'min_stock' => (float) $ingredient->min_stock,
            ])->all();

        return [
            'period' => $period,
            'period_label' => $this->periodLabel($period),
            'range_label' => $this->rangeLabel($period, $start, $end),
            'kpis' => [
                'revenue' => $revenue,
                'orders' => $ordersCount,
                'avg_order' => $ordersCount > 0 ? (int) round($revenue / $ordersCount) : 0,
                'subtotal' => $subtotal,
                'tax' => $tax,
                'cogs' => $cogs,
                'gross_profit' => $grossProfit,
                'expenses' => $expenses,
                'net_profit' => $netProfit,
                'capital' => $capital,
                'balance' => $capital + $allRevenue - $allExpenses,
                'margin' => $subtotal > 0 ? round($grossProfit / $subtotal * 100, 1) : 0.0,
            ],
            'payments' => $payments,
            'top_menus' => $topMenus,
            'trend' => $this->trend($start, $end),
            'low_stock' => $lowStock,
            'recent_orders' => Order::query()
                ->paid()
                ->latest()
                ->limit(10)
                ->get(['id', 'code', 'customer_name', 'customer_phone', 'total', 'payment_method', 'status', 'created_at'])
                ->map(fn (Order $order): array => [
                    'id' => $order->id,
                    'code' => $order->code,
                    'customer_name' => $order->customer_name,
                    'customer_phone' => $order->customer_phone,
                    'total' => $order->total,
                    'payment_method' => $order->payment_method,
                    'status' => $order->status,
                    'created_at' => $order->created_at?->toIso8601String(),
                ])->all(),
        ];
    }

    public function finance(): array
    {
        $capital = (int) CashEntry::query()->capital()->sum('amount');
        $expenses = (int) CashEntry::query()->expense()->sum('amount');
        $revenue = (int) Order::query()->paid()->sum('total');

        return [
            'capital_total' => $capital,
            'expense_total' => $expenses,
            'revenue_total' => $revenue,
            'balance' => $capital + $revenue - $expenses,
            'entries' => CashEntry::query()
                ->orderByDesc('occurred_on')
                ->orderByDesc('id')
                ->limit(60)
                ->get()
                ->map(fn (CashEntry $entry): array => [
                    'id' => $entry->id,
                    'type' => $entry->type,
                    'amount' => $entry->amount,
                    'note' => $entry->note,
                    'created_by' => $entry->created_by,
                    'occurred_on' => $entry->occurred_on?->toDateString(),
                ])->all(),
        ];
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function range(string $period): array
    {
        $now = CarbonImmutable::now();

        return match ($period) {
            'weekly' => [$now->startOfWeek(), $now->endOfWeek()],
            'monthly' => [$now->startOfMonth(), $now->endOfMonth()],
            'yearly' => [$now->startOfYear(), $now->endOfYear()],
            default => [$now->startOfDay(), $now->endOfDay()],
        };
    }

    private function periodLabel(string $period): string
    {
        return match ($period) {
            'weekly' => 'Mingguan',
            'monthly' => 'Bulanan',
            'yearly' => 'Tahunan',
            default => 'Harian',
        };
    }

    private function rangeLabel(string $period, CarbonImmutable $start, CarbonImmutable $end): string
    {
        $months = [
            1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
            'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
        ];

        return match ($period) {
            'weekly' => sprintf(
                '%s - %s',
                $start->day.' '.$months[$start->month],
                $end->day.' '.$months[$end->month].' '.$end->year
            ),
            'monthly' => $this->monthName($start->month).' '.$start->year,
            'yearly' => 'Tahun '.$start->year,
            default => $start->day.' '.$this->monthName($start->month).' '.$start->year,
        };
    }

    private function monthName(int $month): string
    {
        return [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ][$month] ?? '';
    }

    /**
     * @return array<int, array{label: string, date: string, total: int}>
     */
    private function trend(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $trendStart = CarbonImmutable::now()->subDays(6)->startOfDay();
        $trendEnd = CarbonImmutable::now()->endOfDay();

        $rows = Order::query()
            ->paid()
            ->whereBetween('created_at', [$trendStart, $trendEnd])
            ->selectRaw('DATE(created_at) as day, SUM(total) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $dayNames = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        $trend = [];

        for ($offset = 6; $offset >= 0; $offset--) {
            $date = CarbonImmutable::now()->subDays($offset);
            $key = $date->toDateString();
            $trend[] = [
                'label' => $dayNames[$date->dayOfWeek],
                'date' => $date->format('d/m'),
                'total' => (int) ($rows[$key] ?? 0),
            ];
        }

        return $trend;
    }
}
