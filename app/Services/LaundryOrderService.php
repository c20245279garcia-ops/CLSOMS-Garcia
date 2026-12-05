<?php

namespace App\Services;

use App\Models\LaundryOrder; // <-- Added this import
use App\Models\Customer;
use App\Models\ServiceType;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
//trylang
class LaundryOrderService
{
    public const EXPRESS_SERVICE_FEE = 150.00;
    private const MAX_ORDER_AMOUNT = 99999999.99;

    // <-- REMOVED: protected $orderRepository; and the __construct() method

    public function processNewOrder(array $validatedData)
    {
        return DB::transaction(function () use ($validatedData) {
            $phone = $this->formatPhone($validatedData['contact_number']);

            if (strlen($phone) < 10 || strlen($phone) > 11) {
                throw ValidationException::withMessages([
                    'contact_number' => 'Enter a valid contact number using 10–11 digits.',
                ]);
            }

            $customer = Customer::firstOrNew(['phone' => $phone]);
            $customer->name = Str::title(preg_replace('/\s+/', ' ', trim($validatedData['customer_name'])) ?? '');
            $customer->address ??= 'N/A';
            $customer->save();

            $expressService = (bool) ($validatedData['express_service'] ?? false);
            $expressFee = $expressService ? self::EXPRESS_SERVICE_FEE : 0;
            $subtotal = 0;
            $detailsData = [];

            foreach ($validatedData['items'] as $item) {
                $service = ServiceType::findOrFail($item['service_type_id']);
                $lineSubtotal = round((float) $service->price_per_kg * (float) $item['weight_kg'], 2);

                if (!is_finite($lineSubtotal) || $lineSubtotal > self::MAX_ORDER_AMOUNT || $subtotal > self::MAX_ORDER_AMOUNT - $lineSubtotal) {
                    throw ValidationException::withMessages([
                        'items' => 'This order amount is too high to be valid. Please enter a realistic laundry weight.',
                    ]);
                }

                $subtotal += $lineSubtotal;

                $detailsData[] = [
                    'service_type_id' => $service->id,
                    'weight' => $item['weight_kg'],
                    'subtotal' => $lineSubtotal,
                ];
            }

            $grandTotal = round($subtotal + $expressFee, 2);
            if ($grandTotal > self::MAX_ORDER_AMOUNT) {
                throw ValidationException::withMessages([
                    'items' => 'This order amount is too high to be valid. Please enter a realistic laundry weight.',
                ]);
            }

            // <-- CHANGED: Calls the local method instead of the repository
            $order = $this->createOrder([
                'customer_id' => $customer->id,
                'status' => 'pending',
                'pickup_date' => $validatedData['pickup_date'],
                'express_service' => $expressService,
                'express_fee' => $expressFee,
                'total_amount' => $grandTotal,
            ], $detailsData);

            $deliveryDate = Carbon::parse($validatedData['pickup_date'])->toDateString();

            $order->delivery()->create([
                'delivery_date' => $deliveryDate,
                'delivery_status' => 'unassigned',
            ]);

            return $order->load(['customer', 'orderDetails.serviceType', 'delivery']);
        });
    }

    public function updateOrder(LaundryOrder $order, array $validatedData): void
    {
        DB::transaction(function () use ($order, $validatedData) {
            $phone = $this->formatPhone($validatedData['contact_number']);

            if (strlen($phone) < 10 || strlen($phone) > 11) {
                throw ValidationException::withMessages([
                    'contact_number' => 'Enter a valid contact number using 10–11 digits.',
                ]);
            }

            $subtotal = 0;
            $detailsData = [];

            foreach ($validatedData['items'] as $item) {
                $service = ServiceType::findOrFail($item['service_type_id']);
                $lineSubtotal = round((float) $service->price_per_kg * (float) $item['weight_kg'], 2);

                if (!is_finite($lineSubtotal) || $lineSubtotal > self::MAX_ORDER_AMOUNT || $subtotal > self::MAX_ORDER_AMOUNT - $lineSubtotal) {
                    throw ValidationException::withMessages([
                        'items' => 'This order amount is too high to be valid. Please enter a realistic laundry weight.',
                    ]);
                }

                $subtotal += $lineSubtotal;
                $detailsData[] = [
                    'service_type_id' => $service->id,
                    'weight' => $item['weight_kg'],
                    'subtotal' => $lineSubtotal,
                ];
            }

            $grandTotal = round($subtotal + (float) $order->express_fee, 2);
            if ($grandTotal > self::MAX_ORDER_AMOUNT) {
                throw ValidationException::withMessages([
                    'items' => 'This order amount is too high to be valid. Please enter a realistic laundry weight.',
                ]);
            }

            $order->customer()->update([
                'name' => Str::title(preg_replace('/\s+/', ' ', trim($validatedData['customer_name'])) ?? ''),
                'phone' => $phone,
            ]);

            $delivery = $order->delivery;
            $orderStatus = $validatedData['status'];
            $paymentStatus = $validatedData['payment_status'];
            $isCancelled = $orderStatus === 'cancelled' || $delivery?->delivery_status === 'cancelled';

            if ($isCancelled) {
                $orderStatus = 'cancelled';
                $paymentStatus = 'Refunded';
            } elseif ($delivery?->delivery_status === 'unassigned') {
                $orderStatus = 'pending';
            } elseif (in_array($delivery?->delivery_status, ['in_transit', 'rescheduled'], true)) {
                $orderStatus = 'processing';
            } elseif ($delivery?->delivery_status === 'delivered') {
                $orderStatus = 'completed';
                $paymentStatus = 'Paid';
            }

            $order->update([
                'status' => $orderStatus,
                'payment_status' => $paymentStatus,
                'pickup_date' => $validatedData['pickup_date'],
                'total_amount' => $grandTotal,
            ]);

            $order->orderDetails()->delete();
            foreach ($detailsData as $detail) {
                $order->orderDetails()->create($detail);
            }

            $deliveryDate = Carbon::parse($validatedData['pickup_date'])->toDateString();

            if ($delivery) {
                $deliveryUpdates = ['delivery_date' => $deliveryDate];
                if ($isCancelled) {
                    $deliveryUpdates['delivery_status'] = 'cancelled';
                    $deliveryUpdates['delivered_at'] = null;
                }
                $delivery->update($deliveryUpdates);
            } else {
                $order->delivery()->create([
                    'delivery_date' => $deliveryDate,
                    'delivery_status' => $isCancelled ? 'cancelled' : 'unassigned',
                ]);
            }
        });
    }

    // ==========================================
    // NEW METHOD PASTED HERE
    // ==========================================
    public function createOrder(array $orderData, array $itemsData): LaundryOrder
    {
        // 1. Create the main order
        $order = LaundryOrder::create($orderData);

        // 2. Loop through the items and create the order details
        foreach ($itemsData as $item) {
            $order->orderDetails()->create($item);
        }

        return $order;
    }

    private function formatPhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($digits, '63') && strlen($digits) === 12) {
            $digits = substr($digits, 2);
        }

        if (str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        return $digits;
    }
}