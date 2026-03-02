<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BannerSetting extends Model
{

    const STATUS_PENDING = 0;

    const STATUS_APPROVE = 1;

    protected $table = 'banner_settings';

    protected $primaryKey = 'id';

    protected $fillable = [
        'venue_id',
        'title',
        'description',
        'button_link',
        'button_text',
        'display_order',
        'display_time',
        'banner_image',
        'is_default',
        'status'
    ];

    public function getFileFromS3()
    {
        return getBaseImageUrl("BannerSetting/{$this->banner_image}");
    }
}
