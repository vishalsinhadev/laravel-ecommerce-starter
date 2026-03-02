<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RecommendProduct extends Model
{

    public $timestamps = false;

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'recommendproduct';

    protected $primaryKey = 'RId';

    protected $fillable = [
        'userId',
        'ProductId',
        'RecommendDate'
    ];
    public function product()
    {
        return $this->hasOne(Product::class, 'ProductId', 'ProductId');
    }
}
