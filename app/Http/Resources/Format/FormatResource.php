<?php
namespace App\Http\Resources\Format;

use Illuminate\Http\Resources\Json\JsonResource;

class FormatResource extends JsonResource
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
            "id" => $this->id,
            "format" => $this->format
        ];
    }
}