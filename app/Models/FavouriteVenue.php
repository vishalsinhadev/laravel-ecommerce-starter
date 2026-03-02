<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FavouriteVenue extends Model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'favoritevenue';

    protected $primaryKey = 'Id';
}