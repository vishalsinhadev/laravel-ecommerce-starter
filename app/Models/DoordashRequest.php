<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DoordashRequest extends Model
{

    const STATUS_CREATED = 1;
    const STATUS_CANCEL = 2;

    const TYPE_CREATE = 1;
    const TYPE_CANCEL = 2;
    const TYPE_QUOTE = 3;

    protected $table = 'doordash_request';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'venue_id',
        'user_id',
        'order_id',
        'status',
        'response',
        'type_id',
        'external_delivery_id'
    ];
}
