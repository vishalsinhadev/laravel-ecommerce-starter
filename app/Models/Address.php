<?php
/**
 * @author Vishal Sinha <vishalsinhadev@gmail.com>
 */
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Address extends Model
{

    //
    protected $table = 'address';

    protected $fillable = [
        'title',
        'lat',
        'lng'
    ];
}
