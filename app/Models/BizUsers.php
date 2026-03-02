<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BizUsers extends Model
{

    const ROLE_SUPER_ADMIN = 0;

    const ROLE_VENUE_ADMIN = 1;

    const ROLE_DRIVER = 2;

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'biz_users';

    protected $primaryKey = 'id';

    protected $fillable = [
        'name',
        'email',
        'venueid',
        'contact_no',
        'email_verified_at',
        'biz_users_role',
        'remember_token',
        'status',
        'password'
    ];

    static public function getBizVenueUsers($venueid)
    {
        $user = self::where('venueid', '=', $venueid)->get();
        $bizusers = array();
        if (count($user) > 0) {
            foreach ($user as $users) {
                if ($users['id'] != '')
                    $bizusers['userid'] = $users['id'];
            }
        }
        return $bizusers;
    }
}