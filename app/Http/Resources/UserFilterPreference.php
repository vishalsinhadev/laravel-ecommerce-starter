<?php
namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class UserFilterPreference extends JsonResource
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
        if (is_null($this->resource)) {
            return [];
        }
        $data = [
            "id" => $this->id,
            "user_id" => $this->user_id,
            "device_token" => $this->device_token,
            "venue_id" => $this->venue_id,
            "venue_id_integer" => $this->venue->venue_id_integer ?? null,
            "venue_name" => $this->venue->Name ?? null,
            "base_url" => $this->venue->base_url ?? null,
            "venue_address" => $this->venue != null ? $this->venue->getFullAddress() : null,
            "venue_logo" => $this->venue != null ? $this->venue->getFileFromS3() : null,
            "address" => $this->address,
            "state" => $this->state,
            "country" => $this->country,
            "lat" => $this->lat,
            "lng" => $this->lng,
            "radius" => $this->radius,
            "contact_number" => $this->venueAdmin->contact_no ?? null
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
