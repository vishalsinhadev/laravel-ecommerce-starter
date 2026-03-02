<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductUpcoming extends Model
{

    protected $table = 'product_upcoming';

    protected $primaryKey = 'id';

    protected $fillable = [
        'product_id',
        'venue_id',
        'format_id',
        'state_id',
        'delivery_date'
    ];
    
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id', 'ProductId');
    }

    public function venue()
    {
        return $this->belongsTo(Venue::class, 'venue_id', 'VenueId');
    }

    public function productformat()
    {
        return $this->hasMany(ProductFormat::class, 'format_id', 'pfID');
    }
}