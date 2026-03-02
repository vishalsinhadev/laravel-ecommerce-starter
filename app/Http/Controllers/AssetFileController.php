<?php
/**
 * @author Vishal Sinha <vishalsinhadev@gmail.com>
 */
namespace App\Http\Controllers;

use App\Http\Traits\ApiResponseTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AssetFileController extends Controller
{
    use ApiResponseTrait;
    
    public function upload(Request $request)
    {
        $this->validate($request, [
            'image' => 'required'
        ]);
        
        $image = $request->file('image');
        $imageFileName = $image->getClientOriginalName();
        $s3 = Storage::disk('s3');
        $filePath = createFilePath("EmailAssets/{$imageFileName}");
        $s3->put($filePath, file_get_contents($image));
        $data = [];
        $data['message'] = "Uploaded: $imageFileName";
        $data['url'] = getBaseImageUrl('EmailAssets/' . $imageFileName);
        return $this->successWithData($data);
    }

    public function list(Request $request)
    {
        $data = [];
        return $this->successWithData($data);
    }
}