<?php
namespace App\Http\Resources\CouponCode;

use Illuminate\Http\Resources\Json\JsonResource;

class CouponCodeResource extends JsonResource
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
            'code' => $this->code,
            'type' => $this->type,
            'value' => $this->value,
            'valid_from' => $this->valid_from,
            'valid_to' => $this->valid_to,
            'limit' => $this->limit,
            'min_purchase' => $this->min_purchase,
            'state_id' => $this->state_id
        ];
    }
}
