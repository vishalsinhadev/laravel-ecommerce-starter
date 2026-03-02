<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductRating extends model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'productrating';

    protected $primaryKey = 'Id';

    protected $fillable = [
        'ProductId',
        'UserId',
        'Rating',
        'userlat',
        'userlong'
    ];
    public function scopeAvgRating($query){
        return $query->where(['ProductId' => $this->ProductId])->avg('Rating');
    }
}