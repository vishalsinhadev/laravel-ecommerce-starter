<?php
namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class BannerSettingResource extends JsonResource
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
            "title" => $this->title,
            "description" => $this->description,
            'button_text' => $this->button_text,
            'button_link' => $this->button_link,
            'image' => $this->getFileFromS3(),
            'banner_image' => $this->banner_image,
            'display_time' => $this->display_time,
            'venue_id' => $this->venue_id
        ];
    }
}
