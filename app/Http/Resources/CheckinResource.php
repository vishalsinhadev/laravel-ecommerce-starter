<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class CheckinResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        $firstName = $this->user->FirstName ?? '';
        $lastName = $this->user->LastName ?? '';
        return [
            'UserId' => $this->UserId,
            'ProductId' => $this->ProductId,
            'Rating' => $this->Rating,
            'purchasevenueid' => $this->purchasevenueid,
            'Comment' => $this->Comment,
            'FriendId' => $this->FriendId,
            'flavourprofile' => $this->flavourprofile,
            'servingstyle' => $this->servingstyle,
            'nearvenueid' => $this->nearvenueid,
            'addeddate' => $this->addeddate,
            'image_file' => $this->getFileFromS3(),
            'product_name' => $this->product->Name,
            'user_name' => $firstName . ' ' . $lastName,
            'venue_name' => $this->purchasevenue->Name ?? '',
        ];
    }
}
