<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VenueProductCustomization extends Model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'venue_product_customization';

    protected $primaryKey = 'id';

    protected $fillable = [
        'venue_id',
        'product_id',
        'slug',
        'name',
        'logo',
        'description',
        'state_id'
    ];
}