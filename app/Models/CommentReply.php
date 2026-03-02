<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommentReply extends model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'commentreply';

    protected $primaryKey = 'Id';
    
    protected $fillable = [
        'checkinid',
        'userid',
        'commentid',
        'comment',
        'addeddate'
    ];
}