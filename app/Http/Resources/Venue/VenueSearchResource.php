<?php
namespace App\Http\Resources\Venue;

use Illuminate\Http\Resources\Json\JsonResource;

class VenueSearchResource extends JsonResource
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
            "Name" => $this->Name,
            "venuetype" => $this->venuetype,
            "image_file" => $this->getFileFromS3()
        ];
    }
}
