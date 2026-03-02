<?php
namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class VenuePageResource extends JsonResource
{

    public static $venueIds = [];

    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            "id" => $this->id,
            "title" => $this->title,
            "html_file" => $this->html_file
        ];
    }
}
