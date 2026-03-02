<?php
/**
 * @author Vishal Sinha <vishalsinhadev@gmail.com>
 */
namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Http\Traits\ApiResponseTrait;
use App\Service\UserService;
use Illuminate\Http\Request;
use App\Http\Resources\UserFilterPreference;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Response;
use App\Models\UserSearch;

class UserController extends Controller
{
    use ApiResponseTrait;

    public $user;

    /**
     *
     * @param UserService $service
     */
    public function __construct(UserService $service)
    {
        $this->user = $service;
    }

    /**
     *
     * @param Request $request
     * @param integer $id
     * @return Response
     */
    public function edit(Request $request)
    {
        $data = [];
        $data['result'] = new UserResource($this->user->edit($request));
        return $this->successWithData($data);
    }

    public function postFilterPreference(Request $request)
    {
        $data = [];

        $filterPreference = $this->user->checkForUrlDomain($request);
        if ($filterPreference === false) {
            return $this->errorsWithMessage('Required', 'Provided URL not found', 500);
        }
        if ($filterPreference instanceof \App\Models\UserFilterPreference) {
            $data['result'] = $filterPreference != null ? new UserFilterPreference($filterPreference) : [];
            return $this->successWithData($data);
        }

        $userId = getLoggedInUserId();
        if (($userId == null) && (($request->get('device_token', null) == null))) {
            return $this->errorsWithMessage('Required', 'Either user id or device token is needed', 500);
        }
        if ($request->get('reset', null) == 1) {
            $response = $this->user->removeFilterPreference($request);
            return $this->successWithData([], $response == true ? 'Filter Reset' : 'Nothing Reset');
        }

        if (($request->get('venue_id', null) == null) && ((($request->get('lat', null) == null)) || (($request->get('lng', null) == null)) || (($request->get('radius', null) == null)))) {
            return $this->errorsWithMessage('Required', 'Either venu or location  is required', 500);
        }

        $filterPreference = $this->user->saveFilterPreference($request);
        $data['result'] = $filterPreference != null ? new UserFilterPreference($filterPreference) : [];
        return $this->successWithData($data);
    }

    public function getFilterPreference(Request $request)
    {
        $data = [];
        $filterPreference = $this->user->checkForUrlDomain($request);
        if ($filterPreference === false) {
            return $this->errorsWithMessage('Required', 'Provided URL not found', 500);
        }
        if ($filterPreference instanceof \App\Models\UserFilterPreference) {
            $data['result'] = $filterPreference != null ? new UserFilterPreference($filterPreference) : [];
            return $this->successWithData($data);
        }
        $userId = getLoggedInUserId();
        if (($userId == null) && (($request->get('device_token', null) == null))) {
            return $this->errorsWithMessage('Required', 'Either user id or device token is needed', 500);
        }
        // UserFilterPreference::$acceptKeys = [
        // 'venue_name',
        // 'venue_id',
        // 'radius'
        // ];
        $data['result'] = new UserFilterPreference($this->user->getFilterPreference($request));
        return $this->successWithData($data);
    }

    public function me()
    {
        return response()->json($this->guard()
            ->user());
    }

    public function guard()
    {
        return Auth::guard();
    }

    protected function respondWithToken($token)
    {
        return response()->json([
            'access_token' => $token,
            'token_type' => 'bearer'
            // 'expires_in' => $this->guard()->factory()->getTTL() * 60
        ]);
    }

    public function refresh()
    {
        return $this->respondWithToken($this->guard()
            ->refresh());
    }

    public function recentSearch(Request $request)
    {
        $data = [];
        $userid = getLoggedInUserId();
        if ($userid == null) {
            $userid = $request->get('device_token');
        }
        $usersearchlist = UserSearch::where('UserId', '=', $userid)->orderBy('id', 'desc')
            ->limit(5)
            ->get();

        $topsearch = UserSearch::select('SearchText')->groupBy('SearchText')
            ->orderByRaw('COUNT(*) DESC')
            ->limit(10)
            ->get();
        if ($usersearchlist || $topsearch) {
            $data = compact('usersearchlist', 'topsearch');
            return $this->successWithData($data);
        }
        return $this->errorsWithMessage(true, 'No Recent Search', 500);
    }
}
