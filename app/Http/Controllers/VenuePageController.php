<?php
/**
 * @author Vishal Sinha <vishalsinhadev@gmail.com>
 */
namespace App\Http\Controllers;

use App\Http\Resources\VenuePageResource;
use App\Http\Traits\ApiResponseTrait;
use App\Service\VenuePageService;

class VenuePageController extends Controller
{
    use ApiResponseTrait;

    public $service;

    public function __construct(VenuePageService $service)
    {
        $this->service = $service;
    }

    public function get($name, $venueId)
    {
        $data = [];
        $model = $this->service->get($name, $venueId);
        if ($model == null) {
            return $this->errorsWithMessage(true, "Page Not Found", 500);
        }
        $data['result'] = new VenuePageResource($model);
        $data['base_link'] = getBaseImageUrl('VenuePage/' . $model->venue_id);
        return $this->successWithData($data);
    }

    public function getHtml($name, $venueId)
    {
        $data = [];
        $model = $this->service->get($name, $venueId);
        if ($model == null) {
            return $this->errorsWithMessage(true, "Page Not Found", 500);
        }
        $baseUrl = getBaseImageUrl('VenuePage/' . $model->venue_id);

        $data['html'] = file_get_contents($baseUrl . '/' . $model->title . '/' . 'index.html');
        return $this->successWithData($data);
    }
}