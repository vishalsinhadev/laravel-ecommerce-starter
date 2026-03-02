<?php
namespace App\Http\Resources\Friend;

use Illuminate\Http\Resources\Json\JsonResource;

class UserFriendResource extends JsonResource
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
            'id' => $this->Id,
            'name' => $this->name,
            'first_name' => $this->FirstName,
            'last_name' => $this->LastName,
            'email' => $this->email,
            'image_file' => $this->getFileFromS3(),
            'ProfilePic' => $this->ProfilePic,
            'phonenumber' => $this->phonenumber,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'is_friend' => $this->isFriend(),
            'is_requested_friend' => $this->isRequestedFriend()
        ];
    }
}
