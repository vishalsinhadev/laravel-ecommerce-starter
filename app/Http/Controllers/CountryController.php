<?php
/**
 * @author Vishal Sinha <vishalsinhadev@gmail.com>
 */
namespace App\Http\Controllers;

use App\Http\Resources\Country\CountryResource;
use App\Http\Traits\ApiResponseTrait;
use App\Service\CountryService;
use Illuminate\Http\Request;

class CountryController extends Controller
{
    use ApiResponseTrait;

    public $service;

    public function __construct(CountryService $service)
    {
        $this->service = $service;
    }

    public function edit(Request $request, $id)
    {
        $data = [];
        $model = $this->service->get($id)->first();
        $image = $this->service->updateImage($model, $request->file('image_file'));
        $model->update([
            'image' => $image
        ]);
        $data['result'] = new CountryResource($model);
        return $this->successWithData($data);
    }
}
