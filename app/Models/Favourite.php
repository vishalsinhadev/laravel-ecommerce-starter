<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Favourite extends Model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'favoriteproduct';

    protected $primaryKey = 'Id';
    
    protected $fillable = [
        'ProductId',
        'UserId'
    ];
}