<?php
namespace App\Service;

use App\Models\VenueEmailSubcriber;

/**
 *
 * @author Sinha
 *        
 */
class VenueEmailSubcriberService
{

    private $model = VenueEmailSubcriber::class;

    public function list($request)
    {
        $model = $this->model::search($request->get('q'))->where([
            'venue_id' => getLoggedInVenueId()
        ])->latest();
        return $model;
    }

    public function get($id)
    {
        return $this->model::whereId($id)->first();
    }

    public function store($request, $id = null)
    {
        if ($id !== null) {
            $model = $this->model::where([
                'id' => $id,
                'venue_id' => $request->get('venue_id')
            ])->first();
            if ($model != null) {
                $model->update($request->only([
                    'name',
                    'email',
                    'phone'
                ]));
                return $model;
            }
        }

        return $this->model::create($request->only([
            'venue_id',
            'name',
            'email',
            'phone'
        ]));
    }
}