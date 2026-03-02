<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use App\Models\Orders;

class OrderResource extends JsonResource
{

    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array
     */
    public function toArray($request)
    {
        $timeZone = Orders::getVenueTimeZoneByOrder($this->Id);
        return [
            'Id' => $this->Id,
            'status' => $this->status,
            'grand_total' =>  '$' . getFormatedPrice($this->grand_total),
            'orderdate' => ($timeZone != null) ? getDateTimeByTimeZone($this->orderdate, $timeZone) : getDateTime($this->orderdate),
            'type' => $this->type,
            'is_delivery_process' => $this->is_delivery_process
        ];
    }
}
