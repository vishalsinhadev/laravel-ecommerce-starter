<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class OrderTrackingResource extends JsonResource
{

    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array
     */
    public function toArray($request)
    {
        $timezone = ($this->getBizUser->venue->timeZone) ?? 'America/New_York';
        if (is_null($this->resource)) {
            return [];
        }
        return [
            'order_action' => $this->order_action,
            'created_at' => getDateTimeByTimeZone($this->created_at, $timezone),
            'updated_at' => getDateTimeByTimeZone($this->updated_at, $timezone),
            'event_details' => $this->getEventDetailTemplate(),
            'child_status' => $this->getChildStatus()
        ];
    }
}
