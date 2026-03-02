<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BizUserDevices extends Model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */

    const TYPE_ANDROID = 'a';

    const TYPE_IOS = 'i';

    protected $table = 'biz_users_devices';

    protected $primaryKey = 'Id';

    static public function getDevices($user_id, $device_type)
    {
        $countdevices = self::where('DeviceType', '=', $device_type)->where('UserId', '=', $user_id)->get();
        $devicetoken = array();
        if(count($countdevices)>0)
        {
            foreach($countdevices as $value)
            {
                if($value['DeviceId']!='' && strlen($value['DeviceId'])>30)
                    $devicetoken[]=$value['DeviceId'];
            }
        }
        return $devicetoken;
    }
}