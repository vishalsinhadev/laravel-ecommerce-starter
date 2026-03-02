<?php
/**
 * @author Vishal Sinha <vishalsinhadev@gmail.com>
 */
namespace App\Http\Controllers;

use App\Http\Resources\VenueEvent\VenueEventResource;
use App\Http\Traits\ApiResponseTrait;
use App\Service\VenueEventService;
use Illuminate\Http\Request;

class VenueEventController extends Controller
{
    use ApiResponseTrait;

    public $service;

    public function __construct(VenueEventService $service)
    {
        $this->service = $service;
    }

    public function list(Request $request)
    {
        $data = [];
        $models = $this->service->list($request);
        $models = $models->paginate();
        $data['result'] = VenueEventResource::collection($models);
        $data['pagination'] = getPaginationData($models);
        $data['event_image'] = getBaseImageUrl("Event/");
        return $this->successWithData($data);
    }

    public function create(Request $request)
    {
        $data = [];
        $this->validate($request, [
            'title' => 'required',
            'event_date' => 'required',
            'start_time' => 'required',
            'end_time' => 'required',
            'image_file' => 'required'
        ]);

        $model = $this->service->store($request);
        $data['result'] = new VenueEventResource($model);
        return $this->successWithData($data);
    }

    public function edit(Request $request, $id)
    {
        $data = [];
        $this->validate($request, [
            'title' => 'required',
            'event_date' => 'required',
            'start_time' => 'required',
            'end_time' => 'required',
            'image_file' => 'required'
        ]);
        $request->merge([
            'venue_id' => getLoggedInVenueId()
        ]);
        $model = $this->service->store($request, $id);
        $data['result'] = new VenueEventResource($model);
        return $this->successWithData($data);
    }
}
