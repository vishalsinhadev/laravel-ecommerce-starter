<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Producer extends Model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'producer';

    protected $primaryKey = 'Id';

    protected $fillable = [
        'name',
        'producertype',
        'address1',
        'address2',
        'city',
        'country',
        'state',
        'type',
        'zip'
    ];
}