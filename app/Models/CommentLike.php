<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommentLike extends model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'commentlike';

    protected $primaryKey = 'Id';
}