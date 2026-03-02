<?php
namespace App\Http\Resources\VenueSetting;

use Illuminate\Http\Resources\Json\JsonResource;
use App\Models\VenueHourSlot;

class VenueSettingResource extends JsonResource
{

    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'venue_id' => $this->venue_id,
            'facebook_url' => $this->facebook_url,
            'instagram_url' => $this->instagram_url,
            'twitter_url' => $this->twitter_url,
            'social_links' => is_string($this->social_links) ? json_decode($this->social_links) : $this->social_links,
            'android_app_link' => $this->android_app_link,
            'ios_app_link' => $this->ios_app_link,
            'google_tag_id' => $this->google_tag_id,
            'google_analytics_id' => $this->google_analytics_id
        ];
    }
}
