<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order; // Pastikan Anda memiliki model ini
use App\Models\User;  // Pastikan Anda memiliki model ini
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /**
     * Menampilkan halaman dasbor untuk Owner.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\View\View
     */
    public function __invoke(Request $request)
    {
        // 1. Mengambil data untuk kartu statistik
        $totalRevenue = Order::where('status', 'completed')->sum('total_amount');
        $totalOrders = Order::count();
        $activeStaff = User::whereIn('role', ['admin', 'kasir', 'waiter'])->count(); 
        $profitMargin = 30; // Contoh statis, sesuaikan dengan logika bisnis Anda

        // 2. Mengambil data untuk grafik penjualan mingguan
        $salesData = Order::select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('SUM(total_amount) as total')
            )
            ->where('created_at', '>=', Carbon::now()->subDays(6)) // Data 7 hari terakhir
            ->where('status', 'completed')
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->get();

        // 3. Memformat data untuk Chart.js
        $chartLabels = [];
        $chartData = [];
        $period = Carbon::today()->subDays(6)->toPeriod(Carbon::today());
        $salesByDate = $salesData->keyBy(fn ($item) => Carbon::parse($item->date)->format('Y-m-d'));

        foreach ($period as $date) {
            $formattedDate = $date->format('Y-m-d');
            $chartLabels[] = $date->format('D, d M');
            $chartData[] = $salesByDate->get($formattedDate)->total ?? 0;
        }

        // 4. Meneruskan semua data ke view
        return view('owner.dashboard', [
            'totalRevenue' => $totalRevenue,
            'totalOrders' => $totalOrders,
            'activeStaff' => $activeStaff,
            'profitMargin' => $profitMargin,
            'chartLabels' => json_encode($chartLabels),
            'chartData' => json_encode($chartData),
        ]);
    }
}