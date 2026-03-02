<?php

namespace App\Http\Resources\VenueProductGroup;

use Illuminate\Http\Resources\Json\JsonResource;

class VenueProductGroupResource extends JsonResource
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
            'productGroupId' => $this->ProductGroupId,
            'productGroupName' => $this->ProductGroupName,
            'productGroupType' => $this->ProductGroupType,
            'queryParams' => $this->ProductListURL,
            'api_uri' => $this->api_uri,
            'is_title' => $this->is_title
        ];
    }
}
