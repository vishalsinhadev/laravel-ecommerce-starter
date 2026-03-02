<?php
namespace App\Http\Resources\VenueCheckin;

use Illuminate\Http\Resources\Json\JsonResource;

class VenueCheckinResource extends JsonResource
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
            "venue_id" => $this->venue_id,
            "rating" => $this->rating,
            "comment" => $this->comment,
            "user_name" => $this->user->name,
            "user_profile_image" => $this->user->getFileFromS3(),
            "image" => $this->getFileFromS3(),
            "created_at" => $this->created_at,
        ];
    }
}
