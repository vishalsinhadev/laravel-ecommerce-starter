<?php
namespace App\Service;

use App\Models\Food;
use App\Helper\FileHelper;
use Illuminate\Support\Facades\Storage;

/**
 *
 * @author Sinha
 *        
 */
class FoodService
{

    private $model = Food::class;

    public function list($request)
    {
        $model = $this->model::search($request->get('q'));
        return $model;
    }
    
    public function get($id)
    {
        $model = $this->model::whereId($id);
        return $model;
    }

    public function updateImage($model, $image)
    {
        if ($image) {
            if ($model->image != null) {
                FileHelper::removeFileInS3("Food/$model->image");
            }
            $imageFileName = $image->getClientOriginalName() . '-' . time() . '.' . $image->getClientOriginalExtension();
            $s3 = Storage::disk('s3');
            $filePath = createFilePath("Food/{$imageFileName}");

            $s3->put($filePath, file_get_contents($image));
            $model->image = $imageFileName;
            return $imageFileName;
        }
        return $model->image;
    }
}