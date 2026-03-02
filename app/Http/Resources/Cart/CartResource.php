<?php
namespace App\Http\Resources\Cart;

use Illuminate\Http\Resources\Json\JsonResource;

class CartResource extends JsonResource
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
            "id" => $this->Id,
            'name' => $this->name,
            'quantity' => $this->quantity,
            'price' => $this->price,
            'photo' => $this->getCardImageLink(),
            'venuename' => $this->venuename,
            'pid' => $this->pid,
            'otype' => $this->otype,
            'productformat' => $this->productformat,
            'venueid' => $this->venueid,
            'userid' => $this->userid,
            'newprice' => $this->newprice,
            'devicetoken' => $this->devicetoken,
            'comesform' => $this->comesform,
            'to_email' => $this->to_email,
            'from_name' => $this->from_name,
            'message' => $this->message
        ];
    }
}
