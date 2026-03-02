<?php
namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ProductNewlyResource extends JsonResource
{

    public static $acceptKeys = [];

    public static $removeKeys = [];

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
        $data = [
            "id" => $this->id,
            "ProductId" => $this->ProductId,
            "Name" => (request('venue_id') && ($this->vpname != null)) ? $this->vpname : $this->Name,
            'venuename' => $this->venuename,
            "producervenueid" => $this->producervenueid,
            "maincatid" => $this->maincatid,
            "category" => ($this->catname != null) ? html_entity_decode("$this->eccatname - $this->catname") : html_entity_decode($this->eccatname),
            "subcategory" => '.',
            'Producttype' => getProductType($this->maincatid),
//             "ProductLogo" => $this->ProductLogo,
            "ProductLogo" => (isset($this->is_image_optimized) && ($this->is_image_optimized == 1)) ? "resize/$this->ProductLogo" : "$this->ProductLogo",
            
            "fullProductLogo" => $this->getFileFromS3(),
            "productprice" => $this->vPrice,
            "productformat" => $this->pformat,
            'isFavorite' => ($this->isFav != null),
            'prating' => $this->average_rating,
            "noWebSales" => $this->noWebSales,
            "isShowNewBadge" => $this->isNewProduct(),
            'slug' => $this->slug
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
