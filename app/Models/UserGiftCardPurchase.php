<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserGiftCardPurchase extends Model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'user_gift_card_purchase';

    protected $primaryKey = 'id';
    
    protected $fillable = [
        'user_id',
        'gift_card_number',
        'amount',
        'order_id',
        'to_email',
        'message',
        'from_name',
        'image_file',
        'state_id',
        'gift_card_id'
    ];
    
    public function user()
    {
        return $this->hasOne(User::class, 'id', 'user_id');
    }
    
    public function getFileFromS3()
    {
        if ($this->image_file == null) {
            return null;
        }
        return getBaseImageUrl( "Cards/{$this->image_file}" );
    }
    static public function getImageFile($fileName = null)
    {
        if ($fileName == null) {
            return null;
        }
        return getBaseImageUrl("Cards/{$fileName}");
    }
}