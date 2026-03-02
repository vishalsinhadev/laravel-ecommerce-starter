<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CharMapping extends Model
{
    protected $table = 'char_mapping';
    
    protected $primaryKey = 'id';
    
    protected $fillable = [
        'source_char',
        'result_char'
    ];
}
