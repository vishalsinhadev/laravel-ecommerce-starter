<?php
namespace App\Models;

use App\Http\Traits\SearchableTrait;
use Illuminate\Database\Eloquent\Model;

class GroupMember extends Model
{

    const ADMIN_USER = 1;

    const NON_ADMIN_USER = 0;

    const STATE_ACTIVE = 0;

    const STATE_REMOVE = 1;

    use SearchableTrait;

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'group_members';

    protected $primaryKey = 'id';

    protected $fillable = [
        'group_id',
        'user_id',
        'state_id',
        'added_by_id',
        'is_admin'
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
            'user_id' => 10
        ]
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'Id');
    }

    public function addedBy()
    {
        return $this->belongsTo(User::class, 'added_by_id', 'Id');
    }

    public function group()
    {
        return $this->belongsTo(Group::class, 'group_id', 'id');
    }
}