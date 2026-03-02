<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Currency extends Model
{

    protected $table = 'currency';

    public function user()
    {
        return $this->belongsTo('App\Models\User', 'currency', 'code');
    }
}
