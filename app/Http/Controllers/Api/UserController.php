<?php

/**
 * @author Vishal Sinha <vishalsinhadev@gmail.com>
 */

namespace App\Http\Controllers\Api;

use App\Models\User;
use App\Http\Controllers\Controller;
use App\Models\FlavourProfile;
use Illuminate\Http\Request;

class UserController extends Controller
{

    public function getflavourprofile(Request $request)
    {
        $picks = FlavourProfile::get();

        if ($picks) {
            return json_encode(array(
                'status' => 1,
                'response' => $picks
            ));
        } else {
            return json_encode(array(
                'status' => 0,
                'response' => 'No Flavour Profile.'
            ));
        }
    }

    public function updateaddress(Request $request)
    {
        // print_r($request->all());
        // die();

        $this->validate($request, [
            'address1' => 'required'
        ]);
        $userid = getLoggedInUserId();
        $address1 = $request->get('address1');
        $address2 = $request->get('address2');
        $city = $request->get('city');
        $state = $request->get('state');
        $zipcode = $request->get('zipcode');
        $country = $request->get('country');
        $lat = $request->get('userlat');
        $long = $request->get('userlong');

        $userinf = User::where([
            'Id' => $userid
        ])->first();

        if ($userinf == null) {
            return json_encode(array(
                'status' => 0,
                'response' => 'No User exists'
            ));
        }

        $userinf->update([
            'Address1' => $address1,
            'Address2' => $address2,
            'City' => $city,
            'State' => $state,
            'ZipCode' => $zipcode,
            'Country' => $country,
            'latitude' => $lat,
            'longitude' => $long
        ]);

        $userinf = User::where([
            'Id' => $userid
        ])->first();

        return json_encode(array(
            'status' => 1,
            'response' => 'Updated Successfully',
            'userdata' => $userinf
        ));
    }
}
