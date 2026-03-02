<?php
namespace App\Http\Resources\Group;

use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\UserResource;

class GroupMemberResource extends JsonResource
{

    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'group_id' => $this->group_id,
            'user_id' => $this->user_id,
            'state_id' => $this->state_id,
            'added_by_id' => $this->added_by_id,
            'is_admin' => $this->is_admin,
            'user' => new UserResource($this->user)
        ];
    }
}
