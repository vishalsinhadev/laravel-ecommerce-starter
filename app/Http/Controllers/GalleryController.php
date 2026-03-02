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
use App\Models\GalleryCategory;
use Illuminate\Support\Facades\Storage;
use App\Models\Gallery;

class GalleryController extends Controller
{
    use ApiResponseTrait;

    public $service;

    // public function __construct(GalleryService $service)
    // {
    // $this->service = $service;
    // }
    public function store(Request $request)
    {
        $data = [];
        $catgory = GalleryCategory::where([
            'title' => $request->get('title')
        ])->first();
        if ($catgory == null) {
            $catgory = GalleryCategory::create([
                'title' => $request->get('title')
            ]);
        }
        $images = $request->file('image_file');
        if ($images) {
            foreach ($images as $image) {
                $imageFileName = $image->getClientOriginalName() . '-' . time() . '.' . $image->getClientOriginalExtension();
                $s3 = Storage::disk('s3');
                $filePath = createFilePath("Gallery/{$imageFileName}");
                $s3->put($filePath, file_get_contents($image));

                $title = str_replace("." . $image->getClientOriginalExtension(), '', $imageFileName);

                $banner = Gallery::where([
                    'venue_id' => 0,
                    'title' => $title
                ])->first();

                if ($banner == null) {
                    Gallery::create([
                        'venue_id' => 0,
                        'image' => $imageFileName,
                        'category_id' => $catgory->id,
                        'title' => $title
                    ]);
                } else {
                    $banner->update([
                        'image_file' => $imageFileName
                    ]);
                }
            }
        }
        return $this->successWithData($data);
    }
}