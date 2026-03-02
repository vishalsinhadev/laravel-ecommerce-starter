<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductSearchString extends Model
{

    protected $table = 'product_search_string';

    protected $primaryKey = 'id';

    protected $fillable = [
        'product_id',
        'search_string'
    ];

    static public function createOrUpdate($pId, $searchString)
    {
        $model = self::where([
            'product_id' => $pId,
            'search_string' => $searchString
        ])->first();
        if ($model == null) {
            $model = new self();
            $model->product_id = $pId;
            $model->search_string = $searchString;
            $model->save();
        }
        return $model;
    }
}