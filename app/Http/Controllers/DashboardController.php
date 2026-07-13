<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\JadwalCatering;
use App\Models\StockMovement;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $todayStart = now()->startOfDay();
        $todayEnd = now()->endOfDay();
        $nearDays = 14;

        $totalItems = Barang::count();
        $lowStockCount = Barang::whereColumn('stok', '<=', 'min_stock')->count();
        $nearExpiryCount = Barang::whereNotNull('expiry_date')
            ->whereBetween('expiry_date', [$todayStart->toDateString(), $todayStart->clone()->addDays($nearDays)->toDateString()])
            ->count();

        $inToday = (int) StockMovement::where('type', 'in')->whereBetween('occurred_at', [$todayStart, $todayEnd])->sum('quantity');
        $outToday = (int) StockMovement::where('type', 'out')->whereBetween('occurred_at', [$todayStart, $todayEnd])->sum('quantity');
        $pendingApprovalCount = JadwalCatering::where('status', JadwalCatering::STATUS_PENDING_APPROVAL)->count();

        $start = now()->subDays(29)->startOfDay();
        $days = collect(range(0, 29))->map(fn ($i) => $start->clone()->addDays($i)->format('Y-m-d'));
        $base = array_fill_keys($days->all(), 0);
        $agg = StockMovement::selectRaw('DATE(occurred_at) as d, type, SUM(quantity) as qty')
            ->whereBetween('occurred_at', [$start, now()])
            ->whereIn('type', ['in', 'out'])
            ->groupBy('d', 'type')
            ->get();
        $inSeries = $base;
        $outSeries = $base;

        foreach ($agg as $row) {
            $key = Carbon::parse($row->d)->format('Y-m-d');

            if ($row->type === 'in') {
                $inSeries[$key] = (int) $row->qty;
            }

            if ($row->type === 'out') {
                $outSeries[$key] = (int) $row->qty;
            }
        }

        $cats = Barang::selectRaw("COALESCE(NULLIF(kategori,''),'Tanpa Kategori') as kategori, SUM(stok) as total")
            ->groupBy('kategori')
            ->orderByDesc('total')
            ->get();
        $catLabels = $cats->pluck('kategori');
        $catData = $cats->pluck('total');

        $top = StockMovement::join('barangs', 'stock_movements.barang_id', '=', 'barangs.id')
            ->whereBetween('occurred_at', [$start, now()])
            ->selectRaw('barangs.nama_barang as nama, SUM(stock_movements.quantity) as qty')
            ->groupBy('barangs.nama_barang')
            ->orderByDesc('qty')
            ->limit(10)
            ->get();
        $topLabels = $top->pluck('nama');
        $topData = $top->pluck('qty');

        $calendarStart = now()->startOfMonth();
        $calendarEnd = now()->addMonth()->endOfMonth();
        $cateringByDate = JadwalCatering::with([
                'jadwalMenus.menu:id,nama_menu',
                'bahans.barang:id,nama_barang,satuan',
            ])
            ->whereBetween('tanggal', [$calendarStart->toDateString(), $calendarEnd->toDateString()])
            ->orderBy('tanggal')
            ->orderBy('sesi')
            ->get()
            ->groupBy(fn ($jadwal) => Carbon::parse($jadwal->tanggal)->format('Y-m-d'));

        $calendarMonths = collect([0, 1])->map(function (int $offset) use ($calendarStart, $cateringByDate, $todayStart) {
            $monthStart = $calendarStart->copy()->addMonths($offset)->startOfMonth();
            $monthEnd = $monthStart->copy()->endOfMonth();
            $gridStart = $monthStart->copy()->startOfWeek(Carbon::MONDAY);
            $gridEnd = $monthEnd->copy()->endOfWeek(Carbon::SUNDAY);
            $cursor = $gridStart->copy();
            $weeks = [];
            $reservedDays = 0;
            $availableDays = 0;

            while ($cursor->lte($gridEnd)) {
                $week = [];

                for ($i = 0; $i < 7; $i++) {
                    $date = $cursor->copy();
                    $dateKey = $date->format('Y-m-d');
                    $items = $cateringByDate->get($dateKey, collect());
                    $inMonth = $date->month === $monthStart->month;

                    if ($inMonth) {
                        if ($items->isNotEmpty()) {
                            $reservedDays++;
                        } else {
                            $availableDays++;
                        }
                    }

                    $week[] = [
                        'date' => $date,
                        'key' => $dateKey,
                        'in_month' => $inMonth,
                        'is_today' => $date->isSameDay($todayStart),
                        'is_reserved' => $items->isNotEmpty(),
                        'reservation_count' => $items->count(),
                        'items' => $items->take(2),
                        'remaining_count' => max($items->count() - 2, 0),
                    ];

                    $cursor->addDay();
                }

                $weeks[] = $week;
            }

            return [
                'label' => $monthStart->copy()->locale('id')->translatedFormat('F Y'),
                'reserved_days' => $reservedDays,
                'available_days' => $availableDays,
                'weeks' => $weeks,
            ];
        });

        $upcomingCateringDates = $cateringByDate
            ->filter(fn ($items, $date) => $date >= $todayStart->format('Y-m-d'))
            ->take(6);

        return view('dashboard', [
            'totalItems' => $totalItems,
            'lowStockCount' => $lowStockCount,
            'nearExpiryCount' => $nearExpiryCount,
            'inToday' => $inToday,
            'outToday' => $outToday,
            'pendingApprovalCount' => $pendingApprovalCount,
            'nearDays' => $nearDays,
            'chartDays' => $days,
            'chartIn' => array_values($inSeries),
            'chartOut' => array_values($outSeries),
            'catLabels' => $catLabels,
            'catData' => $catData,
            'topLabels' => $topLabels,
            'topData' => $topData,
            'cateringByDate' => $cateringByDate,
            'calendarMonths' => $calendarMonths,
            'upcomingCateringDates' => $upcomingCateringDates,
            'calendarStart' => $calendarStart,
            'calendarEnd' => $calendarEnd,
        ]);
    }
}
