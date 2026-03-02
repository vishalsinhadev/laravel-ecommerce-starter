<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Http\Resources\Category\CategoryListResource;

class VenueProductGroup extends Model
{

    const CATEGORY_TYPE = 'CategoryList';

    const PRODUCT_TYPE = 'ProductList';

    const TAG_PRODUCT_LIST = 'TagProductList';

    const GROUP_EVENT = 'Event';

    const GROUP_NEWSLETTER = 'NewsLetter';

    protected $table = 'VenueProductGroups';

    protected $primaryKey = 'ProductGroupId';

    protected $fillable = [
        'VenueId',
        'ProductGroupName',
        'ProductGroupType',
        'CategoryIds',
        'ParentCategoryIds',
        'ProductListURL',
        'uri',
        'api_uri',
        'is_system',
        'is_title',
        'ParentCategoryIds'
    ];

    public function venue()
    {
        return $this->belongsTo(Venue::class, 'VenueId', 'VenueId');
    }

    public function getCategoriesList()
    {
        $ids = $this->CategoryIds;
        $ids = explode(',', $ids);
        $models = MainCategory::whereIn('MainCatId', $ids)->get();
        return CategoryListResource::collection($models);
    }

    public function getCategoriesListV2()
    {
        $ids = $this->CategoryIds;
        $ids = explode(',', $ids);
        $models = MainCategory::whereIn('MainCatId', $ids)->get();
        return $models;
        // return CategoryListResource::collection($models);
    }
}
