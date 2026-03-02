<?php

namespace App\Models;

use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Laravel\Lumen\Auth\Authorizable;
use App\Http\Traits\SearchableTrait;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use App\Models\Friend;
use App\Helper\FileHelper;
use Laravel\Passport\HasApiTokens;

class User extends Model implements AuthenticatableContract, AuthorizableContract
{
    use Authenticatable, Authorizable, HasFactory, SearchableTrait, HasApiTokens;

    protected $table = 'users';

    protected $primaryKey = 'Id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        'FirstName',
        'LastName',
        'email',
        'password',
        'oauth_provider_id',
        'oauth_provider',
        'avatar',
        'fname',
        'lname',
        'str_customer_id',
        'str_payment_method',
        'str_cust_card_no',
        'str_cust_card_type',
        'Address1',
        'Address2',
        'City',
        'State',
        'Country',
        'ProfilePic',
        'phonenumber',
        'otp',
        'hl_mu_token',
        'hl_last_card_no',
        'latitude',
        'longitude',
        'elavon_mu_token',
        'elavon_last_card_no',
        'elevon_card_type',
        'token_approval_code',
        'token_date'
    ];

    /**
     * The attributes excluded from the model's JSON form.
     *
     * @var array
     */
    protected $hidden = [
        'password',
        'remember_token'
    ];

    protected $casts = [
        'email_verified_at' => 'datetime'
    ];

    protected $searchable = [
        /**
         * Columns and their priority in search results.
         * Columns with higher values are more important.
         * Columns with equal values have equal importance.
         *
         * @var array
         */
        'columns' => [
            'name' => 10,
            'FirstName' => 10,
            'LastName' => 10,
            'email' => 10
        ]
    ];

    public function isFriend()
    {
        $friend = Friend::where([
            'user_id' => getLoggedInUserId(),
            'friend_id' => $this->Id,
            'state_id' => Friend::STATE_ACCEPT
        ])->first();
        if ($friend != null) {
            return 1;
        }
        return 0;
    }

    public function isRequestedFriend()
    {
        $friend = Friend::where([
            'user_id' => getLoggedInUserId(),
            'friend_id' => $this->Id,
            'state_id' => Friend::STATE_PENDING
        ])->first();
        if ($friend != null) {
            return 1;
        }
        return 0;
    }

    /**
     * Get user by email
     *
     * @param
     *            $email
     * @return User
     */
    public static function byEmail($email)
    {
        return (new static())->where(compact('email'))->first();
    }

    public static function createFromValues($name, $email, $password)
    {
        $user = new static();
        $user->name = $name;
        $user->email = $email;
        $user->password = Hash::make($password);
        return $user->save() ? $user : false;
    }

    /**
     * Create password recovery token
     */
    public function createPasswordRecoveryToken()
    {
        $token = Str::random(64);

        $created = DB::table('password_resets')->updateOrInsert([
            'email' => $this->email
        ], [
            'email' => $this->email,
            'token' => $token
        ]);

        return $created ? $token : false;
    }

    public static function newPasswordByLoggedInId($password)
    {
        $userId = getLoggedInUserId();
        if ($userId == null) {
            return false;
        }
        $query = self::where([
            'Id' => $userId
        ]);
        $record = $query->first();
        if (!$record) {
            return false;
        }

        return $record->setPassword($password);
    }

    public static function newPasswordByResetOtp($otp, $password)
    {
        $query = self::where(compact('otp'));
        $record = $query->first();
        if (!$record) {
            return false;
        }
        $record->update([
            'otp' => null
        ]);

        return $record->setPassword($password);
    }

    /**
     * Persist a new password for the user
     *
     * @param
     *            $password
     * @return bool
     */
    public function setPassword($password)
    {
        $this->password = Hash::make($password);
        return $this->save();
    }

    public function getFileFromS3()
    {
        if ($this->ProfilePic == null) {
            return null;
        }
        return getBaseImageUrl("User/{$this->ProfilePic}");
    }

    public function uploadFileToS3($fileName, $file)
    {
        return FileHelper::uploadFileToS3($fileName, $file);
    }

    public function getLastDigit()
    {
        if ($this->str_cust_card_no != null) {
            $res = str_replace("x", "", $this->str_cust_card_no);
            return trim($res);
        }
        return false;
    }
}
