<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VenueCheckin extends Model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'venue_checkin';

    protected $primaryKey = 'id';

    protected $fillable = [
        'venue_id',
        'user_id',
        'rating',
        'comment',
        'image'
    ];

    public function venue()
    {
        return $this->belongsTo(Venue::class, 'VenueId', 'venue_id');
    }

    public function user()
    {
        return $this->hasOne(User::class, 'Id', 'user_id');
    }

    public function scopeAvgRating($query)
    {
        $rating = $query->where([
            'venue_id' => $this->venue_id
        ])->avg('rating');
        return round($rating, 2);
    }

    public function getFileFromS3()
    {
        if ($this->image == null) {
            return null;
        }
        return getBaseImageUrl("VenueCheckin/{$this->venue_id}/{$this->image}");
    }

    public function getAvgRating()
    {
        return self::where([
            'venue_id' => $this->venue_id,
            'user_id' => $this->user_id
        ])->avg('rating');
    }
}