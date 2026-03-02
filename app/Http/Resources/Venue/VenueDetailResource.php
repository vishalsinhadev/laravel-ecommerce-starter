<?php
namespace App\Http\Resources\Venue;

use Illuminate\Http\Resources\Json\JsonResource;

class VenueDetailResource extends JsonResource
{

    static public $acceptKeys = [];
    
    static public $removeKeys = [];

    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array
     */
    public function toArray($request)
    {
        $data = [
            "VenueId" => $this->VenueId,
            "Name" => $this->Name,
            "venuetype" => $this->venuetype,
            'is_favorite' => $this->isFavorite(),
            'avg_rating' => $this->average_rating,
            "image_file" => $this->getFileFromS3(),
            "Address1" => $this->Address1,
            "Address2" => $this->Address2,
            "City" => $this->City,
            "State" => $this->State,
            "Country" => $this->Country,
            "Zip" => $this->Zip,
            "Phone" => $this->Phone,
            "Address1" => $this->Address1,
            "Description" => $this->Description,
            "website" => $this->website,
            "fblink" => $this->fblink,
            "twlink" => $this->twlink,
            "paymentexp" => $this->paymentexp,
            "address" => $this->getFullAddress(),
            "min_delivery_amount" => $this->mindeliveryamount,
            "delivery_fees" => $this->deliveryfees,
            "delivery_fees_type" => $this->deliveryfeestype,
            "min_ship_amount" => $this->minshipamount,
            "shipping_fees" => $this->shippingfees,
            "shipping_fees_type" => $this->shippingfeestype,
            "totalcheckin" => $this->venueCheckin()->count(),
            "uniquecheckin" => $this->venueCheckin()
                ->distinct()
                ->count('UserId'),
            "venuenotification" => $this->notificationType,
            "venuehours" => $this->getVenuehours(),
            "uniquepatron" => $this->getUniquePatron(),
            "countvenueproduct" => $this->venueProduct()->count(),
            "base_url" => $this->base_url
        ];
        if (count(static::$removeKeys) != 0) {
            return array_except($data, static::$removeKeys);
        }
        if(count(static::$acceptKeys) != 0){
            return array_fetch($data, static::$acceptKeys);
        }
        return $data;
    }
}
