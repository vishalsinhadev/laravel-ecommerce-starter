<?php

namespace App\Models;

use App\Http\Resources\DoordashStatusResource;
use Illuminate\Database\Eloquent\Model;

class OrderTracking extends Model
{

    protected $table = 'order_tracking';

    protected $primaryKey = 'Id';

    protected $fillable = [
        'order_id',
        'venue_id',
        'order_action',
        'biz_user_id',
        'action_taken_from'
    ];

    static public function createOrderTracking($params = [])
    {
        $model = OrderTracking::where([
            'order_id' => $params['order_id'],
            'venue_id' => $params['venue_id'],
            'order_action' => $params['order_action'],
            'biz_user_id' => $params['biz_user_id'] ?? null,
            'action_taken_from' => $params['action_taken_from']
        ])->first();
        if (($model == false) || ($model == null)) {
            $model = new OrderTracking();
        }
        foreach ($params as $key => $param) {
            $model->{$key} = $param;
        }
        $model->save();
    }
    public function getChildStatus()
    {
        // return [];
        $results = DoordashStatus::where(['order_tracking_id' => $this->id])->get();
        return DoordashStatusResource::collection($results);
    }
    public function getBizUser()
    {
        return $this->hasOne(User::class, 'id', 'biz_user_id');
    }
    public function getEventDetailTemplate()
    {
        if ($this->biz_user_id != null) {
            $template = '{biz_user_name} changed status to {status} via {from}';
            return str_replace([
                '{biz_user_name}',
                '{status}',
                '{from}'
            ], [
                $this->getBizUser->name,
                $this->order_action,
                $this->action_taken_from
            ], $template);
        }
    }
}
