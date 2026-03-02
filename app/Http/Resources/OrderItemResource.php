<?php
namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{

    public static $timeZone = null;

    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'Id' => $this->Id,
            'name' => $this->name,
            'quantity' => $this->quantity,
            'price' => '$' . getFormatedPrice($this->price),
            'total_price' => getFormatedPrice($this->price),
            'photo' => $this->product->getFileFromS3(),
            'venue_name' => $this->venuename,
            'pid' => $this->pid,
            'otype' => $this->otype,
            'vpid' => $this->vpid,
            'product_format' => $this->productformat,
            'venue_id' => $this->venueid,
            'created_at' => (static::$timeZone != null) ? getDateTimeByTimeZone($this->created_at, static::$timeZone) : $this->created_at
        ];
    }
}
