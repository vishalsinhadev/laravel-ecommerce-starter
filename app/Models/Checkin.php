<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Helper\FileHelper;
use Illuminate\Support\Facades\DB;
use App\Http\Traits\SearchableTrait;

class Checkin extends Model
{

    const PRIVACY_PUBLIC = 0;

    const PRIVACY_ONLY_FRIEND = 1;

    const PRIVACY_ONLY_ME = 2;

    use SearchableTrait;

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'checkin';

    protected $primaryKey = 'CheckinId';

    protected $fillable = [
        'UserId',
        'ProductId',
        'Rating',
        'nearvenueid',
        'purchasevenueid',
        'Comment',
        'FriendId',
        'userlat',
        'userlong',
        'flavourprofile',
        'servingstyle',
        'nearvenueid',
        'addeddate',
        'Image',
        'privacy'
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
            'product.Name' => 10
        ],
        'joins' => [
            'product' => [
                'checkin.ProductId',
                'product.ProductId'
            ]
        ]
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'UserId', 'Id');
    }

    public function nearvenue()
    {
        return $this->belongsTo(Venue::class, 'nearvenueid', 'VenueId');
    }

    public function purchasevenue()
    {
        return $this->belongsTo(Venue::class, 'purchasevenueid', 'VenueId');
    }

    public function comments()
    {
        return $this->hasMany(CheckinComments::class, 'checkinid', 'CheckinId');
    }

    public function like()
    {
        return $this->hasMany(CheckinLike::class, 'checkinid', 'CheckinId');
    }

    public function product()
    {
        return $this->hasOne(Product::class, 'ProductId', 'ProductId');
    }

    public function checkCheckinImageUrl()
    {
        return FileHelper::hasImage("checkin/{$this->Image}");
    }

    public function getCheckinImageUrl()
    {
        return FileHelper::getFile("checkin/{$this->Image}");
    }

    public function getFileFromS3()
    {
        if ($this->Image == null) {
            return $this->product->getFileFromS3();
        }
        return getBaseImageUrl("Checkin/{$this->Image}");
    }

    static public function getNearestCheckins($lat, $lng, $distance, $sortBy = 'distancelow')
    {
        $order = 'ASC';
        if ($sortBy == 'distancehigh') {
            $order = 'DESC';
        }
        return self::select(DB::raw("CheckinId , (((acos(sin((" . $lat . "*pi()/180)) * sin((`userlat`*pi()/180))+cos((" . $lat . "*pi()/180)) * cos((`userlat`*pi()/180)) * cos(((" . $lng . " - `userlong`)*pi()/180))))*180/pi())*60*1.1515)  as distance"))->having('distance', '<=', "$distance")
            ->orderBy('distance', $order)
            ->pluck('CheckinId');
    }

    public function getFriendArray()
    {
        $friendarray = [];
        if ($this->FriendId != null) {
            $newfriendid = explode(',', $this->FriendId);
            if (count($newfriendid) > 0) {
                foreach ($newfriendid as $newfriendiddata) {
                    $friendataarray = array();

                    $fuserdata = User::where('Id', '=', $newfriendiddata)->first();
                    $fusername = $fuserdata['FirstName'] . ' ' . $fuserdata['LastName'];
                    $fuserpic = $fuserdata['ProfilePic'];

                    $friendataarray['fusername'] = $fusername;
                    $friendataarray['fuserpic'] = $fuserpic;
                    array_push($friendarray, $friendataarray);
                }
            }
        }

        return $friendarray;
    }

    public function distance($lat1, $lon1, $lat2, $lon2, $unit)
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

    static public function deleteRelated($id)
    {
        CheckinComments::where([
            'checkinid' => $id
        ])->delete();
        CheckinLike::where([
            'checkinid' => $id
        ])->delete();
        $productImage = ProductImage::where([
            'checkin_id' => $id
        ])->first();
        if ($productImage != null) {
            $productImage->removeS3Images();
            $productImage->delete();
        }
    }

    public function getAvgRating()
    {
        return self::where([
            'ProductId' => $this->ProductId,
            'UserId' => $this->UserId
        ])->avg('rating');
    }

    public function scopeAvgRating($query)
    {
        return $query->where([
            'ProductId' => $this->ProductId
        ])->avg('rating');
    }
}
