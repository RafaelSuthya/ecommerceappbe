<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Admin;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatus;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        // Ambil user dari token Sanctum (akan mengembalikan instance model tokenable)
        $admin = $request->user();
        // Pastikan ini benar-benar Admin, bukan User biasa yang memiliki token
        if (!($admin instanceof \App\Models\Admin)) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }
        // Ringkasan data bawaan
        $jumlahUser = \App\Models\User::count();
        $jumlahAdmin = \App\Models\Admin::count();

        // --- Statistik Pesanan & Penghasilan ---
        // Definisikan status yang dihitung sebagai "diproses"
        $processedStatusIds = OrderStatus::whereIn('name', [
            'Processing', 'Shipped', 'Delivered', 'Completed'
        ])->pluck('id');

        $today = now()->toDateString();
        $fromDate = now()->subDays(30)->toDateString();

        // Agregasi harian 30 hari terakhir
        $daily = OrderItem::join('orders', 'order_items.order_id', '=', 'orders.id')
            ->whereIn('orders.status_id', $processedStatusIds)
            ->whereBetween('orders.order_date', [$fromDate, $today])
            ->selectRaw('orders.order_date as date, COUNT(DISTINCT orders.id) as orders_count, SUM(order_items.price * order_items.quantity) as revenue')
            ->groupBy('orders.order_date')
            ->orderBy('date', 'desc')
            ->get();

        // Agregasi bulanan 12 bulan terakhir
        $fromMonth = now()->subMonths(12)->startOfMonth()->toDateString();
        $monthly = OrderItem::join('orders', 'order_items.order_id', '=', 'orders.id')
            ->whereIn('orders.status_id', $processedStatusIds)
            ->where('orders.order_date', '>=', $fromMonth)
            ->selectRaw('DATE_FORMAT(orders.order_date, "%Y-%m") as month, COUNT(DISTINCT orders.id) as orders_count, SUM(order_items.price * order_items.quantity) as revenue')
            ->groupBy('month')
            ->orderBy('month', 'desc')
            ->get();

        // Nilai hari ini
        $todayRow = OrderItem::join('orders', 'order_items.order_id', '=', 'orders.id')
            ->whereIn('orders.status_id', $processedStatusIds)
            ->whereDate('orders.order_date', $today)
            ->selectRaw('COUNT(DISTINCT orders.id) as orders_count, SUM(order_items.price * order_items.quantity) as revenue')
            ->first();

        $stats = [
            'today' => [
                'date' => $today,
                'orders_count' => (int)($todayRow->orders_count ?? 0),
                'revenue' => (float)($todayRow->revenue ?? 0),
            ],
            'daily' => $daily,
            'monthly' => $monthly,
        ];

        return response()->json([
            'admin' => [
                'id' => $admin->id,
                'name' => $admin->name,
                'email' => $admin->email,
            ],
            'dashboard' => [
                'jumlah_user' => $jumlahUser,
                'jumlah_admin' => $jumlahAdmin,
                'stats' => $stats,
            ]
        ]);
    }
}