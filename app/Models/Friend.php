<?php
namespace App\Models;

use App\Http\Traits\SearchableTrait;
use Illuminate\Database\Eloquent\Model;

class Friend extends Model
{

    const STATE_PENDING = 0;

    const STATE_ACCEPT = 1;

    const STATE_REJECT = 2;

    const STATE_REMOVE = 3;

    use SearchableTrait;

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'friends';

    protected $primaryKey = 'id';

    // protected $keyType = 'char';
    protected $fillable = [
        'user_id',
        'friend_id',
        'state_id'
    ];

    protected $searchable = [
        /**
         * Columns and their priority in search results.
         * Columns with higher values are more important.
         * Columns with equal values have equal importance.
         *
         * @var array
         */
        'columns' => [
            'users.name' => 10,
            'users.FirstName' => 10,
            'users.LastName' => 10,
            'users.email' => 10
        ],
        'joins' => [
            'users' => [
                'friends.friend_id',
                'users.id'
            ]
        ]
    ];

    public function friend()
    {
        return $this->hasOne(User::class, 'id', 'friend_id');
    }

    public function user()
    {
        return $this->hasOne(User::class, 'id', 'user_id');
    }
}