<?php
namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use App\Models\UserGiftCardPurchase;

class UserGiftCardPurchaseResource extends JsonResource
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
            //'user_id' => $this->user_id,
            'amount' => '$' . getFormatedPrice($this->amount),
            'to_email' => $this->to_email,
            'message' => $this->message,
            'from_name' => $this->from_name,
            'photo' => UserGiftCardPurchase::getImageFile($this->image_file),
            'created_at' => getDateTime($this->created_at)
        ];
    }
}
