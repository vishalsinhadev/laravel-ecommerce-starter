<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserGiftCardBalance extends Model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'user_gift_card_balance';

    protected $primaryKey = 'id';

    protected $fillable = [
        'user_id',
        'balance'
    ];

    public function user()
    {
        return $this->hasOne(User::class, 'id', 'user_id');
    }

    static public function handleOrderAmount($giftCardAmount, $userId)
    {
        $amountAvailable = self::where([
            'user_id' => $userId
        ])->first();
        if ($amountAvailable != null) {
            if ($giftCardAmount < $amountAvailable->balance) {
                $newAmount = $amountAvailable->balance - $giftCardAmount;
                $amountAvailable->update([
                    'balance' => $newAmount
                ]);
                return true;
            } else {
                throw new \Exception("Requested Amount is not available");
            }
        } else {
            throw new \Exception("No Amount available");
        }
    }

    static public function handleBalance($userId, $amount, $operation = 'add')
    {
        $userBalance = UserGiftCardBalance::where([
            'user_id' => $userId
        ])->first();
        if ($userBalance == null) {
            UserGiftCardBalance::create([
                'user_id' => $userId,
                'balance' => $amount
            ]);
        } else {
            if ($operation == 'add') {
                $newBalance = $userBalance->balance + $amount;
            } else {
                $newBalance = $userBalance->balance - $amount;
            }

            $userBalance->update([
                'balance' => $newBalance
            ]);
        }
    }
}