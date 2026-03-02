<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CheckinLike extends Model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'checkinlike';

    protected $primaryKey = 'Id';
    
    protected $fillable = [
        'checkinid',
        'userid',
        'likereaction'
    ];
}