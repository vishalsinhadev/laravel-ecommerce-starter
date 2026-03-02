<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CardOrder extends Model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'card_orders';

    protected $primaryKey = 'id';

    protected $fillable = [
        'user_id',
        'card_id',
        'title',
        'amount',
        'image_file',
        'to_email',
        'redeem_code',
        'state_id'
    ];

    public function user()
    {
        return $this->hasOne(User::class, 'id', 'user_id');
    }

    public function card()
    {
        return $this->hasOne(Cards::class, 'id', 'card_id');
    }
}