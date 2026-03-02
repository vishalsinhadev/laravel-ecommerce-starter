<?php
namespace App\Service;

use App\Helper\FileHelper;
use App\Models\Country;
use Illuminate\Support\Facades\Storage;

/**
 *
 * @author Sinha
 *        
 */
class CountryService
{

    private $model = Country::class;

    public function list($request)
    {
        $model = $this->model::search($request->get('q'));
        return $model;
    }

    public function get($id)
    {
        $model = $this->model::where([
            'id' => $id
        ])->orWhere([
            'country_name' => $id
        ]);
        return $model;
    }

    public function updateImage($model, $image)
    {
        if ($image) {
            if ($model->image != null) {
                FileHelper::removeFileInS3("Country/$model->image");
            }
            $imageFileName = $image->getClientOriginalName();
            $s3 = Storage::disk('s3');
            $filePath = createFilePath("Country/{$imageFileName}");

            $s3->put($filePath, file_get_contents($image));
            $model->image = $imageFileName;
            return $imageFileName;
        }
        return $model->image;
    }
}