<?php
namespace App\Http\Resources\Friend;

use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\UserResource;

class FriendResource extends JsonResource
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
            'user_id' => $this->user_id,
            'friend_id' => $this->friend_id,
            'friend' => new UserResource($this->friend),
            'user' => new UserResource($this->user),
            
            'user_detail' => ($this->user_id == getLoggedInUserId()) ? new UserResource($this->friend) : new UserResource($this->user)
        ];
    }
}
