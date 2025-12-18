<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\ReturnOrder;

class ReturnController extends Controller
{
    /**
     * List all refund/return requests for admin.
     */
    public function index(Request $request)
    {
        $list = ReturnOrder::with(['order.items', 'order.status'])
            ->orderBy('return_date', 'desc')
            ->orderBy('id', 'desc')
            ->get()
            ->map(function ($r) {
                $arr = $r->toArray();
                // Jika kolom berisi URL eksternal (http/https), gunakan langsung;
                // jika berisi path storage, bangun URL storage publik.
                $arr['photo_url'] = $r->photo_path
                    ? (preg_match('/^https?:\\/\\//', $r->photo_path)
                        ? $r->photo_path
                        : asset('storage/' . ltrim($r->photo_path, '/')))
                    : null;
                $arr['video_url'] = $r->video_path
                    ? (preg_match('/^https?:\\/\\//', $r->video_path)
                        ? $r->video_path
                        : asset('storage/' . ltrim($r->video_path, '/')))
                    : null;
                return $arr;
            });
        
        return response()->json([
            'ok' => true,
            'data' => $list,
        ]);
    }

    /**
     * User requests a refund for their own order.
     */
    public function request(Request $request, $orderId)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $order = Order::where('user_id', $user->id)->find($orderId);

        // Fallback: allow refund for guest orders (no user_id) when buyer_phone matches
        if (!$order) {
            $candidate = Order::find($orderId);
            $buyerPhone = trim((string) $request->input('buyer_phone'));
            if ($candidate && !$candidate->user_id && $buyerPhone !== '' && trim((string)$candidate->buyer_phone) === $buyerPhone) {
                $order = $candidate;
            }
        }
        
        if (!$order) {
            return response()->json(['message' => 'Order not found'], 404);
        }


        $validated = $request->validate([
            'reason' => 'required|string',
            'photo_link' => 'required|string',
            'video_link' => 'nullable|string',
            'buyer_phone' => 'nullable|string',
        ]);

        // Wajib minimal link foto; validasi sederhana agar harus http/https
        $photoLink = trim((string)$validated['photo_link']);
        if ($photoLink === '' || !preg_match('/^https?:\\/\\//', $photoLink)) {
            return response()->json(['message' => 'Foto bukti harus berupa link http/https'], 422);
        }
        $videoLink = trim((string)($validated['video_link'] ?? ''));

        // Simpan link ke kolom path yang sudah ada untuk menghindari migrasi

        $rec = ReturnOrder::create([
            'order_id' => $order->id,
            'reason' => $validated['reason'],
            'return_date' => now()->toDateString(),
            'photo_path' => $photoLink,
            'video_path' => $videoLink !== '' ? $videoLink : null,
            'decision' => null, // null = mengajukan refund
        ]);

        return response()->json(['ok' => true, 'id' => $rec->id]);
    }

    /**
     * Admin approves a refund request.
     */
    public function approve(Request $request, $returnId)
    {
        $return = ReturnOrder::with('order')->find($returnId);
        if (!$return || !$return->order) {
            return response()->json(['message' => 'Refund not found'], 404);
        }

        $order = $return->order;
        // Set status to "In Refund Process" when refund is approved
        $inRefund = OrderStatus::firstOrCreate(['name' => 'In Refund Process'], ['description' => 'Dalam proses refund']);
        $order->status_id = $inRefund->id;
        $order->save();

        $return->decision = 'approved';
        $return->save();

        return response()->json(['ok' => true, 'status' => 'Refund Disetujui']);
    }

    /**
     * Admin rejects a refund request.
     */
    public function reject(Request $request, $returnId)
    {
        $return = ReturnOrder::with('order')->find($returnId);
        if (!$return || !$return->order) {
            return response()->json(['message' => 'Refund not found'], 404);
        }

        // When refund is rejected, mark order as Completed
        $order = $return->order;
        $completed = OrderStatus::firstOrCreate(['name' => 'Completed'], ['description' => 'Selesai']);
        if ($order) {
            $order->status_id = $completed->id;
            $order->save();
        }

        $return->decision = 'rejected';
        $return->save();

        return response()->json(['ok' => true, 'status' => 'Refund Ditolak']);
    }
}
