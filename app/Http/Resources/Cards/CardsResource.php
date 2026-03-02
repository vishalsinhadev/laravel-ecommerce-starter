<?php
namespace App\Http\Resources\Cards;

use Illuminate\Http\Resources\Json\JsonResource;

class CardsResource extends JsonResource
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
            "id" => $this->id,
            "title" => $this->title,
            "description" => $this->description,
            "image_file" => $this->getFileFromS3(),
            "category_id" => $this->category_id,
            "category_name" => $this->category->title
        ];
    }
}
