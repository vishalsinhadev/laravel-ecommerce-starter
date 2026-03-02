<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserSearch extends Model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'recentsearch';

    protected $primaryKey = 'Id';

    public function user()
    {
        return $this->belongsTo('user', 'UserId', 'UserId');
    }
}