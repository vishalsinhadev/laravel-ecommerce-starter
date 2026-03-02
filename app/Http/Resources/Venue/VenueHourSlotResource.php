<?php
namespace App\Http\Resources\Venue;

use Illuminate\Http\Resources\Json\JsonResource;

class VenueHourSlotResource extends JsonResource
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
            'opentimehours' => $this->opentimehours,
            'opentimemins' => $this->opentimemins,
            'closedtimehours' => $this->closedtimehours,
            'closedtimemins' => $this->closedtimemins
        ];
    }
}
