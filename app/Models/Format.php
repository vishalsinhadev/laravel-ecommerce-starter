<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Format extends Model
{
    protected $table = 'format';
    
    protected $primaryKey = 'id';
    
    protected $fillable = [
        'incomingFormat',
        'format'
    ];
}
