<?php
/**
 * @author Vishal Sinha <vishalsinhadev@gmail.com>
 */
namespace App\Http\Controllers;

use App\Http\Resources\VenuePopupResource;
use App\Http\Traits\ApiResponseTrait;
use App\Service\VenuePopupService;
use Illuminate\Http\Request;

class VenuePopupController extends Controller
{

    use ApiResponseTrait;

    public $service;

    public function __construct(VenuePopupService $service)
    {
        $this->service = $service;
    }

    public function list(Request $request)
    {
        $data = [];
        $models = $this->service->list($request);
        $models = $models->first();
        $data['result'] = new VenuePopupResource($models);

        return $this->successWithData($data);
    }

    public function create(Request $request)
    {
        $data = [];
        $this->validate($request, [
            'title' => 'required',
            'button' => 'required'
        ]);

        $model = $this->service->store($request);
        $data['result'] = new VenuePopupResource($model);
        return $this->successWithData($data);
    }

    public function get(Request $request, $id)
    {
        $data = [];
        $model = $this->service->get($id);
        $data['result'] = new VenuePopupResource($model);
        return $this->successWithData($data);
    }

    public function edit(Request $request, $id)
    {
        $data = [];
        $this->validate($request, [
            'text' => 'required'
        ]);
        $request->merge([
            'venue_id' => getLoggedInVenueId()
        ]);
        $model = $this->service->store($request, $id);
        $data['result'] = new VenuePopupResource($model);
        return $this->successWithData($data);
    }
}
