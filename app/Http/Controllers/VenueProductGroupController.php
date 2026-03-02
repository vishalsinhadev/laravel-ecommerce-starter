<?php

/**
 * @author Vishal Sinha <vishalsinhadev@gmail.com>
 */

namespace App\Http\Controllers;

use App\Http\Controllers\ProductController;
use App\Http\Resources\VenueHomePageOrder\CategoryListResource;
use App\Http\Resources\VenueProductGroup\VenueProductGroupResource;
use App\Http\Traits\ApiResponseTrait;
use App\Models\VenueProductGroup;
use App\Service\VenueProductGroupService;
use Illuminate\Http\Request;
use App\Models\VenueHomePageOrder;
use App\Http\Resources\VenueProductGroup\VenueProductGroupListResource;
use App\Http\Traits\ProductGroup;
use App\Models\Venue;
use App\Service\ProductService;
use App\Service\VenueService;

class VenueProductGroupController extends Controller
{
    use ApiResponseTrait, ProductGroup;

    public $service;

    public $model;

    public $product;

    public $venue;

    public function __construct(VenueProductGroupService $service, ProductService $pservice, VenueService $venueService)
    {
        $this->service = $service;
        $this->model = VenueProductGroup::class;
        $this->product = $pservice;
        $this->venue = $venueService;
    }

    public function list(Request $request)
    {
        $data = [];
        $models = $this->service->list($request);
        $models = $models->paginate(10);
        $data['result'] = VenueProductGroupResource::collection($models);
        $data['pagination'] = getPaginationData($models);
        return $this->successWithData($data);
    }

    public function detail($id)
    {
        $data = [];
        $model = $this->service->get($id);
        if ($model == null) {
            return $this->errorsWithMessage(true, 'Not Found', 500);
        }
        $data['result'] = new VenueProductGroupResource($model);
        return $this->successWithData($data);
    }
    public function get(Request $request, $id)
    {
        $venueId = $request->get('venue_id');
        if (is_numeric($venueId)) {
            $venue = Venue::where([
                'venue_id_integer' => $venueId
            ])->first();
            if ($venue == null) {
                return $this->errorsWithMessage(true, 'Venue Not Found', 500);
            }
            $venueId = $venue->VenueId;
        }
        $model = VenueProductGroup::where([
            'ProductGroupId' => $id,
            'VenueId' => $venueId
        ])->first();

        if ($model == null) {
            return $this->errorsWithMessage(true, 'Not Found', 500);
        }
        if ($model != null) {
            if ($model->ProductGroupType == VenueProductGroup::CATEGORY_TYPE) {
                $data['product_group'] = new VenueProductGroupResource($model);
                $data['result'] = CategoryListResource::collection($model->getCategoriesListV2());
                return $this->successWithData($data);
            }
            $api = $model->api_uri;
            $params = $model->ProductListURL;
            $params = str_replace('?', '', $params);
            $req = explode('&', $params);
            $prequest = new Request();
            $prequest->merge([], $req);
            if ($model->ProductGroupType == VenueProductGroup::PRODUCT_TYPE) {
                if (stripos($api, "filter") !== false) {
                    $data = $this->getProductFilterSearch($prequest);
                    $data['product_group'] = new VenueProductGroupResource($model);
                    return $this->successWithData($data);
                }
                if (stripos($api, "get-newly-added-products") !== false) {

                    $data = $this->getNewlyAddedProducts($prequest);
                    $data['product_group'] = new VenueProductGroupResource($model);
                    return $this->successWithData($data);
                }
                if (stripos($api, "top-rated") !== false) {
                    $data = $this->topRated($prequest);
                    $data['product_group'] = new VenueProductGroupResource($model);
                    return $this->successWithData($data);
                }
                if (stripos($api, "trending") !== false) {
                    $data = $this->trending($prequest);
                    $data['product_group'] = new VenueProductGroupResource($model);
                    return $this->successWithData($data);
                }
            }
            if ($model->ProductGroupType == VenueProductGroup::TAG_PRODUCT_LIST) {
                if (stripos($api, "tagged-products") !== false) {
                    $ids = explode('/', $api);
                    $taggedId = end($ids);
                    $data = $this->getTaggedProduct($prequest, $taggedId);
                    $data['product_group'] = new VenueProductGroupResource($model);
                    return $this->successWithData($data);
                }
            }
        }
    }
}
