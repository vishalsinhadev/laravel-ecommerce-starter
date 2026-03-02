<?php
namespace App\Http\Resources\BizUsers;

use Illuminate\Http\Resources\Json\JsonResource;

class BizUsersResource extends JsonResource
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
            "name" => $this->name,
            "email" => $this->email,
            "contact_no" => $this->contact_no
        ];
    }
}
