<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegionMapping extends Model
{

    protected $table = 'region_mapping';

    protected $primaryKey = 'id';

    protected $fillable = [
        'state',
        'region'
    ];
}
