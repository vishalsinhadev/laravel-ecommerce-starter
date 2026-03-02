<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RecentSearch extends Model
{
    protected $table = 'recentsearch';
    
    protected $primaryKey = 'Id';
    
    protected $fillable = [
        'UserId',
        'SearchText'
    ];
}
