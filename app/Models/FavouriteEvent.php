<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FavouriteEvent extends Model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'favoriteevent';

    protected $primaryKey = 'FavEventId';
}