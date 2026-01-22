<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    /**
     * Display a listing of orders.
     *
     * @return \Illuminate\Http\JsonResponse|\Illuminate\View\View
     */
    public function index(Request $request)
    {
        $query = Order::with('items');

        if ($request->has('search') && $request->search != '') {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('customer_first_name', 'like', "%{$search}%")
                    ->orWhere('customer_last_name', 'like', "%{$search}%")
                    ->orWhere('platform_order_number', 'like', "%{$search}%");
            });
        }

        if ($request->filled('platform')) {
            $query->where('platform', $request->platform);
        }

        if ($request->filled('status')) {
            $query->where('platform_status', $request->status);
        }

        if ($request->filled('date')) {
            $query->whereDate('order_date', $request->date);
        }

        $orders = $query->latest('order_date')->paginate(10)->withQueryString();

        // If it's an API request, return JSON
        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'data' => $orders
            ]);
        }

        return view('orders.index', compact('orders'));
    }

    /**
     * Show detailed order info with raw data
     */
    public function show($id)
    {
        $order = Order::with('items', 'integration')->findOrFail($id);
        return view('orders.show', compact('order'));
    }
}
