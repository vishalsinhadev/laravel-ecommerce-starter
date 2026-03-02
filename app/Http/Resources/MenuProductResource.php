<?php
namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class MenuProductResource extends JsonResource
{

    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array
     */
    public static $availableForVenues = [];

    public function toArray($request)
    {
        return [
            'data' => [
                "ProductId" => $this->ProductId,
                "Name" => $this->Name,
                "producervenueid" => $this->producervenueid,
                "maincatid" => $this->maincatid,
                "catid" => $this->catid,
                "category_name" => ($this->catname != null) ? html_entity_decode("$this->eccatname - $this->catname") : html_entity_decode($this->eccatname),
                "sub_category_name" => '.', // isset($this->getSubCategory->MainCatName) ? ' - ' . $this->getSubCategory->MainCatName : null,
                "Region" => $this->Region,
                "ABV" => $this->ABV,
                "Description" => $this->Description,
                "ibu" => $this->ibu,
                "SKU" => $this->SKU,
                "ProductLogo" => $this->ProductLogo,
                "image_file" => $this->getFileFromS3(),
                "updated_at" => $this->updated_at,
                "created_at" => $this->created_at,
                "vPrice" => $this->vPrice,
                "format" => $this->pformat,
                'is_favorite' => $this->isFavorite(),
                'avg_rating' => $this->average_rating,
                // 'avg_rating' => (null !== $this->productRating) ? $this->productRating->avgRating() : 0,
                'venue_name' => $this->venuename,
                'is_available_for_venues' => ($this->vPrice != null) ? $this->isAvailableForVenue(self::$availableForVenues) : false,
                'slug' => $this->slug
            ]
        ];
    }
}
