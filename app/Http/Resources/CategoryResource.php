<?php
namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use App\Models\MainCategory;

class CategoryResource extends JsonResource
{

    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            "MainCatId" => $this->MainCatId,
            "MainCatName" => $this->MainCatName,
            "image" => $this->getFileFromS3(),
            "wantChild" => MainCategory::$wantChild,
            $this->mergeWhen(MainCategory::$wantChild, [
                "child" => $this->children ? CategoryResource::collection($this->children) : null
            ]),
            $this->mergeWhen(MainCategory::$wantCustomChild, [
                "child" => $this->children ? CategoryResource::collection(MainCategory::select([
                    'MainCatId',
                    'MainCatName',
                    'parent_id',
                    'image_file'
                ])->where([
                    'parent_id' => $this->MainCatId
                ])
                    ->whereIn('MainCatId', MainCategory::$childIds)
                    ->get()) : null
            ]),
            "order_by" => $this->order_by_id,
            'parent_id' => $this->parent_id
        ];
    }
}
