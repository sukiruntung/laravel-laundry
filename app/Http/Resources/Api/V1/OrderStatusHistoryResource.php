<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderStatusHistoryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'from_status' => $this->from_status,
            'to_status' => $this->to_status,
            'by_user_id' => $this->by_user_id,
            'notes' => $this->notes,
            'changed_at' => $this->changed_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            // Include order and customer information for WhatsApp notifications
            'order' => $this->whenLoaded('order', function () {
                return [
                    'id' => $this->order->id,
                    'invoice_no' => $this->order->invoice_no,
                    'status' => $this->order->status,
                    'payment_status' => $this->order->payment_status,
                    'total' => $this->order->total,
                    'checkin_at' => $this->order->checkin_at,
                    'eta_at' => $this->order->eta_at,
                    'customer' => $this->when(
                        $this->order->relationLoaded('customer'),
                        function () {
                            return [
                                'id' => $this->order->customer->id,
                                'name' => $this->order->customer->name,
                                'phone' => $this->order->customer->phone,
                                'email' => $this->order->customer->email,
                                'address' => $this->order->customer->address,
                            ];
                        }
                    ),
                ];
            }),

            // Include user who made the status change
            'by_user' => $this->whenLoaded('byUser', function () {
                return [
                    'id' => $this->byUser->id,
                    'name' => $this->byUser->name,
                    'email' => $this->byUser->email,
                ];
            }),
        ];
    }
}
