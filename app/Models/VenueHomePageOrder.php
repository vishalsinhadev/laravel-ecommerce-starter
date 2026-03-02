<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VenueHomePageOrder extends Model
{

    const GROUP_PRODUCT = 'ProductGroup';

    const GROUP_BANNER = 'Banner';
    
    const GROUP_EVENT = 'Event';
    
    const GROUP_NEWSLETTER = 'Newsletter';

    protected $table = 'VenueHomePageOrder';

    protected $primaryKey = 'Id';

    protected $fillable = [
        'VenueId',
        'OrderNumber',
        'GroupType',
        'ProductGroupId',
        'BannerId',
        'noTitle'
    ];

    public function venue()
    {
        return $this->belongsTo(Venue::class, 'VenueId', 'VenueId');
    }

    public function banner()
    {
        return $this->hasMany(BannerGroups::class, 'group_id', 'BannerId');
    }

    public function productGroup()
    {
        return $this->belongsTo(VenueProductGroup::class, 'ProductGroupId', 'ProductGroupId');
    }
}
