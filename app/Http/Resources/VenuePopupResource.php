<?php
namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class VenuePopupResource extends JsonResource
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
            'id' => $this->id,
            'title' => $this->title,
            'button' => json_decode($this->button),
            'state_id' => $this->state_id
        ];
    }
}
