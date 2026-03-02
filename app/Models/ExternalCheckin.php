<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExternalCheckin extends Model
{
    const STATE_PENDING = 1;

    const STATE_PROCESSING = 2;

    const STATE_DONE = 3;

    const STATE_PRODUCT_ALREADY_EXIST = 4;

    const STATE_ERROR = 5;

    const STATUS_OK = 200;

    protected $table = 'external_checkins';

    public $params;

    public $route;

    public $baseUrl;

    protected $fillable = [
        'user_id',
        'brewery',
        'rating',
        'product_name',
        'checkin_date',
        'search_string',
        'state_id',
        'logs'
    ];
}
