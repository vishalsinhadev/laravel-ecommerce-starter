<?php
namespace App\Http\Resources\Cards;

use Illuminate\Http\Resources\Json\JsonResource;
use App\Models\UserGiftCardPurchase;

class CardUserHistoryResource extends JsonResource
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
            //"id" => $this->id,
            "amount" => $this->amount,
            "type" => $this->type,
            'created_at' => $this->created_at,
            'image_file' => UserGiftCardPurchase::getImageFile($this->image_file),
            'order_id' => $this->order_id,
            'user_id' => $this->user_id,
            'purchase_user_id' => $this->purchase_user_id,
            'to_email' => $this->to_email,
            'from_name' => $this->from_name,
            'message' => $this->message
        ];
    }
}
