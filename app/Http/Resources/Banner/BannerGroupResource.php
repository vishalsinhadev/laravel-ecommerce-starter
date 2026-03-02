<?php
namespace App\Http\Resources\Banner;

use Illuminate\Http\Resources\Json\JsonResource;

class BannerGroupResource extends JsonResource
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
            'banner_id' => $this->banner_id,
            'title' => $this->title,
            'description' => $this->description,
            'button_link' => $this->button_link,
            'button_text' => $this->button_text,
            'display_order' => $this->display_order,
            'display_time' => $this->display_time,
            'is_default' => $this->is_default,
            'image' => $this->banner->getFileFromS3()
        ];
    }
}
