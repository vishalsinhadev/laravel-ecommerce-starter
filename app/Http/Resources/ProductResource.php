<?php
namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{

    public static $venueIds = [];

    public static $availableForVenues = [];

    public static $formatList = true;

    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'data' => [
                "id" => $this->id,
                "ProductId" => $this->ProductId,
                "Name" => (request('venue_id') && ($this->vpname != null)) ? $this->vpname : $this->Name,
                "producervenueid" => $this->producervenueid,
                "maincatid" => $this->maincatid,
                "catid" => $this->catid,
                "category_name" => $this->getProductCategoryName($this->ProductId),
                "sub_category_name" => '.',
                "Region" => $this->Region,
                "ABV" => $this->ABV,
                "Description" => $this->Description,
                "ibu" => $this->ibu,
                "SKU" => $this->SKU,
                "ProductLogo" => (isset($this->is_image_optimized) && ($this->is_image_optimized == 1)) ? "resize/$this->ProductLogo" : "$this->ProductLogo",
                "image_file" => $this->getFileFromS3(),
                "updated_at" => $this->updated_at,
                "created_at" => $this->created_at,
                "vPrice" => $this->vPrice,
                "format" => (isset($this->pformat) ? $this->pformat : $this->venueProduct) ? $this->venueProduct->getFormat->format : '',
                'is_favorite' => $this->isFavorite(),
                'avg_rating' => (null !== $this->productRating) ? $this->productRating->avgRating() : 0,
                'venue_name' => (isset($this->venuename) ? $this->venuename : ($this->venue != null)) ? $this->venue->Name : '',
                'format_list' => (self::$formatList == true) ? $this->availableProductFormat(self::$venueIds) : [],
                'is_available_for_venues' => $this->isAvailableForVenue(self::$availableForVenues),
                'slug' => $this->slug,
            ]
        ];
    }
}
