<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDeliveryRequest;
use App\Http\Requests\UpdateDeliveryRequest;
use App\Models\Delivery;
use App\Models\LaundryOrder;
use App\Services\DomainService;
use Illuminate\Http\JsonResponse; // Added for strict return typing
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class DeliveryController extends Controller
{
    public function __construct(private DomainService $service) {}

    public function indexPage(): Response
    {
        $deliveries = Delivery::with(['order.customer', 'order.orderDetails.serviceType'])
            ->latest()
            ->paginate(15);

        return Inertia::render('deliveries/Index', [
            'deliveries' => $deliveries,
        ]);
    }

    public function updatePage(UpdateDeliveryRequest $request, Delivery $delivery): RedirectResponse
    {
        $validated = $request->validated();
        $payload = [];

        if (array_key_exists('delivery_date', $validated)) {
            $payload['delivery_date'] = $validated['delivery_date'];
        }

        if (array_key_exists('delivery_status', $validated)) {
            $payload['delivery_status'] = $validated['delivery_status'];
            $payload['delivered_at'] = $validated['delivery_status'] === 'delivered'
                ? ($delivery->delivered_at ?? now())
                : null;
        }

        $delivery->update($payload);

        return redirect()->back()->with('success', 'Delivery updated successfully!');
    }

    public function index(): JsonResponse
    {
       $deliveries = Delivery::with(['order.customer', 'order.orderDetails.serviceType'])
                              ->latest('delivery_id')
                              ->paginate(10);
        return response()->json($deliveries);
    }

    public function create(): JsonResponse
    {
        // orders without an existing delivery
        $orders = LaundryOrder::doesntHave('delivery')
            ->latest('pickup_date') // Optimization: Show newest pickups first
            ->get(['id', 'order_id', 'pickup_date']); // Optimization: Added 'id' for React keys
            
        return response()->json(['orders' => $orders]);
    }

    /**
     * OPTIMIZED: store()
     */
    public function store(StoreDeliveryRequest $request): JsonResponse
    {
        // 1. The Service handles the business logic.
        // 2. $request->validated() guarantees safe data.
        $delivery = $this->service->createDelivery($request->validated());
        
        // 3. Return a structured JSON response with the 201 Created status.
        return response()->json([
            'message' => 'Delivery successfully created.',
            'data'    => $delivery
        ], 201);
    }

    /**
     * OPTIMIZED: update()
     */
    public function update(UpdateDeliveryRequest $request, int $id): JsonResponse
    {
        // 1. Strict Typing: Changing `$id` to `int $id` ensures PHP rejects strings.
        // 2. Removed the (int) cast inside the function because the parameter is now strictly typed.
        $delivery = $this->service->updateDelivery($id, $request->validated());
        
        // 3. Return a structured JSON response
        return response()->json([
            'message' => 'Delivery successfully updated.',
            'data'    => $delivery
        ]);
    }
}