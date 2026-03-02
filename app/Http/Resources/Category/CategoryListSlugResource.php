<?php
namespace App\Http\Resources\Category;

use Illuminate\Http\Resources\Json\JsonResource;

class CategoryListSlugResource extends JsonResource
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
            "$this->slug" => [
                "MainCatId" => $this->MainCatId,
                "MainCatName" => html_entity_decode($this->MainCatName)
            ]
        ];
    }
}
