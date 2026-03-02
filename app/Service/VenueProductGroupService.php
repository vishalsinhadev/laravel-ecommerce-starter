<?php
namespace App\Service;

use App\Models\VenueProductGroup;

/**
 *
 * @author Sinha
 *        
 */
class VenueProductGroupService
{

    private $model = VenueProductGroup::class;

    public function list($request)
    {
        $venueId = getLoggedInVenueId();
        $orderBy = $request->get('order_by', 'date');
        $model = $this->model::search($request->get('search'))->with([
            'venue'
        ])->where([
            'VenueId' => $venueId
        ]);
        if ($orderBy == 'date') {
            $model = $model->orderBy('created_at', 'DESC');
        }
        if ($orderBy == 'name_asc') {
            $model = $model->orderBy('ProductGroupName', 'ASC');
        }
        if ($orderBy == 'name_desc') {
            $model = $model->orderBy('ProductGroupName', 'DESC');
        }
        return $model;
    }

    public function get($id)
    {
        $model = $this->model::where([
            'ProductGroupId' => $id
        ])->first();
        return $model;
    }
}