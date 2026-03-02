<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CheckinComments extends Model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'checkincomments';

    protected $primaryKey = 'Id';

    protected $fillable = [
        'checkinid',
        'userid',
        'comment',
        'addeddate'
    ];

    public function replies()
    {
        return $this->hasMany(CommentReply::class, 'commentid', 'Id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'userid', 'Id');
    }
}