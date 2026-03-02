<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class BizNotificationQueue extends Model
{

    const STATUS_PENDING = 0;

    const STATUS_SENT = 1;

    const STATUS_FAILED = 2;

    protected $table = 'biz_notification_queue';

    protected $primaryKey = 'id';

    protected $fillable = [
        'userid',
        'message',
        'title',
        'type',
        'modulename',
        'status',
        'venueid',
        'readnotification'
    ];

    static public function add($param = [])
    {
        $model = new self();
        $model->message = $param['message'];
        $model->title = $param['title'];
        $model->type = $param['type'];
        $model->modulename = $param['modulename'];
        $model->userid = $param['userid'];
        $model->venueid = $param['venueid'];
        $model->status = self::STATUS_PENDING;
        $model->save();
    }

    static public function sendPendingBizNotifications()
    {
        $models = self::whereStatus(self::STATUS_PENDING)->get();
        foreach ($models as $model) {
            try {
                $deviceTokens = BizUserDevices::getDevices($model->userid, Devices::TYPE_IOS);

                $message = $model->message;
                $title = $model->title;
                $badge = '1';
                $type = $model->type;
                $modulename = $model->modulename;
                $venueid = $model->venueid;

                try {
                    $model->notify_iphone($deviceTokens, $message, $title, $badge, $type, $modulename, $venueid);
                    $model->changeStatus(self::STATUS_SENT);
                } catch (\Exception $e) {
                    $model->changeStatus(self::STATUS_FAILED);
                    Log::info($e->getMessage());
                }
            } catch (\Exception $e) {
                $model->changeStatus(self::STATUS_FAILED);
                Log::info($e->getMessage());
            }
        }
    }

    public function changeStatus($status)
    {
        /*
         * $this->status = $status;
         * return $this->update([
         * 'status'
         * ]);
         */
        $cdate = date('Y-m-d H:i:s');
        return $this->update([
            'status' => $status,
            'lastsentime' => $cdate
        ]);
    }

    function notify_iphone($osdevic, $message, $title, $badge, $type, $modulename, $venueid)
    {
        $ff = 0;
        $ctx = stream_context_create();
        $body = array();

        $body['aps'] = array(
            'alert' => array(
                'title' => $title,
                'body' => $message,
                'type' => $type
            ),
            'type' => $type,
            'sound' => 'default',
            'category' => '',
            'modulename' => $modulename,
            'venueid' => $venueid,
            'status' => 'o'
        );

        $body['aps']['badge'] = intval($badge);
        $apple_expiry = time() + (90 * 24 * 60 * 60);
        $cwds = public_path() . "/pushcertBiz.pem";
        stream_context_set_option($ctx, 'ssl', 'local_cert', $cwds);
        $ktotals = count($osdevic);
        $loops = $ktotals / 350;
        for ($i = 0; $i < $loops; $i ++) {
            $first = 350 * $i;
            $last = $first + 350;
            if ($last >= $ktotals) {
                $last = $ktotals;
            }

            for ($ks = $first; $ks < $last; $ks ++) {
                try {
                    $fp = stream_socket_client('ssl://gateway.push.apple.com:2195', $err, $errstr, 60, STREAM_CLIENT_CONNECT, $ctx);
                    stream_set_blocking($fp, 0);
                    $apple_identifier = $ks;
                    $deviceTokens = $osdevic[$ks];
                    if (! $fp) {
                        Log::info("Failed to connect: $err $errstr" . PHP_EOL);
                    }

                    $payload = json_encode($body);
                    $msg = pack("C", 1) . pack("N", $apple_identifier) . pack("N", $apple_expiry) . pack("n", 32) . pack('H*', str_replace(' ', '', $deviceTokens)) . pack("n", strlen($payload)) . $payload; // Enhanced Notification
                    $result = fwrite($fp, $msg); // SEND PUSH
                    if (! $result) {
                        Log::info('Message not delivered' . PHP_EOL);
                    } else {
                        Log::info('Message successfully delivered' . PHP_EOL);
                    }
                    fclose($fp);
                } catch (\Exception $e) {
                    Log::info($e->getMessage());
                }
            }
        }
        return true;
    }

    static public function createNotifyBizVenueUsers($venueid, $newordertype, $insert_order)
    {
        $users = BizUsers::where('venueid', '=', $venueid)->get();
        foreach ($users as $user) {
            try {
                BizNotificationQueue::add([
                    'message' => sprintf("A New %s %s order # %d has been placed", getAppConfig('name'), $newordertype, $insert_order),
                    'title' => getAppConfig('name') . ' New Order placed!!',
                    'type' => strtolower($newordertype),
                    'modulename' => 'Order',
                    'userid' => $user->id,
                    'venueid' => $venueid
                ]);
            } catch (\Exception $e) {
                Log::info($e->getMessage());
            }
        }
    }
}
