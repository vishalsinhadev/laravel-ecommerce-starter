<?php
namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ProductFilterResourceNew extends JsonResource
{
    static public $venueIds = [];
    
    static public $availableForVenues = [];
    
    static public $formatList = true;
    
    static public $indexNumber = 0;
    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array
     */
    public function toArray($request, $index = 0)
    {
        return [
            'data' => [
                "id" => $this->id,
                "ProductId" => $this->ProductId,
                "Name" => $this->Name,
                "producervenueid" => $this->producervenueid,
                "maincatid" => $this->maincatid,
                "catid" => $this->catid,
                "category_name" => ($this->catname != null) ? html_entity_decode("$this->eccatname - $this->catname") : html_entity_decode($this->eccatname),
                //"category_name" => $this->getProductCategoryName($this->ProductId),// $this->getCategory->MainCatName ?? null,
                "sub_category_name" => '.',//isset($this->getSubCategory->MainCatName) ? ' - ' . $this->getSubCategory->MainCatName : null,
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
                //"format" => $this->venueProduct ? $this->venueProduct->getFormat->format : '',
                'is_favorite' => ($this->isFav != null) ? 1 : 0,
                'avg_rating' => $this->average_rating,
                'venue_name' => $this->venuename,
                //'format_list' => $this->productformat,
//                 'format_list' => (self::$formatList == true) ? $this->availableProductFormat(self::$venueIds) : [],
                'is_available_for_venues' => $this->isAvailableForVenue(self::$availableForVenues),
                'index' => ($this->page - 1) * $this->per_page + 1,
                'key' => $this->key,
                'slug' => $this->slug
            ],
            //'last_page' => $this->collection($resource)total()
            // 'total' => $this->total(),
            // 'count' => $this->count(),
            // 'per_page' => $this->perPage(),
            // 'current_page' => $this->currentPage()
        ];
    }
}
