<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CardUser extends Model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'card_user';

    protected $primaryKey = 'id';
    
    protected $fillable = [
        'card_order_id',
        'user_id',
        'amount',
        'state_id'
    ];
    
    public function cardOrder()
    {
        return $this->hasOne(CardOrder::class, 'id', 'card_order_id');
    }
}