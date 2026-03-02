<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TagProduct extends Model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'tag_products';

    protected $primaryKey = 'id';

    protected $fillable = [
        'tag_id',
        'product_id'
    ];

    public function tag()
    {
        return $this->hasOne(Tag::class, 'id', 'tag_id');
    }

    public function product()
    {
        return $this->hasOne(Product::class, 'ProductId', 'product_id');
    }
}