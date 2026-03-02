<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreEnquiry extends Model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'store_enquiry';

    protected $primaryKey = 'id';

    protected $fillable = [
        'name',
        'email',
        'phone_no',
        'store_name',
        'address',
        'store_type',
        'about'
    ];
}