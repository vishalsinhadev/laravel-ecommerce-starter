<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VenueSetting extends Model
{

    protected $table = 'venue_settings';

    protected $primaryKey = 'id';

    protected $fillable = [
        'venue_id',
        'facebook_url',
        'instagram_url',
        'twitter_url',
        'social_links',
        'android_app_link',
        'ios_app_link',
        'sub_domain',
        'external_website',
        'google_tag_id',
        'google_analytics_id',
        'google_merchant_last_update',
        'hl_public_key',
        'hl_secret_api_key',
        'hl_developer_id',
        'hl_version_number',
        'elavon_config'
    ];

    public function venue()
    {
        return $this->belongsTo(Venue::class, 'venue_id', 'VenueId');
    }

    static public function createOrUpdate($venueId)
    {
        return self::create([
            'venue_id' => $venueId,
            'facebook_url' => null,
            'instagram_url' => null,
            'twitter_url' => null,
            'android_app_link' => null,
            'ios_app_link' => null,
            'google_tag_id' => null,
            'google_analytics_id' => null
        ]);
    }
}
