<?php
/**
 * @author Vishal Sinha <vishalsinhadev@gmail.com>
 */
namespace App\Service;

use App\Models\VenuePage;

class VenuePageService
{

    private $model = VenuePage::class;

    public function get($name, $venueId)
    {
        return $this->model::where([
            'title' => $name,
            'venue_id' => $venueId
        ])->first();
    }
}