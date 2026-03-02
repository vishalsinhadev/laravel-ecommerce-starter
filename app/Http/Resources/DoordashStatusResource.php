<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class DoordashStatusResource extends JsonResource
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
            'status' => $this->status,
            'response' => $this->response,
            'created_at' => $this->created_at,
            'timezone' => $this->venue->timeZone
        ];
    }
}
