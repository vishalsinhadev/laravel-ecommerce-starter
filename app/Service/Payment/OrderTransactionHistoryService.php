<?php

/**
 * @author Vishal Sinha <vishalsinhadev@gmail.com>
 */

namespace App\Service\Payment;

use App\Models\OrderTransactionHistory;

class OrderTransactionHistoryService
{
    static function store($request, $orderId, $requestPayload = null)
    {
        return OrderTransactionHistory::create([
            'order_id' => $orderId,
            'transaction_type' => !empty($request['ssl_transaction_type']) ? $request['ssl_transaction_type'] : NULL,
            'approval_code' => !empty($request['ssl_approval_code']) ? $request['ssl_approval_code'] : NULL,
            'result_message' => !empty($request['ssl_result_message']) ? $request['ssl_result_message'] : NULL,
            'transaction_Id' => !empty($request['ssl_txn_id']) ? $request['ssl_txn_id'] : NULL,
            // 'request_payload' => $requestPayload,
            // 'response' => json_encode($request)
        ]);
    }
}
