<?php

namespace App\Services;

use App\Models\DeliveryRequest;
use App\Models\StoreStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeliveryService
{
    /** Order workflow: Pending -> Approved/Rejected -> Assigned -> Out for Delivery -> Delivered. */
    private const TRANSITIONS = [
        'Pending'          => ['Approved', 'Rejected', 'Cancelled'],
        'Approved'         => ['Assigned', 'Cancelled'],
        'Assigned'         => ['Out for Delivery', 'Cancelled'],
        'Out for Delivery' => ['Delivered'],
    ];

    public function __construct(private SaleService $sales) {}

    /** A customer places an order. The store must be open; staff then approve or reject it. */
    public function place(int $customerId, array $data): DeliveryRequest
    {
        if (! StoreStatus::isOpen()) {
            throw ValidationException::withMessages(['store' => 'Sorry, the store is closed right now. Please order again when it is open.']);
        }

        return DeliveryRequest::create($data + ['customer_id' => $customerId, 'status' => 'Pending']);
    }

    public function approve(DeliveryRequest $delivery, User $actor): void
    {
        DB::transaction(function () use ($delivery, $actor) {
            $d = $this->lock($delivery);
            $this->guard($d, 'Approved');

            // Approval depends on availability: stock-using products need enough filled stock on hand.
            $product = $d->product()->with('item')->first();
            if ($product->consumesStock() && $product->item->filled_qty < $d->quantity) {
                throw ValidationException::withMessages([
                    'status' => "Not enough stock to approve order #{$d->id}: {$product->item->filled_qty} available, {$d->quantity} ordered.",
                ]);
            }

            $d->update(['status' => 'Approved', 'decided_by' => $actor->id, 'decided_at' => now()]);
        });
    }

    public function reject(DeliveryRequest $delivery, User $actor, string $reason): void
    {
        DB::transaction(function () use ($delivery, $actor, $reason) {
            $d = $this->lock($delivery);
            $this->guard($d, 'Rejected');
            $d->update(['status' => 'Rejected', 'decided_by' => $actor->id, 'decided_at' => now(), 'decision_note' => $reason]);
        });
    }

    public function assign(DeliveryRequest $delivery, User $rider): void
    {
        if ($rider->role !== 'delivery' || $rider->status !== 'Active') {
            throw ValidationException::withMessages(['assigned_to' => 'Choose an active delivery rider.']);
        }

        DB::transaction(function () use ($delivery, $rider) {
            $d = $this->lock($delivery);
            $this->guard($d, 'Assigned');
            $d->update(['assigned_to' => $rider->id, 'status' => 'Assigned']);
        });
    }

    public function updateStatus(DeliveryRequest $delivery, string $status, User $actor): void
    {
        DB::transaction(function () use ($delivery, $status, $actor) {
            // Re-read under a lock: a double click or two users can't complete the same delivery twice.
            $d = $this->lock($delivery);
            $this->guard($d, $status);
            $d->update(['status' => $status]);

            // A completed delivery becomes a sale, so it never has to be encoded twice.
            if ($status === 'Delivered') {
                $sale = $this->sales->record($actor, 'Delivery', $d->customer_id, [
                    ['product_id' => $d->product_id, 'quantity' => $d->quantity],
                ]);
                $d->update(['sale_id' => $sale->id, 'completed_at' => now()]);
            }
        });
    }

    private function lock(DeliveryRequest $delivery): DeliveryRequest
    {
        return DeliveryRequest::lockForUpdate()->findOrFail($delivery->id);
    }

    private function guard(DeliveryRequest $delivery, string $next): void
    {
        if (! in_array($next, self::TRANSITIONS[$delivery->status] ?? [], true)) {
            throw ValidationException::withMessages([
                'status' => "Order #{$delivery->id} is already {$delivery->status} and cannot be changed to {$next}.",
            ]);
        }
    }
}
