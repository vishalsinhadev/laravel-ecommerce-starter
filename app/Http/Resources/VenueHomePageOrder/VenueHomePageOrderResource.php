<?php
namespace App\Http\Resources\VenueHomePageOrder;

use App\Http\Resources\Banner\BannerGroupResource;
use App\Http\Resources\VenueProductGroup\VenueProductGroupResource;
use Illuminate\Http\Resources\Json\JsonResource;

class VenueHomePageOrderResource extends JsonResource
{

    public static $acceptKeys = [];

    public static $removeKeys = [];

    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array
     */
    public function toArray($request)
    {
        $data = [
            'Id' => $this->Id,
            'VenueId' => $this->VenueId,
            'OrderNumber' => $this->OrderNumber,
            'GroupType' => $this->GroupType,
            'ProductGroupId' => $this->ProductGroupId,
            'BannerId' => $this->BannerId,
            'noTitle' => $this->noTitle,
            'banner' => $this->banner != null ? BannerGroupResource::collection($this->banner) : '',
            'productGroup' => $this->productGroup != null ? new VenueProductGroupResource($this->productGroup) : '',
            'logo' => $this->venue != null ? $this->venue->getFileFromS3() : '',
            'venue_name' => $this->venue != null ? $this->venue->Name : ''
        ];
        if (count(static::$removeKeys) != 0) {
            return array_except($data, static::$removeKeys);
        }
        if (count(static::$acceptKeys) != 0) {
            return array_fetch($data, static::$acceptKeys);
        }
        return $data;
    }
}
