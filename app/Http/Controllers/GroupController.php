<?php
/**
 * @author Vishal Sinha <vishalsinhadev@gmail.com>
 */
namespace App\Http\Controllers;

use App\Http\Resources\Group\GroupResource;
use App\Http\Traits\ApiResponseTrait;
use App\Service\GroupService;
use Illuminate\Http\Request;
use App\Models\GroupMember;
use App\Models\Group;

class GroupController extends Controller
{
    use ApiResponseTrait;

    public $service;

    public function __construct(GroupService $venueService)
    {
        $this->service = $venueService;
    }

    public function list(Request $request)
    {
        $data = [];
        $result = $this->service->list($request)->paginate(20);
        $data['result'] = GroupResource::collection($result);
        $data['pagination'] = getPaginationData($result);
        return $this->successWithData($data);
    }

    public function create(Request $request)
    {
        $data = [];
        $result = $this->service->create($request);
        $data['result'] = new GroupResource($result);
        return $this->successWithData($data);
    }

    public function addMember(Request $request)
    {
        $data = [];
        $data['result'] = $this->service->addMember($request);
        return $this->successWithData($data);
    }

    public function leave(Request $request)
    {
        $data = [];
        $data['result'] = $this->service->leave($request);
        return $this->successWithData($data);
    }

    public function edit(Request $request, $id)
    {
        $data = [];
        $isAdmin = GroupMember::where([
            'group_id' => $id,
            'user_id' => getLoggedInUserId(),
            'is_admin' => GroupMember::ADMIN_USER
        ])->first();
        if ($isAdmin == null) {
            return $this->errorsWithMessage(true, 'Not Authorized', 403);
        }
        $result = $this->service->edit($request, $id);
        $data['result'] = new GroupResource($result);
        return $this->successWithData($data);
    }

    public function delete($id)
    {
        $isAdmin = GroupMember::where([
            'group_id' => $id,
            'user_id' => getLoggedInUserId(),
            'is_admin' => GroupMember::ADMIN_USER
        ])->first();
        if ($isAdmin == null) {
            return $this->errorsWithMessage(true, 'Not Authorized', 403);
        }
        GroupMember::where([
            'group_id' => $id
        ])->delete();
        Group::where([
            'id' => $id
        ])->delete();
        return $this->successWithData([], 'Successfully Deleted');
    }
    
    public function markAdmin(Request $request)
    {
        $data = [];
        $data['result'] = $this->service->markAdmin($request);
        return $this->successWithData($data);
    }
}