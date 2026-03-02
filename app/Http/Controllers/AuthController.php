<?php
/**
 * @author : Vishal Kumar Sinha <vishalsinhadev@gmail.com>
 */
namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Models\Cart;
use App\Models\Devices;
use App\Models\EmailQueue;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\JsonResponse;
use App\Http\Traits\ApiResponseTrait;
use App\Models\VendorFee;
use App\Models\VenueTax;

/**
 * Class AuthController
 *
 * @group Auth
 * @package App\Http\Controllers
 */
class AuthController extends Controller
{

    /**
     * Current User
     *
     * @authenticated
     * @return JsonResponse
     */
    public function getUser()
    {
        $user = Auth::user();
        $data = [
            'response' => new UserResource($user)
        ];
        return $this->successWithData($data);
    }

    /**
     * Login
     *
     * @bodyParam email string required The email
     * @bodyParam password string required The password
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function login(Request $request)
    {
        $this->validate($request, [
            'email' => 'required',
            'password' => 'required'
        ]);

        $username = $request->email;
        $password = $request->password;
        $deviceToken = $request->devicetoken;
        $deviceType = $request->devicetype;
        $deviceid = $request->deviceid;

        $user = User::where([
            'email' => $username
        ])->first();
        if ($user == null) {
            return $this->errorsWithMessage(true, 'Incorrect Email or Password', 422);
        }

        if (Hash::check($password, $user->password)) {
            // $user = Auth::user();
            $sdata = Cart::where('devicetoken', '=', $deviceToken)->where('comesform', '=', 'm')->get();
            if (count($sdata) > 0) {
                Cart::where('devicetoken', '=', $deviceToken)->where('comesform', '=', 'm')->update([
                    'userid' => $user->Id
                ]);
            }

            $dateadded = date('Y-m-d H:i:s');
            if ($deviceid != 'XXXX' && $deviceid != '') {
                $countdevices = Devices::where('DeviceId', '=', $deviceid)->where('DeviceType', '=', $deviceType)->get();
                if (count($countdevices) > 0) {
                    Devices::where('DeviceId', $deviceid)->update([
                        'UserId' => $user->Id,
                        'AddedDate' => $dateadded
                    ]);
                } else {
                    $device = new Devices();
                    $device->UserId = $user->Id;
                    $device->DeviceId = $deviceid;
                    $device->DeviceType = $deviceType;
                    $device->AddedDate = $dateadded;
                    $device->save();
                }
            }
            $data = [
                'response' => new UserResource($user),
                'token' => $user->createToken('ecommerce')->accessToken
            ];
            return $this->successWithData($data);
        }
        return $this->errorsWithMessage(true, 'Incorrect Email or Password', 422);
    }

    /**
     * Register
     *
     * @bodyParam email string required The email
     * @bodyParam password string required The password
     * @bodyParam name string required The name
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function register(Request $request)
    {
        if (getAppConfig('name') == 'VendorOne') {
            $this->validate($request, [
                'email' => 'required|unique:users,email',
                'password' => 'required',
                'name' => 'string',
                'venue_lat' => 'required',
                'venue_long' => 'required',
                'userdobmm' => 'required',
                'userdobdd' => 'required',
                'userdobyy' => 'required',
                'fullname' => 'required'
            ], [
                'email.required' => 'Please enter Email',
                'email.unique' => 'The Email has already been taken',
                'venue_lat.required' => 'Address Incorrect',
                'venue_long.required' => 'Address Incorrect',
                'userdobmm.required' => 'Date of birth required',
                'userdobdd.required' => 'Date of birth required',
                'userdobyy.required' => 'Date of birth required',
                'fullname.required' => 'Full Name Required'
            ]);
        } else {
            $this->validate($request, [
                'email' => 'required|unique:users,email',
                'password' => 'required',
                'name' => 'string',
                'venue_lat' => 'required',
                'venue_long' => 'required',
                'fullname' => 'required'
            ], [
                'email.required' => 'Please enter Email',
                'email.unique' => 'The Email has already been taken',
                'venue_lat.required' => 'Address Incorrect',
                'venue_long.required' => 'Address Incorrect',
                'fullname.required' => 'Full Name Required'
            ]);
        }

        $user = new User();
        $user->email = trim($request->email);
        $user->password = Hash::make($request->password);
        $user->name = trim($request->fullname);
        $user->phonenumber = trim($request->userphone);
        $user->Address1 = trim($request->address1);
        $user->Address2 = trim($request->address2);
        $user->City = trim($request->city);
        $user->State = trim($request->state);
        $user->ZipCode = trim($request->zipcode);
        $user->Country = trim($request->country);
        $user->latitude = trim($request->venue_lat);
        $user->longitude = trim($request->venue_long);
        $user->company = trim($request->usercompany);
        $usermm = trim($request->userdobmm, '');
        $userdd = trim($request->userdobdd);
        $useryy = trim($request->userdobyy);
        if ($usermm != '') {
            $userdob = $useryy . '-' . $usermm . '-' . $userdd;
            $user->dateofbirth = $userdob;
        }
        $user->remember_token = Str::random(80);
        $fullname = explode(' ', trim($request->fullname));
        $user->FirstName = isset($fullname[0]) ? $fullname[0] : '';
        $user->LastName = (count($fullname) > 1) ? $fullname[1] : '';

        if ($user->save()) {
            $data = [
                'response' => "Added Successfully",
                'user' => new UserResource($user),
                'token' => $user->createToken('ecommerce')->accessToken
            ];
            return $this->successWithData($data);
        }

        return $this->errorsWithMessage(true, 'Something went wrong', 500);
    }

    /**
     * Send new Password Request
     *
     * @bodyParam email string required The email
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function forgotPassword(Request $request)
    {
        $this->validate($request, [
            'email' => 'required|exists:users,email'
        ], [
            'email.required' => 'Please enter Email'
        ]);
        $data = [];
        $email = $request->get('email');
        $userlist = User::where('email', '=', $email)->first();
        if ($userlist != null) {
            $str = rand();
            $otp = md5($str);
            $userlist->update([
                'otp' => $otp
            ]);

            $baseDomain = getBaseUrl();

            $datas = [
                'user' => 'Dear ' . $userlist->name . ',',
                'email' => $email,
                'otp' => $otp,
                'link' => "{$baseDomain}/recover-password/$otp",
                'detail' => ' '
            ];
            EmailQueue::add([
                'view' => 'mails.forgot',
                'data' => $datas,
                'subject' => "Forgot Password Mail",
                'to_email' => $email,
                'to_name' => $userlist->name,
                'cc_email' => '',
                'cc_name' => '',
                'bcc_email' => '',
                'bcc_name' => ''
            ]);
            $data = [
                'message' => 'Please check your email to reset your password.'
            ];
            return $this->successWithData($data);
        }
        return $this->errorsWithMessage(true, 'Email not exists', 500);
    }

    public function recoverPassword(Request $request, $otp)
    {
        $this->validate($request, [
            'password' => 'required|min:8',
            'password_confirmation' => 'required_with:password|same:password|min:8'
        ]);

        $user = User::newPasswordByResetOtp($otp, $request->input('password'));

        if ($user) {
            $data = [
                'message' => 'Password has been changed.'
            ];
            return $this->successWithData($data);
        }
        return $this->errorsWithMessage(true, 'Invalid password reset token', 400);
    }

    public function changePassword(Request $request)
    {
        $this->validate($request, [
            'password' => 'required|min:8',
            'password_confirmation' => 'required_with:password|same:password|min:8'
        ]);

        $user = User::newPasswordByLoggedInId($request->input('password'));

        if ($user) {
            $data = [
                'message' => 'Password has been changed.'
            ];
            return $this->successWithData($data);
        }
        return $this->errorsWithMessage(true, 'User Not Found', 400);
    }

    public function logout(Request $request)
    {
        $request->user()
            ->token()
            ->revoke();
        return $this->successWithData([], 'Successfully logged out');
    }

    public function configKeys()
    {
        $appEnvName = env('APP_ENV_PRODUCT', 'vendorone');
        $data = [
            'appEnvName' => $appEnvName,
            'config' => config("appConfig.{$appEnvName}"),
            's3' => [],
            'aws' => []
        ];
        return $this->successWithData($data);
    }

    public function deactivate(Request $request)
    {
        $model = Auth::user();
        $model->update([
            'email' => $model->email . '--' . rand(11111111, 9999999)
        ]);
        Devices::where([
            'UserId' => $model->Id
        ])->delete();
        $request->user()
            ->token()
            ->revoke();
        return $this->successWithMessage("Deactivated");
    }

    public function createTax(Request $request)
    {
        $venueId = $request->get('venue_id');
        VenueTax::createVenueTax($venueId);
    }
}