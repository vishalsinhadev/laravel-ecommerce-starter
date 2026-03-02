<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TwilioQueue extends Model
{

    const TYPE_SMS = 0;

    const TYPE_VOICE = 1;

    const STATUS_PENDING = 0;

    const STATUS_SENT = 1;

    const STATUS_FAILED = 2;

    protected $table = 'twilio_queue';

    protected $primaryKey = 'id';

    protected $fillable = [
        'title',
        'message',
        'contact_no',
        'type_id',
        'state_id'
    ];

    static public function createQueue($data = [])
    {
        self::create([
            'title' => $data['title'],
            'message' => $data['message'],
            'contact_no' => $data['contact_no'],
            'type_id' => self::TYPE_VOICE,
            'state_id' => self::STATUS_PENDING
        ]);
    }
}
