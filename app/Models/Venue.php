<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Webpatser\Uuid\Uuid;
use App\Helper\FileHelper;
use App\Http\Traits\SearchableTrait;
use Illuminate\Support\Facades\DB;

class Venue extends Model
{
    use SearchableTrait;

    const IS_ACTIVE_YES = 1;

    const IS_ACTIVE_NO = 0;

    const IS_VERIFIED_YES = 1;

    const IS_VERIFIED_NO = 0;

    const PAYMENT_STRIPE = 1;

    const PAYMENT_HEARTLAND = 2;

    const PAYMENT_ELAVON = 3;
    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'venue';

    protected $primaryKey = 'venue_id_integer';

    // protected $keyType = 'char';
    protected $fillable = [
        'Name',
        'venuetype',
        'venuesubtype',
        'Description',
        'Phone',
        'Address1',
        'Address2',
        'City',
        'State',
        'Country',
        'Zip',
        'VenueLogo',
        'favicon',
        'latitude',
        'longitude',
        'deliverradiusinmiles',
        'shiptostates',
        'pickradiusinmiles',
        'website',
        'paymentexp',
        'fblink',
        'twlink',
        'minpickupamount',
        'pickupfeestype',
        'pickupfees',
        'deliveryfeestype',
        'deliveryfees',
        'shippingfeestype',
        'shippingfees',
        'mindeliveryamount',
        'minshipamount',
        'wawedeliveryfeesabove',
        'waveshippingfeesabove',
        'VenueId',
        'venue_id_integer',
        'base_url',
        'tax_fees_type',
        'tax_fees_value',
        'is_verified',
        'stripe_account_id',
        'parent_venue_id',
        'token',
        'payment_type'
    ];

    protected $searchable = [
        /**
         * Columns and their priority in search results.
         * Columns with higher values are more important.
         * Columns with equal values have equal importance.
         *
         * @var array
         */
        'columns' => [
            'Name' => 10
        ]
    ];

    public function childVenue()
    {
        return $this->hasMany(self::class, 'parent_venue_id', 'VenueId');
    }

    static public function getStateList($country, $store = 0)
    {
        $data = [];
        if ($store == 1) {
            $states = DB::table('venue')->distinct('State')
                ->select([
                    'State'
                ])
                ->whereNotNull('State')
                ->where([
                    'Country' => $country
                ])
                ->where([
                    'venuetype' => 'Package Store'
                ])
                ->orderBy('State', 'ASC')
                ->get();
        } else {
            $states = DB::table('venue')->distinct('State')
                ->select([
                    'State'
                ])
                ->whereNotNull('State')
                ->where([
                    'Country' => $country
                ])
                ->orderBy('State', 'ASC')
                ->get();
        }

        if ($states != null) {
            foreach ($states as $state) {
                $data[] = html_entity_decode($state->State);
            }
        }
        return $data;
    }

    static public function getCityList($state)
    {
        $data = [];
        $cities = DB::table('venue')->distinct('City')
            ->select([
                'City'
            ])
            ->whereNotNull('City')
            ->where([
                'State' => $state
            ])
            ->orderBy('City', 'ASC')
            ->get();
        if ($cities != null) {
            foreach ($cities as $city) {
                $data[] = html_entity_decode($city->City);
            }
        }
        return $data;
    }

    public function venueCheckin()
    {
        return $this->hasMany(Checkin::class, 'purchasevenueid', 'VenueId')->orWhere([
            'nearvenueid' => $this->VenueId
        ]);
    }

    public function venueCheckinByVenue()
    {
        return $this->hasMany(VenueCheckin::class, 'venue_id', 'VenueId');
    }

    public function venueSetting()
    {
        return $this->hasOne(VenueSetting::class, 'venue_id', 'VenueId');
    }

    // public function productRating()
    // {
    // return $this->hasOne(VenueRating::class, 'VenueId', 'VenueId');
    // }
    public function venueProduct()
    {
        return $this->hasOne(VenueProduct::class, 'VenueId', 'VenueId');
    }

    public function venueListing()
    {
        return $this->hasOne(VenueListing::class, 'venue_id', 'VenueId');
    }

    public function getFavorite()
    {
        return $this->hasOne(FavouriteVenue::class, 'VenueId', 'VenueId');
    }

    public function getVenueImageUrl()
    {
        return FileHelper::getFile("{$this->VenueId}/{$this->VenueLogo}");
    }

    public function getFileFromS3()
    {
        if ($this->VenueLogo != null) {
            return getBaseImageUrl("Venue/{$this->VenueId}/{$this->VenueLogo}");
        }
        return ''; // asset('/assets/images/venue-default.png');
    }

    public function getFaviconFileFromS3()
    {
        if ($this->favicon != null) {
            return getBaseImageUrl("Venue/{$this->VenueId}/{$this->favicon}");
        }
        return '';
    }

    static public function getVenueLogoImage($model)
    {
        return getBaseImageUrl("Venue/{$model->VenueId}/{$model->VenueLogo}");
    }

    public function uploadFileToS3($fileName, $file)
    {
        return FileHelper::uploadFileToS3($fileName, $file);
    }

    static public function getNearestVenues($lat, $lng, $distance, $sortBy = 'distancelow', $column = 'VenueId', $request = null)
    {
        $order = 'ASC';
        if ($sortBy == 'distancehigh') {
            $order = 'DESC';
        }
        $model = Venue::select(DB::raw(" {$column} , (((acos(sin((" . $lat . "*pi()/180)) * sin((`latitude`*pi()/180))+cos((" . $lat . "*pi()/180)) * cos((`latitude`*pi()/180)) * cos(((" . $lng . " - `longitude`)*pi()/180))))*180/pi())*60*1.1515)  as distance"))->having('distance', '<=', "$distance")->where([
            'is_active' => Venue::IS_ACTIVE_YES
        ]);
        if ($request !== null) {
            if ($request->get('venue_type', null) != null) {
                $venueType = $request->get('venue_type');
                $model->where('venuetype', $venueType);
            }
            if (!$request->has('sortby')) {
                $model->orderBy('distance', $order);
            }
        } else {
            $model->orderBy('distance', $order);
        }
        if (($sortBy == 'distancelow') || ($sortBy == 'distancehigh')) {
            $model->orderBy('distance', $order);
        }
        return $model->pluck($column);
    }

    public function getFullAddress()
    {
        return "{$this->Address1} {$this->Address2} {$this->City} {$this->State} {$this->Country}";
    }

    public function venueRating()
    {
        return $this->hasOne(VenueCheckin::class, 'venue_id', 'VenueId');
    }

    public function isFavorite()
    {
        $userId = getLoggedInUserId();
        if ($userId != null) {
            return $this->getFavorite()
                ->where([
                    'UserId' => $userId
                ])
                ->first();
        }
        return null;
    }

    public function getVenuehoursWithoutFormat()
    {
        $venueid = $this->VenueId;
        $venuehours = DB::table('venuehours')->where('venueid', '=', $venueid)
            ->where('venuetimings', '=', 'pickup')
            ->get();

        $venuehoursfinal = [];

        foreach ($venuehours as $venuehour) {
            $venuehoursarray = [];
            $venuehoursarray['dayname'] = $venuehour->dayname;
            $venuehoursarray['isclosed'] = $venuehour->isclosed;
            $venuehoursarray['opentimehours'] = $venuehour->opentimehours;
            $venuehoursarray['opentimemins'] = $venuehour->opentimemins;
            $venuehoursarray['closedtimehours'] = $venuehour->closedtimehours;
            $venuehoursarray['closedtimemins'] = $venuehour->closedtimemins;
            $venuehoursarray['venuetimings'] = $venuehour->venuetimings;
            $venuehoursarray['venueid'] = $venuehour->venueid;
            array_push($venuehoursfinal, $venuehoursarray);
        }
        return $venuehoursfinal;
    }

    public function getVenuehours()
    {
        $venueid = $this->VenueId;
        $venuehours = DB::table('venuehours')->where('venueid', '=', $venueid)
            ->where('venuetimings', '=', 'pickup')
            ->get();

        $venuehoursfinal = [];

        foreach ($venuehours as $venuehour) {
            $venuehoursarray = [];
            $venuehoursarray['dayname'] = $venuehour->dayname;
            $venuehoursarray['isclosed'] = $venuehour->isclosed;
            if ($venuehour->isclosed == 0) {
                $mins = ($venuehour->opentimemins == 0) ? '00' : $venuehour->opentimemins;
                $openTime = $venuehour->opentimehours . ':' . $mins . ':00';
                $openTime = date('h:i A', strtotime($openTime));
                $venuehoursarray['opentime'] = $openTime;
                $closemins = ($venuehour->closedtimemins == 0) ? '00' : $venuehour->closedtimemins;
                $closeTime = $venuehour->closedtimehours . ':' . $closemins . ':00';
                $closeTime = date('h:i A', strtotime($closeTime));
                $venuehoursarray['closedtime'] = $closeTime;
            }
            $venuehoursarray['venueid'] = $venuehour->venueid;
            array_push($venuehoursfinal, $venuehoursarray);
        }
        return $venuehoursfinal;
    }

    public function getUniquePatron()
    {
        $venueid = $this->VenueId;
        $uniquepatron = Checkin::select(DB::raw('*, count(*) as abc'))->where('purchasevenueid', '=', $venueid)
            ->orwhere('nearvenueid', '=', $venueid)
            ->orderBy('abc', 'desc')
            ->groupBy('UserId')
            ->get();

        $uniquepatronfinal = array();
        if ($uniquepatron) {
            foreach ($uniquepatron as $uniquepatrondata) {
                $uniquepatronarray = array();
                $uniquepatronarray['userid'] = $uniquepatrondata->UserId;
                $fuserdata = User::where('Id', '=', $uniquepatrondata->UserId)->first();
                $fusername = $fuserdata['FirstName'] . ' ' . $fuserdata['LastName'];
                $fuserpic = $fuserdata['ProfilePic'];

                $uniquepatronarray['fusername'] = $fusername;
                $uniquepatronarray['fuserpic'] = $fuserpic;
                array_push($uniquepatronfinal, $uniquepatronarray);
            }
        }
        return $uniquepatronfinal;
    }

    public function isAvailableForClaim()
    {
        $venueid = $this->VenueId;
        $bizUser = BizUsers::where([
            'venueid' => $venueid
        ])->first();
        if ($bizUser == null) {
            return true;
        }
        return false;
    }

    public function getDeliveryAmount()
    {
        $data = [
            'fees' => 0,
            'fee_type' => 0,
            'min_delivery_amount' => 0
        ];
        $type = request()->get('type');
        $userLat = request()->get('userlat');
        $userLong = request()->get('userlong');
        $venueLat = $this->latitude;
        $venueLong = $this->longitude;
        if ($type == 'delivery') {
            $distance = getCalculatedDistance($userLat, $userLong, $venueLat, $venueLong);
            if ($distance == '0.00') {
                $distance = 1;
            }

            $deliveryZone = VenueDeliveryZones::where([
                'venue_id' => $this->VenueId
            ])->where('radius_from', '<', $distance)
                ->where('radius_to', '>=', $distance)
                ->first();

            if ($deliveryZone != null) {
                $data = [
                    'fees' => $deliveryZone->fees,
                    'fee_type' => $deliveryZone->fee_type,
                    'min_delivery_amount' => $deliveryZone->min_delivery_amount
                ];
            }
        }
        return $data;
    }

    public function distance($lat1, $lon1, $lat2, $lon2, $unit = 'K')
    {
        if (($lat1 == $lat2) && ($lon1 == $lon2)) {
            return 0;
        } else {
            $theta = $lon1 - $lon2;
            $dist = sin(deg2rad($lat1)) * sin(deg2rad($lat2)) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * cos(deg2rad($theta));
            $dist = acos($dist);
            $dist = rad2deg($dist);
            $miles = $dist * 60 * 1.1515;
            $unit = strtoupper($unit);

            if ($unit == "K") {
                return ($miles * 1.609344);
            } else if ($unit == "N") {
                return ($miles * 0.8684);
            } else {
                return $miles;
            }
        }
    }

    public function isPickup()
    {
        return VenueHour::Where([
            'venuetimings' => 'pickup',
            'venueid' => $this->VenueId
        ])->first() && true;
    }

    public function isDelivery()
    {
        return VenueHour::Where([
            'venuetimings' => 'delivery',
            'venueid' => $this->VenueId
        ])->first() && true;
    }
}
