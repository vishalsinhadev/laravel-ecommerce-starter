<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FoodProduct extends Model
{

    protected $table = 'food_product_pair';

    protected $fillable = [
        'product_id',
        'food_id'
    ];

    public function food()
    {
        return $this->belongsTo(Food::class, 'food_id', 'id');
    }
}
