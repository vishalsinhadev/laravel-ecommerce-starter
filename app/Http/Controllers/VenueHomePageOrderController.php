<?php
/**
 * @author Vishal Sinha <vishalsinhadev@gmail.com>
 */
namespace App\Http\Controllers;

use App\Http\Resources\VenueHomePageOrder\VenueHomePageOrderResource;
use App\Http\Traits\ApiResponseTrait;
use App\Service\VenueHomePageOrderService;
use App\Models\Venue;
use App\Models\VenueHomePageOrder;

class VenueHomePageOrderController extends Controller
{
    use ApiResponseTrait;

    public $service;

    public function __construct(VenueHomePageOrderService $service)
    {
        $this->service = $service;
    }

    public function list($venueId)
    {
        $data = [];
        $venue = Venue::where([
            'VenueId' => $venueId
        ])->first();
        $models = $this->service->list($venueId);
        $models = $models->paginate();
        // VenueHomePageOrderResource::$removeKeys = [
        // 'VenueId',
        // 'BannerId',
        // 'OrderNumber'
        // ];
        $data['result'] = VenueHomePageOrderResource::collection($models);
        $data['pagination'] = getPaginationData($models);
        $data['venue'] = [
            'logo' => $venue != null ? $venue->getFileFromS3() : null,
            'venue_name' => $venue != null ? $venue->Name : null
        ];
        return $this->successWithData($data);
    }
}