<?php
namespace App\Http\Resources\Product;

use Illuminate\Http\Resources\Json\JsonResource;

class ProductSearchResource extends JsonResource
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
            "ProductId" => $this->ProductId,
            "Name" => $this->Name,
            'venue_name' => $this->venue->Name,
            "producervenueid" => $this->producervenueid,
            "maincatid" => $this->maincatid,
            "main_cat_name" => $this->eccatname,
            "image_file" => $this->getFileFromS3(),
            'slug' => $this->slug
        ];
    }
}
