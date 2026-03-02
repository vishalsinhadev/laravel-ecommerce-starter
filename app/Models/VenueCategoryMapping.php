<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VenueCategoryMapping extends Model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'venue_category_mapping';

    protected $primaryKey = 'id';

    protected $fillable = [
        'category_id',
        'parent_category_id',
        'title',
        'image_file',
        'image_ico',
        'bg_image',
        'order_by_id',
        'slug',
        'is_image_optimized'
    ];
}