<?php

/**
 * @author Vishal Sinha <vishalsinhadev@gmail.com>
 */

namespace App\Http\Controllers;

use App\Http\Resources\Banner\BannerListResource;
use App\Http\Traits\ApiResponseTrait;
use App\Models\BannerGroups;
use App\Service\BannerSettingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BannerSettingController extends Controller
{
    use ApiResponseTrait;

    public $service;

    public function __construct(BannerSettingService $service)
    {
        $this->service = $service;
    }

    public function list(Request $request)
    {
        $data = [];
        $models = BannerGroups::where([
            'venue_id' => $request->get('venue_id')
        ])->groupBy('group_id');
        $models = $models->paginate();
        $data['result'] = BannerListResource::collection($models);
        // $data['result'] = BannerSettingResource::collection($models);
        $data['max_order'] = DB::select('select MAX(display_order) as max from banner_settings');
        $data['pagination'] = getPaginationData($models);
        return $this->successWithData($data);
    }

    public function listByGroupId(Request $request)
    {
        $data = [];
        $models = BannerGroups::where([
            'group_id' => $request->get('group_id')
        ]);
        $models = $models->paginate();
        $data['result'] = BannerListResource::collection($models);
        $data['pagination'] = getPaginationData($models);
        return $this->successWithData($data);
    }

    //     public function list(Request $request)
    //     {
    //         $data = [];
    //         $models = $this->service->list($request)->paginate();
    //         $data['result'] = BannerSettingResource::collection($models);
    //         $data['pagination'] = getPaginationData($models);
    //         return $this->successWithData($data);
    //     }
}
