<?php
namespace App\Http\Resources\VenueEvent;

use Illuminate\Http\Resources\Json\JsonResource;

class VenueEventResource extends JsonResource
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
            'title' => $this->title,
            'event_date' => $this->event_date,
            'start_time' => $this->start_time,
            'end_time' => $this->end_time,
            'image' => $this->image,
            'image_type' => $this->image_type,
            'address' => $this->address,
            'lat' => $this->lat,
            'lng' => $this->lng
        ];
    }
}
