<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class NotificationQueue extends Model
{

    const STATUS_PENDING = 0;

    const STATUS_SENT = 1;

    const STATUS_FAILED = 2;

    protected $table = 'notification_queue';

    protected $primaryKey = 'id';

    protected $fillable = [
        'userid',
        'message',
        'title',
        'type',
        'modulename',
        'status',
        'venueid',
        'lastsentime',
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

    static public function sendPendingNotifications()
    {
        $models = self::whereStatus(self::STATUS_PENDING)->get();
        foreach ($models as $model) {
            try {
                $deviceTokens = Devices::getDevices($model->userid, Devices::TYPE_IOS);

                $message = $model->message;
                $title = $model->title;
                $badge = NotificationQueue::where('userid', '=', $model->userid)->where('readnotification', '=', '0')
                    ->where('status', '=', NotificationQueue::STATUS_SENT)
                    ->count(); // '1';
                $newbadge = $badge + 1;
                $type = $model->type;
                $modulename = $model->modulename;
                $venueid = $model->venueid;

                try {
                    $model->notify_iphone($deviceTokens, $message, $title, $newbadge, $type, $modulename, $venueid);
                    $model->changeStatus(self::STATUS_SENT);
                } catch (\Exception $e) {
                    $model->changeStatus(self::STATUS_FAILED);
                    Log::info($e->getMessage());
                    print_r($e->getMessage());
                }
            } catch (\Exception $e) {
                $model->changeStatus(self::STATUS_FAILED);
                Log::info($e->getMessage());
                print_r($e->getMessage());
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

    static public function getUserNotificationList($userid, $status)
    {
        $models = self::select('id', 'message', 'title', 'modulename', 'notification_queue.venueid', 'status', 'readnotification', 'Name', 'VenueLogo', 'notification_queue.created_at', DB::raw('DATE_FORMAT(notification_queue.created_at, "%M %d,%Y %H:%i") as notificationdate'))->Join('venue', 'venue.VenueId', '=', 'notification_queue.venueid', 'left outer')
            ->whereStatus($status)
            ->where('userid', $userid);
        $models->orderBy('id', 'DESC');
        return $models;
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
                "type" => $type
            ),
            'sound' => 'default',
            'category' => '',
            'modulename' => $modulename,
            'venueid' => $venueid
        );

        $body['aps']['badge'] = intval($badge);
        $passphrase = '';
        $apple_expiry = time() + (90 * 24 * 60 * 60);
        // $cwd = getcwd();
        $cwds = public_path() . "/pushcert.pem";
        // $cwds = $cwd."/public/pushcert.pem";
        // $cwds = public_path() . '/../storage/ios/pushcertmyKidreport.pem';
        // die();
        // echo $cwd;die();
        // echo "<br>";
        stream_context_set_option($ctx, 'ssl', 'local_cert', $cwds);
        // stream_context_set_option($ctx, 'ssl', 'passphrase', $passphrase);
        $ktotals = count($osdevic);
        $loops = $ktotals / 350;
        for ($i = 0; $i < $loops; $i ++) {
            // ssl://gateway.push.apple.com:2195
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
                        exit("Failed to connect: $err $errstr" . PHP_EOL);
                    }

                    // echo '</br>';
                    // echo $ks;

                    $payload = json_encode($body);
                    $msg = pack("C", 1) . pack("N", $apple_identifier) . pack("N", $apple_expiry) . pack("n", 32) . pack('H*', str_replace(' ', '', $deviceTokens)) . pack("n", strlen($payload)) . $payload; // Enhanced Notification
                    $result = fwrite($fp, $msg); // SEND PUSH
                    if (! $result)
                        echo 'Message not delivered' . PHP_EOL;
                    else
                        echo 'Message successfully delivered' . PHP_EOL;
                    fclose($fp);
                } catch (\Exception $e) {
                    echo $e->getMessage(); // die();
                }

                // $fp = stream_socket_client('ssl://gateway.push.apple.com:2195', $err, $errstr, 60, STREAM_CLIENT_CONNECT, $ctx);
            }

            // usleep(500000);
            // $rows=checkAppleErrorResponse($fp);
            // if($rows!='')
            // {
            /*
             * $myfile = fopen("newfile".uniqid().".txt", "w") or die("Unable to open file!");
             * $txt = $rows;
             * fwrite($myfile, $txt);
             * fclose($myfile);
             */
            // }
            // echo "<pre>";
            // print_r($fp);
        }
        return true;
    }

    static public function getLastSentTimeUserVenue($status, $userid, $venueid)
    {
        $notificationqueue = self::select('notification_queue.lastsentime')->where([
            'notification_queue.status' => $status,
            'notification_queue.userid' => $userid,
            'notification_queue.venueid' => $venueid
        ])
            ->orderBy('id', 'desc')
            ->first();
        return $notificationqueue;
    }
}
