<?php
namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ProductCartResource extends JsonResource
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
                "Description" => (request('venue_id') && ($this->vpdescription != null)) ? $this->vpdescription : $this->Description,
                "producervenueid" => $this->producervenueid,
                "maincatid" => $this->maincatid,
                "catid" => $this->catid,
                "category_name" => ($this->catname != null) ? html_entity_decode("$this->eccatname - $this->catname") : html_entity_decode($this->eccatname),
                "sub_category_name" => '.',
                "Region" => $this->Region,
                "ABV" => $this->ABV,
                "ibu" => $this->ibu,
                "SKU" => $this->SKU,
                "ProductLogo" => $this->ProductLogo,
                "image_file" => $this->getFileFromS3(),
                "vPrice" => $this->vPrice,
                "format" => (isset($this->pformat) ? $this->pformat : $this->venueProduct) ? $this->venueProduct->getFormat->format : '',
                'venue_name' => $this->venuename,
                'format_list' => (self::$formatList == true) ? $this->availableProductFormat(self::$venueIds) : [],
                'is_available_for_venues' => $this->isAvailableForVenue(self::$availableForVenues),
                'avg_rating' => number_format($this->average_rating, 2),
                'myrating' => $this->getMyRating(),
                'category_chain' => $this->getCategoryChain($this->maincatid, $this->catid),
                'category_slug' => $this->category_slug,
                'isFavorite' => ($this->isFav != null) ? 1 : 0,
                'slug' => $this->slug
            ]
        ];
    }
}
