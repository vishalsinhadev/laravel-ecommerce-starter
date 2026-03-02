<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UsState extends Model
{

    protected $table = 'us_states';

    protected $primaryKey = 'id';

    protected $fillable = [
        'code',
        'title'
    ];
}
