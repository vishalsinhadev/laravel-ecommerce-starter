<?php
namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class VenueTaxResource extends JsonResource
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
            'state' => $this->state,
            'dept' => $this->dept,
            'tax_type' => $this->tax_type,
            'tax_value' => $this->tax_value
        ];
    }
}
