<?php
/**
 * @author Vishal Sinha <vishalsinhadev@gmail.com>
 */
namespace App\Http\Controllers;

use App\Http\Resources\VenuePopupResource;
use App\Http\Traits\ApiResponseTrait;
use App\Service\VenuePopupService;
use Illuminate\Http\Request;
use App\Service\VenueEmailSubcriberService;
use App\Http\Resources\VenueEmailSubcriberResource;

class VenueEmailSubscriberController extends Controller
{
    use ApiResponseTrait;

    public $service;

    public function __construct(VenueEmailSubcriberService $service)
    {
        $this->service = $service;
    }

    public function list(Request $request)
    {
        $data = [];
        $models = $this->service->list($request);
        $models = $models->paginate();
        $data['result'] = VenueEmailSubcriberResource::collection($models);
        $data['pagination'] = getPaginationData($models);
        return $this->successWithData($data);
    }

    public function create(Request $request)
    {
        $data = [];
        $this->validate($request, [
            'email' => 'required|unique:venue_email_subscribers,email,' . $request->id,
            // 'name' => 'required',
            // 'phone' => 'required',
            'venue_id' => 'required'
        ]);

        $model = $this->service->store($request);
        $data['result'] = new VenueEmailSubcriberResource($model);
        return $this->successWithData($data);
    }

    public function edit(Request $request, $id)
    {
        return;
        $data = [];
        $this->validate($request, [
            'email' => 'required|unique:venue_email_subscribers,email,' . $request->id
            // 'name' => 'required',
            // 'phone' => 'required'
        ]);
        $request->merge([
            'venue_id' => getLoggedInVenueId()
        ]);
        $model = $this->service->store($request, $id);
        $data['result'] = new VenueEmailSubcriberResource($model);
        return $this->successWithData($data);
    }
}
