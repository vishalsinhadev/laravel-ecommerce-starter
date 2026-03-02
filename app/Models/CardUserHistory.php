<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CardUserHistory extends Model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'card_user_history';

    protected $primaryKey = 'id';
    
    protected $fillable = [
        'card_user_id',
        'balance_amount',
        'amount',
        'comment',
        'state_id',
        'user_id'
    ];
    
    public function cardUser()
    {
        return $this->hasOne(CardUser::class, 'id', 'card_user_id');
    }
}