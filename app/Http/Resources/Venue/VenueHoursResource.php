<?php
namespace App\Http\Resources\Venue;

use App\Models\VenueHour;
use Illuminate\Http\Resources\Json\JsonResource;

class VenueHoursResource extends JsonResource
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
            'Id' => $this->Id,
            'venueid' => $this->venueid,
            'venuetimings' => $this->venuetimings,
            'dayname' => $this->dayname,
            'opentimehours' => $this->opentimehours,
            'opentimemins' => $this->opentimemins,
            'closedtimehours' => $this->closedtimehours,
            'closedtimemins' => $this->closedtimemins,
            'slots' => VenueHourSlotResource::collection($this->slots),
            'time_intervals' => VenueHour::getTimeInterval($this->opentimehours, $this->opentimemins, $this->closedtimehours, $this->closedtimemins),
            'isclosed' => $this->isclosed
        ];
    }
}
