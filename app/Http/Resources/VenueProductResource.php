<?php
namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\Format\FormatResource;

class VenueProductResource extends JsonResource
{

    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array
     */
    public function toArray($request)
    {
        if (is_null($this->resource)) {
            return [];
        }
        return [
            'vpid' => $this->Id,
            'productformatid' => $this->productformatid,
            'Price' => $this->Price,
            'tax' => $this->tax,
            'stockqty' => $this->stockqty,
            'noWebSales' => $this->noWebSales,
            'limited' => $this->limited,
            'deal' => $this->deal,
            'venuemenuid' => $this->venuemenuid,
            'is_primary' => $this->is_primary,
            'venue' => new VenueResource($this->venue),
            'format' => $this->getFormat,
            'time_slots' => $this->getTimeSlots($this->VenueId, $request->get('type'))
        ];
    }
}
