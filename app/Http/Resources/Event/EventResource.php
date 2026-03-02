<?php
namespace App\Http\Resources\Event;

use Illuminate\Http\Resources\Json\JsonResource;

class EventResource extends JsonResource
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
            'EventId'=> $this->EventId,
            'Name'=> $this->Name,
            'Startdate'=> $neweventstartdate,
            'Enddate'=> $neweventenddate,
            'description'=> $this->Description,
            'AddedDate'=> $this->AddedDate,
            'EventLogo'=> $this->EventLogo,
            'fullEventLogo'=> $this->getEventImageUrl(),
            'Address1'=> $this->Address1,
            'Address2'=> $this->Address2,
            'City'=> $this->City,
            'State'=> $this->State,
            'ZipCde'=> $this->ZipCde,
            'Phone'=> $this->Phone,
            'isFavorite'=> $favorite,
            'totalinterest'=> $totalinterest,
            'hosteddetail'=> $venuearr
        ];
    }
}
