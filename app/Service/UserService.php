<?php

namespace App\Service;

use App\Models\User;
use Illuminate\Http\Request;
use App\Models\UserFilterPreference;
use App\Models\Venue;
use App\Models\VenueSetting;

/**
 *
 * @author Sinha
 *        
 */
class UserService
{

    public function getItem($id)
    {
        return User::where([
            'Id' => $id
        ])->first();
    }

    function splitName($name)
    {
        $name = trim($name);
        $last_name = (strpos($name, ' ') === false) ? '' : preg_replace('#.*\s([\w-]*)$#', '$1', $name);
        $first_name = trim(preg_replace('#' . $last_name . '#', '', $name));
        return array(
            $first_name,
            $last_name
        );
    }

    public function edit($request)
    {
        $id = getLoggedInUserId();
        $user = $this->getItem($id);
        if ($user) {
            $image = $request->file('image_file');

            if ($image) {
                $imageFileName = time() . '-' . $image->getClientOriginalName();
                $user->uploadFileToS3('User/' . $imageFileName, $image);
                $request->merge([
                    'ProfilePic' => $imageFileName
                ]);
            }
            if ($request->get('name', '') != '') {
                $firstlast = $this->splitName($request->get('name'));
                $request->merge([
                    'FirstName' => $firstlast[0],
                    'LastName' => $firstlast[1]
                ]);
            }
            $user->update($request->only([
                'name',
                'FirstName',
                'LastName',
                'Address1',
                'Address2',
                'City',
                'State',
                'Country',
                'latitude',
                'longitude',
                'ZipCode',
                'ProfilePic',
                'phonenumber'
            ]));
        }
        return $user;
    }

    public function removeFilterPreference(Request $request)
    {
        $userId = getLoggedInUserId();
        if ($userId != null) {
            $model = UserFilterPreference::where([
                'user_id' => $userId
            ])->first();
        }
        if ($request->get('device_token', null) != null) {
            $model = UserFilterPreference::where([
                'device_token' => $request->get('device_token')
            ])->first();
        }
        if ($model != null) {
            $model->delete();
            return true;
        }
        return false;
    }

    public function getUrlDomain($request)
    {
        $urlDomain = $request->get('url_domain', null);
        if ($urlDomain != null) {
            $urlDomain = str_replace('https://', '', $urlDomain);
            $urlDomain = str_replace('http://', '', $urlDomain);
            $urlDomain = str_replace('www.', '', $urlDomain);
        }
        if ($urlDomain == null) {
            $origin = $request->headers->get('origin');
            if ($origin != null) {
                $origin = str_replace('https://', '', $origin);
                $origin = str_replace('http://', '', $origin);
                $origin = str_replace('www.', '', $origin);
                $urlDomain = $origin;
            }
        }
        if (strpos($urlDomain, "localhost") !== false) {
            $urlDomain = null;
        }

        return $urlDomain;
    }

    public function checkForUrlDomain($request)
    {
        $userId = getLoggedInUserId();
        $urlDomain = $this->getUrlDomain($request);
        if ($urlDomain != null) {
            $column = 'sub_domain';
            if (strpos($urlDomain, "vendorone.com") !== false || strpos($urlDomain, "vendortwo.com") !== false || $request->get('child') == 1) {
                $subDomain = explode('.', $urlDomain);
                if (isset($subDomain[0]) && in_array($subDomain[0], [
                    'www',
                    'vendorone',
                    'vendortwo',
                    'com',
                    'staging'
                ])) {
                    return true;
                } else {
                    $urlDomain = $subDomain[0];
                }
            } else {
                $column = 'external_website';
            }
            $venueId = VenueSetting::select([
                'venue_id'
            ])->where([
                "{$column}" => $urlDomain
            ])->first();

            if ($venueId != null) {
                $isExists = UserFilterPreference::where([
                    'device_token' => $urlDomain
                ])->first();

                if ($isExists == null) {
                    $isExists = UserFilterPreference::create([
                        'user_id' => $userId,
                        'device_token' => $urlDomain,
                        'venue_id' => $venueId->venue_id
                    ]);
                } else {
                    if ($isExists->venue_id != $venueId->venue_id) {
                        $isExists->update([
                            'venue_id' => $venueId->venue_id
                        ]);
                    }
                }

                return $isExists;
            }
            return false;
        }
        return true;
    }

    public function saveFilterPreference(Request $request)
    {
        $userId = getLoggedInUserId();

        if ($userId != null) {
            $model = UserFilterPreference::where([
                'user_id' => $userId
            ])->delete();
        }
        if ($request->get('device_token', null) != null) {
            $model = UserFilterPreference::where([
                'device_token' => $request->get('device_token')
            ])->delete();
        }
        // if ($model == false) {
        // }
        $model = new UserFilterPreference();
        $model->user_id = $userId;
        $model->device_token = $request->get('device_token', null);
        $model->venue_id = $request->get('venue_id', null);
        $model->address = $request->get('address', null);
        $model->state = $request->get('state', null);
        $model->country = $request->get('country', null);
        $model->lat = $request->get('lat', null);
        $model->lng = $request->get('lng', null);
        $model->radius = $request->get('radius', null);
        $model->save();
        return $model;
    }

    public function getFilterPreference(Request $request)
    {
        $userId = getLoggedInUserId();

        if ($userId != null) {
            return UserFilterPreference::with([
                'venue',
                'venueAdmin'
            ])->where([
                'user_id' => $userId
            ])->first();
        }
        if ($request->get('device_token', null) != null) {
            return UserFilterPreference::with([
                'venue',
                'venueAdmin'
            ])->where([
                'device_token' => $request->get('device_token')
            ])
                ->first();
        }
    }
}
