<?php
namespace App\Http\Resources\Product\ProductFilter;

use Illuminate\Http\Resources\Json\JsonResource;

class BrandFilterResource extends JsonResource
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
            "VenueId" => $this->VenueId,
            "venue_id_integer" => $this->venue_id_integer,
            "Name" => html_entity_decode($this->Name)
        ];
    }
}