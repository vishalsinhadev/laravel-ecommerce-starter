<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Banners extends Model
{

    protected $table = 'banners';

    protected $primaryKey = 'id';

    protected $fillable = [
        'venue_id',
        'image_file',
        'category_id',
        'title',
        'is_image_optimized',
        'banner_type'
    ];

    public function venue()
    {
        return $this->belongsTo(Venue::class, 'venue_id', 'VenueId');
    }

    public function getFileFromS3()
    {
        $resize = '';
        if (isset($this->is_image_optimized)) {
            if ($this->is_image_optimized == 1) {
                $resize = 'resize/';
            }
        }
        return getBaseImageUrl("BannerSetting/$resize{$this->image_file}");
    }
}
