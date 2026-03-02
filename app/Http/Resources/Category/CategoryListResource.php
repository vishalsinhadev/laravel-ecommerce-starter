<?php
namespace App\Http\Resources\Category;

use Illuminate\Http\Resources\Json\JsonResource;

class CategoryListResource extends JsonResource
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
            "MainCatId" => $this->MainCatId,
            "MainCatName" => html_entity_decode($this->MainCatName),
            "image_file" => $this->getFileFromS3(),
            "slug" => $this->slug
        ];
    }
}
