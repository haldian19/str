<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStaffOrderRequest;
use App\Http\Requests\StoreVisitorOrderRequest;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class OrderController extends Controller
{
    public function staffStore(StoreStaffOrderRequest $request, OrderService $orders)
    {
        $order = $orders->createStaff($request->validated(), $request->user());

        return response()->json([
            'message' => 'Transaksi berhasil disimpan.',
            'order' => $order,
        ], 201);
    }

    public function visitorStore(StoreVisitorOrderRequest $request, OrderService $orders)
    {
        $validated = $request->validated();

        $order = $orders->createVisitor(
            $validated,
            $request->file('proof'),
            isset($validated['lat']) ? (float) $validated['lat'] : null,
            isset($validated['lng']) ? (float) $validated['lng'] : null
        );

        return response()->json([
            'message' => 'Pesanan berhasil dikirim. Menunggu verifikasi pembayaran oleh kasir/admin.',
            'order' => [
                'code' => $order->code,
                'total' => $order->total,
                'status' => $order->status,
                'created_at' => $order->created_at?->toIso8601String(),
            ],
        ], 201);
    }

    public function incoming(OrderService $orders)
    {
        return response()->json([
            'orders' => $orders->incoming(),
        ]);
    }

    public function show(Order $order)
    {
        return response()->json([
            'order' => $order->load('items'),
        ]);
    }

    public function verify(Order $order, OrderService $orders, Request $request)
    {
        $updated = $orders->verify($order, $request->user());

        return response()->json([
            'message' => 'Pembayaran diverifikasi. Pesanan siap diproses.',
            'order' => $updated,
        ]);
    }

    public function complete(Order $order, OrderService $orders)
    {
        $updated = $orders->complete($order);

        return response()->json([
            'message' => 'Pesanan ditandai selesai.',
            'order' => $updated,
        ]);
    }

    public function cancel(Order $order, OrderService $orders)
    {
        $updated = $orders->cancel($order);

        return response()->json([
            'message' => 'Pesanan dibatalkan dan stok dikembalikan.',
            'order' => $updated,
        ]);
    }

    public function proof(Order $order)
    {
        $path = $order->payment_proof_path;

        abort_if(! $path || ! Storage::disk('local')->exists($path), 404, 'Bukti pembayaran tidak ditemukan.');

        return Storage::disk('local')->response($path);
    }
}
