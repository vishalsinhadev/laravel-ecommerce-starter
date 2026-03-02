<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class EmailQueue extends Model
{

    const STATUS_PENDING = 0;

    const STATUS_SENT = 1;

    const STATUS_FAILED = 2;

    protected $table = 'email_queue';

    protected $primaryKey = 'id';

    protected $fillable = [
        'subject',
        'to_email',
        'to_name',
        'cc_email',
        'cc_name',
        'bcc_email',
        'bcc_name',
        'message',
        'status',
        'attachment',
        'attempt'
    ];

    static public function add($param = [], $sendNow = true)
    {
        $model = new self();
        $model->subject = $param['subject'];
        $model->to_email = $param['to_email'];
        $model->to_name = $param['to_name'];
        $model->cc_email = $param['cc_email'] ?? null;
        $model->cc_name = $param['cc_name'] ?? null;
        $model->bcc_email = $param['bcc_email'] ?? null;
        $model->bcc_name = $param['bcc_name'] ?? null;
        $model->message = view($param['view'], $param['data']);
        $model->status = self::STATUS_PENDING;
        $model->attachment = '--'; // TODO
        if ($model->save()) {
            /*
             * if ($sendNow) {
             * }
             */
        }
    }

    static public function sendPendingEmails()
    {
        $models = self::whereStatus(self::STATUS_PENDING)->get();
        foreach ($models as $model) {
            try {
                Mail::send(array(), array(), function ($message) use ($model) {
                    $message->from(getAppConfig('email.from'), getAppConfig('email.from_name'));
                    $message->setBody($model->message, 'text/html');
                    $message->to($model->to_email, $model->to_name)->subject($model->subject);
                    if ($model->cc_email != null) {
                        $message->cc($model->cc_email, $model->cc_name);
                    }
                    if ($model->bcc_email != null) {
                        $message->bcc($model->bcc_email, $model->bcc_name);
                    }
                    // $message->setBody($model->message, 'text/html');
                });
                $model->changeStatus(self::STATUS_SENT);
            } catch (\Exception $e) {
                $model->changeStatus(self::STATUS_FAILED);
                Log::info($e->getMessage());
            }
        }
    }

    public function changeStatus($status)
    {
        $this->status = $status;
        return $this->update([
            'status'
        ]);
    }
}
