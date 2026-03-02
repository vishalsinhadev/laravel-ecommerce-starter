<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VenueProductCategory extends Model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'venue_product_categories';

    protected $primaryKey = 'id';

    protected $fillable = [
        'venue_id',
        'product_id',
        'category_id',
        'state_id'
    ];
}