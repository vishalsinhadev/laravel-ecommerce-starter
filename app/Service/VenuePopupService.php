<?php
namespace App\Service;

use App\Models\VenuePopup;

/**
 *
 * @author Sinha
 *        
 */
class VenuePopupService
{

    private $model = VenuePopup::class;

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

    public function store($request, $id = null)
    {
        $request->merge([
            'button' => json_encode($request->get('button'))
        ]);
        if ($id !== null) {
            $model = $this->model::where([
                'id' => $id,
                'venue_id' => getLoggedInVenueId()
            ])->first();
            if ($model != null) {
                $model->update($request->only([
                    'title',
                    'button',
                    'state_id'
                ]));
                return $model;
            }
        }
        $request->merge([
            'venue_id' => getLoggedInVenueId(),
            'state_id' => $request->get('state_id', 1)
        ]);
        return $this->model::create($request->only([
            'venue_id',
            'title',
            'button',
            'state_id'
        ]));
    }
}