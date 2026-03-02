<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserGiftCardRedemption extends Model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'user_gift_card_redemption';

    protected $primaryKey = 'id';
    
    protected $fillable = [
        'gift_card_id',
        'order_id',
        'user_id',
        'gift_card_number',
        'amount',
        'purchase_user_id',
        'image_file'
    ];
    
    public function user()
    {
        return $this->hasOne(User::class, 'id', 'user_id');
    }
}