<?php
namespace App\Http\Resources\VenueProductGroup;

use Illuminate\Http\Resources\Json\JsonResource;

class VenueProductGroupListResource extends JsonResource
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
            'id' => $this->Id,
            'venueId' => $this->VenueId,
            'orderNumber' => $this->OrderNumber,
            'groupType' => $this->GroupType,
            'productGroupId' => $this->ProductGroupId,
            'bannerId' => $this->BannerId,
            'productGroupName' => $this->ProductGroupName,
            'productGroupType' => $this->ProductGroupType,
            'categoryIds' => $this->CategoryIds,
            'productListURL' => $this->ProductListURL,
            'title' => $this->title,
            'description' => $this->description,
            'button_text' => $this->button_text,
            'button_link' => $this->button_link,
            'banner_image' => $this->banner_image
        ];
    }
}
