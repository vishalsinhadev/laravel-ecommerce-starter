<?php
namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{

    function validatedPhone($phoneNumber)
    {
        $phoneNumber = preg_replace('/[^A-Za-z0-9\-]/', '', $phoneNumber);
        return substr($phoneNumber, - 10);
    }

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
            'Address1' => $this->Address1,
            'Address2' => $this->Address2,
            'City' => $this->City,
            'State' => $this->State,
            'Country' => $this->Country,
            'ZipCode' => $this->ZipCode,
            'image_file' => $this->getFileFromS3(),
            'ProfilePic' => $this->ProfilePic,
            'phonenumber' => $this->phonenumber,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'saved_card' => $this->getLastDigit(),
            'hl_mu_token' => $this->hl_mu_token,
            'hl_last_card_no' => $this->hl_last_card_no,
            'elavon_mu_token' => $this->elavon_mu_token,
            'elavon_last_card_no' => $this->elavon_last_card_no,
            'validate_phone_number' => $this->validatedPhone($this->phonenumber)
        ];
    }
}
