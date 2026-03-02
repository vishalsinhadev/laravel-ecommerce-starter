<?php
/**
 * @author Vishal Sinha <vishalsinhadev@gmail.com>
 */
namespace App\Service;

use App\Models\VenueHomePageOrder;

class VenueHomePageOrderService
{

    private $model = VenueHomePageOrder::class;

    public function list($venueId)
    {
        $model = $this->model::with([
            'venue'
        ])->where([
            'VenueId' => $venueId
        ]);
        return $model;
    }
}