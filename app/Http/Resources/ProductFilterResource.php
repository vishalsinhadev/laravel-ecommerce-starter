<?php
namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ProductFilterResource extends JsonResource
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
        if ($this->resource == null) {
            return [];
        }
        $logo = ((request('venue_id') || (request('venueid'))) && ($this->vplogo != null)) ? $this->vplogo : $this->ProductLogo;
        $isHomePage = request()->get('homepageData');
        if ($isHomePage == 'true') {
            $data = [
                "id" => $this->id,
                "ProductId" => $this->ProductId,
                "Name" => (request('venue_id') && ($this->vpname != null)) ? $this->vpname : $this->Name,
                "producervenueid" => $this->producervenueid,
                "maincatid" => $this->maincatid,
                "catid" => $this->catid,
                "category_name" => ($this->catname != null) ? html_entity_decode("$this->eccatname - $this->catname") : html_entity_decode($this->eccatname),
                "sub_category_name" => '.',
                "Region" => $this->Region,
                "ABV" => $this->ABV,
                "Description" => $this->Description,
                "ibu" => $this->ibu,
                "SKU" => $this->SKU,
//                 "ProductLogo" => $this->ProductLogo,
                "ProductLogo" => (isset($this->is_image_optimized) && ($this->is_image_optimized == 1)) ? "resize/$logo" : "$logo",
                
                "image_file" => $this->getFileFromS3(),
                "updated_at" => $this->updated_at,
                "created_at" => $this->created_at,
                "vPrice" => $this->vPrice,
                "format" => $this->pformat,
                'is_favorite' => ($this->isFav != null) ? 1 : 0,
                'avg_rating' => $this->average_rating,
                'venue_name' => $this->venuename,
                'is_available_for_venues' => ($this->vPrice != null) ? $this->isAvailableForVenue(self::$availableForVenues) : false,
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
        $data = [
            'data' => [
                "id" => $this->id,
                "ProductId" => $this->ProductId,
                "Name" => (request('venue_id') && ($this->vpname != null)) ? $this->vpname : $this->Name,
                "producervenueid" => $this->producervenueid,
                "maincatid" => $this->maincatid,
                "catid" => $this->catid,
                "category_name" => ($this->catname != null) ? html_entity_decode("$this->eccatname - $this->catname") : html_entity_decode($this->eccatname),
                "sub_category_name" => '.',
                "Region" => $this->Region,
                "ABV" => $this->ABV,
                "Description" => $this->Description,
                "ibu" => $this->ibu,
                "SKU" => $this->SKU,
//                 "ProductLogo" => $this->ProductLogo,
                "ProductLogo" => (isset($this->is_image_optimized) && ($this->is_image_optimized == 1)) ? "resize/$logo" : "$logo",
                
                "image_file" => $this->getFileFromS3(),
                "updated_at" => $this->updated_at,
                "created_at" => $this->created_at,
                "vPrice" => $this->vPrice,
                "format" => $this->pformat,
                'is_favorite' => ($this->isFav != null) ? 1 : 0,
                'avg_rating' => $this->average_rating,
                'venue_name' => $this->venuename,
                'is_available_for_venues' => ($this->vPrice != null) ? $this->isAvailableForVenue(self::$availableForVenues) : false,
                'slug' => $this->slug
            ]
        ];
        if (count(static::$removeKeys) != 0) {
            $data['data'] = array_except($data['data'], static::$removeKeys);
        }
        if (count(static::$acceptKeys) != 0) {
            $data['data'] = array_fetch($data['data'], static::$acceptKeys);
        }
        return $data;
    }
}
