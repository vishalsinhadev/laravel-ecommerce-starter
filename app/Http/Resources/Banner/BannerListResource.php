<?php
namespace App\Http\Resources\Banner;

use Illuminate\Http\Resources\Json\JsonResource;

class BannerListResource extends JsonResource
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
            'id' => $this->group_id,
            "title" => $this->title,
            "description" => $this->description,
            'button_text' => $this->button_text,
            'button_link' => $this->button_link,
            'image' => $this->banner()->first() != null ? $this->banner()->first()->getFileFromS3() : null,
            'banner_image' => $this->banner_image,
            'display_time' => $this->display_time,
            'venue_name' => $this->venue->Name ?? '',
            'display_order' => $this->display_order,
        ];
    }
}
