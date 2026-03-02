<?php
/**
 * @author Vishal Sinha <vishalsinhadev@gmail.com>
 */
namespace App\Http\Controllers;

use App\Http\Resources\Food\FoodResource;
use App\Http\Traits\ApiResponseTrait;
use App\Service\FoodService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FoodController extends Controller
{
    use ApiResponseTrait;

    public $service;

    public function __construct(FoodService $venueService)
    {
        $this->service = $venueService;
    }

    public function list(Request $request)
    {
        $data = [];
        $result = $this->service->list($request)->paginate(20);
        $data['result'] = FoodResource::collection($result);
        $data['pagination'] = getPaginationData($result);
        return $this->successWithData($data);
    }

    public function edit(Request $request, $id)
    {
        $data = [];
        $model = $this->service->get($id)->first();
        $image = $this->service->updateImage($model, $request->file('image_file'));
        $model->update([
            'image' => $image
        ]);
        $data['result'] = new FoodResource($model);
        return $this->successWithData($data);
    }

    public function uploadFoodIcon(Request $request, $id)
    {
        // $name = $request->get('name');
        $model = $this->service->get($id)->first();
        $image = $request->file('image');
        if ($image) {
            $imageFileName = $image->getClientOriginalName() . '.' . $image->getClientOriginalExtension();
            $s3 = Storage::disk('s3');
            $filePath = createFilePath("Food/icon/{$imageFileName}");
            $s3->put($filePath, file_get_contents($image));
            $model->update([
                'image_ico' => $imageFileName
            ]);
            return $this->successWithMessage("DONE");
        }
        return $this->successWithMessage("NOT DONE");
    }
}