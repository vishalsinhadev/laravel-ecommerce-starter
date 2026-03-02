<?php
namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class VenueResource extends JsonResource
{

    public static $acceptKeys = [];

    public static $removeKeys = [];

    public static $userLat = false;

    public static $userLng = false;

    public static $distance = false;

    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array
     */
    public function toArray($request)
    {
        $deliveryFees = $this->getDeliveryAmount();
        $data = [
            "VenueId" => $this->VenueId,
            "Name" => $this->Name,
            "VenueLogo" => '', // $this->getVenueImageUrl(),
            'is_favorite' => $this->isFavorite(),
            'avg_rating' => (null != $this->venueRating) ? $this->venueRating->avgRating() : 0,
            "image_file" => $this->getFileFromS3(),
            "phone_number" => $this->Phone,
            "address" => trim($this->getFullAddress()),
            // "min_delivery_amount" => $this->mindeliveryamount,
            // "delivery_fees" => $this->deliveryfees,
            // "delivery_fees_type" => $this->deliveryfeestype,

            "min_delivery_amount" => $deliveryFees['min_delivery_amount'],
            "delivery_fees" => $deliveryFees['fees'],
            "delivery_fees_type" => $deliveryFees['fee_type'],

            "minpickupamount" => $this->minpickupamount,
            "pickupfeestype" => $this->pickupfeestype,
            "pickupfees" => $this->pickupfees,

            "min_ship_amount" => $this->minshipamount,
            "shipping_fees" => $this->shippingfees,
            "shipping_fees_type" => $this->shippingfeestype,

            "venuetype" => $this->venuetype,
            "Address1" => $this->Address1,
            "Address2" => $this->Address2,
            "City" => $this->City,
            "State" => $this->State,
            "Country" => $this->Country,
            "distance" => (static::$distance === true) ? getCalculatedDistance($this->latitude, $this->longitude, static::$userLat, static::$userLng) : '',
            "Description" => $this->Description,
            'latitude' => $this->latitude,
            "longitude" => $this->longitude,
            "tax_fees_type" => $this->tax_fees_type,
            "tax_fees_value" => $this->tax_fees_value,
            "venue_current_time" => getDateTimeByTimeZone(date('Y-m-d H:i:s'), $this->timeZone),
            "is_available_for_claim" => $this->isAvailableForClaim(), // $this->stripe_account_id == null,
            "child_venue" => ($this->childVenue != null) && (request('venue_id', null) != null) ? self::collection($this->childVenue) : []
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
