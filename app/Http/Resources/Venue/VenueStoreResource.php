<?php
namespace App\Http\Resources\Venue;

use Illuminate\Http\Resources\Json\JsonResource;

class VenueStoreResource extends JsonResource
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
            'is_favorite' => $this->isFavorite(),
            'avg_rating' => (null !== $this->venueRating) ? $this->venueRating->avgRating() : 0,
            "image_file" => $this->getFileFromS3(),
            "favicon" => $this->getFaviconFileFromS3(),
            "phone_number" => $this->Phone,
            "address" => trim($this->getFullAddress()),
            "City" => $this->City,
            "State" => $this->State,
            "Country" => $this->Country,
            "Description" => $this->Description,
            "is_available_for_claim" => $this->isAvailableForClaim(),
            'venuetype' => $this->venuetype
        ];
    }
}
