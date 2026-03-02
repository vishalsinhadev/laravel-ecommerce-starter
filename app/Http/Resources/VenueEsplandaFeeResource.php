<?php
namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class VendorFeeResource extends JsonResource
{

    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'venue_id' => $this->venue_id,
            'pickup_fee' => $this->pickup_fee_type == 'dollar' ? "$$this->pickup_fee" : "$this->pickup_fee%",
            'delivery_fee' => $this->delivery_fee_type == 'dollar' ? "$$this->delivery_fee" : "$this->delivery_fee%",
            'shipping_fee' => $this->shipping_fee_type == 'dollar' ? "$$this->shipping_fee" : "$this->shipping_fee%",
            'pickup_service_charge_to_customer' => $this->pickup_service_charge_to_customer,
            'delivery_service_charge_to_customer' => $this->delivery_service_charge_to_customer,
            'shipping_service_charge_to_customer' => $this->shipping_service_charge_to_customer
        ];
    }
}
