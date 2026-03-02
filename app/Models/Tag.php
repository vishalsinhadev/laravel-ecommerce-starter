<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tag extends Model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'tags';

    protected $primaryKey = 'id';

    protected $fillable = [
        'venue_id',
        'title'
    ];

    public function venue()
    {
        return $this->hasOne(Venue::class, 'VenueId', 'venue_id');
    }
    public function tagProduct()
    {
        return $this->hasMany(TagProduct::class, 'tag_id', 'id');
    }
}