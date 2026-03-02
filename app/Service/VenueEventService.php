<?php
namespace App\Service;

use App\Models\VenueEvent;

/**
 *
 * @author Sinha
 *        
 */
class VenueEventService
{

    private $model = VenueEvent::class;

    public function list($request)
    {
        $model = $this->model::search($request->get('q'))->where([
            'venue_id' => $request->get('venue_id')
        ])
            ->latest();
        return $model;
    }

    public function get($id)
    {
        return $this->model::whereId($id)->first();
    }
}