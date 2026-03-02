<?php
namespace App\Http\Resources\VenueCheckin;

use Illuminate\Http\Resources\Json\JsonResource;

class VenueCheckinImageResource extends JsonResource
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
            "image" => $this->getFileFromS3(),
        ];
    }
}
