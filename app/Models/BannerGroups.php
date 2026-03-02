<?php
/**
 * @author Vishal Sinha <vishalsinhadev@gmail.com>
 */
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BannerGroups extends Model
{

    protected $table = 'banner_groups';

    protected $primaryKey = 'id';

    protected $fillable = [
        'group_id',
        'banner_id',
        'title',
        'description',
        'button_link',
        'button_text',
        'display_order',
        'display_time',
        'is_default'
    ];

    public function banner()
    {
        return $this->belongsTo(Banners::class, 'banner_id', 'id');
    }
}