<?php
namespace App\Http\Resources\Food;

use Illuminate\Http\Resources\Json\JsonResource;

class FoodResource extends JsonResource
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
            "image" => $this->getFileFromS3(),
            "image_ico" => getBaseImageUrl('Food/icon/') . $this->image_ico
        ];
    }
}
