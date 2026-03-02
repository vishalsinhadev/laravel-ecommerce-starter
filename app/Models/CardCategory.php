<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CardCategory extends Model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'card_category';

    protected $primaryKey = 'id';
    
    protected $fillable = [
        'title',
        'description'
    ];
}