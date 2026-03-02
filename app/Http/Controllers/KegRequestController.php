<?php
/**
 * @author Vishal Sinha <vishalsinhadev@gmail.com>
 */
namespace App\Http\Controllers;

use App\Http\Traits\ApiResponseTrait;
use App\Service\BannerSettingService;
use Illuminate\Http\Request;
use App\Service\KegRequestService;
use App\Models\Format;
use App\Http\Resources\Format\FormatResource;
use App\Models\EmailQueue;
use App\Models\Venue;
use App\Models\BizUsers;

class KegRequestController extends Controller
{
    use ApiResponseTrait;

    public $service;

    public function __construct(KegRequestService $service)
    {
        $this->service = $service;
    }

    public function create(Request $request)
    {
        $this->validate($request, [
            'product_name' => 'required',
            'name' => 'required',
            'email' => 'required',
            'phone_no' => 'required',
            'keg_size' => 'required',
            'venue_id' => 'required',
            'by_date' => 'required'
        ]);
        $venue = Venue::where([
            'VenueId' => $request->get('venue_id')
        ])->first();
        if ($venue == null) {
            return $this->errorsWithMessage(true, 'Invalid Venue', 500);
        }
        $venueAdmin = BizUsers::where([
            'venueid' => $venue->VenueId,
            'biz_users_role' => 1
        ])->first();
        if ($venueAdmin == null) {
            return $this->errorsWithMessage(true, 'Venue Admin Not Found', 500);
        }
        $models = $this->service->create($request);
        EmailQueue::add([
            'view' => 'mails.keg-request',
            'data' => [
                'data' => $models
            ],
            'subject' => "Keg Request",
            'to_email' => $models->email,
            'to_name' => $models->name,
            'cc_email' => $venueAdmin->email,
            'cc_name' => $venueAdmin->name,
            'bcc_email' => '',
            'bcc_name' => ''
        ]);

        return $this->successWithData($models);
    }

    public function formats()
    {
        $data = [];
        $models = Format::where([
            'is_keg' => 1
        ])->paginate();
        $data['result'] = FormatResource::collection($models);
        $data['pagination'] = getPaginationData($models);
        return $this->successWithData($data);
    }
}