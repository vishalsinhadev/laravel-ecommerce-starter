<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderTransactionHistory extends Model
{

    protected $table = 'order_transaction_history';

    protected $primaryKey = 'id';

    protected $fillable = [
        'order_id',
        'transaction_type',
        'approval_code',
        'result_message',
        'transaction_Id',
        // 'request_payload',
        // 'response'
    ];
}
