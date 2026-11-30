<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLaundryOrderRequest;
use App\Http\Requests\EditLaundryOrderRequest;
use App\Models\LaundryOrder;
use App\Models\ServiceType;
use App\Services\DashboardSummaryService;
use App\Services\LaundryOrderService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class LaundryOrderController extends Controller
{
    public function __construct(
        private LaundryOrderService $orderService,
        private DashboardSummaryService $dashboardSummary,
    ) {}

    public function create()
    {
        return Inertia::render('laundry/Create', [
            'serviceTypes' => ServiceType::query()
                ->orderBy('name')
                ->get(['id', 'name', 'price_per_kg']),
            'expressFee' => LaundryOrderService::EXPRESS_SERVICE_FEE,
        ]);
    }

    public function index()
    {
        $orders = LaundryOrder::with(['customer', 'delivery', 'orderDetails.serviceType'])
            ->latest()
            ->paginate(15);

        return Inertia::render('laundry/Index', [
            'orders' => $orders,
            'summary' => $this->dashboardSummary->get(),
        ]);
    }

    public function store(StoreLaundryOrderRequest $request)
    {
        $this->orderService->processNewOrder($request->validated());

        return redirect()->back()->with('success', 'Laundry order created successfully!');
    }

    public function edit(LaundryOrder $order)
    {
        return Inertia::render('laundry/Edit', [
            'order' => $order->load(['customer', 'delivery', 'orderDetails.serviceType']),
            'serviceTypes' => ServiceType::query()
                ->orderBy('name')
                ->get(['id', 'name', 'price_per_kg']),
        ]);
    }

    public function updatePage(EditLaundryOrderRequest $request, LaundryOrder $order): RedirectResponse
    {
        $this->orderService->updateOrder($order, $request->validated());

        return redirect()->route('orders.index')->with('success', 'Laundry order updated successfully!');
    }

    public function destroy(LaundryOrder $order): RedirectResponse
    {
        $order->delete();

        return redirect()->route('orders.index')->with('success', 'Laundry order archived successfully!');
    }
}