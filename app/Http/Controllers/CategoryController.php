<?php
/**
 * @author Vishal Sinha <vishalsinhadev@gmail.com>
 */
namespace App\Http\Controllers;

use App\Helper\CategoryTree;
use App\Http\Resources\CategoryResource;
use App\Http\Traits\ApiResponseTrait;
use App\Models\MainCategory;
use App\Service\CategoryService;
use App\Service\ProductService;
use App\Service\UserService;
use App\Service\VenueService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Resources\Category\CategoryListSlugResource;

class CategoryController extends Controller
{
    use ApiResponseTrait;

    public $category;

    public $venue;

    public $user;

    public $product;

    /**
     *
     * @param CategoryService $service
     * @param VenueService $venueService
     */
    public function __construct(CategoryService $service, VenueService $venueService, UserService $userService, ProductService $productService)
    {
        $this->category = $service;
        $this->venue = $venueService;
        $this->user = $userService;
        $this->product = $productService;
    }

    /**
     *
     * @param integer $id
     * @return integer
     */
    public function getCategory($id)
    {
        $data = [];
        $data['status'] = 'OK';
        MainCategory::$wantChild = false;
        $data['result'] = CategoryResource::collection($this->category->getChildByMainCategory($id));
        return $this->successWithData($data);
    }

    /**
     *
     * @param integer $id
     * @return integer
     */

    // @todo Performance
    public function getChildsCategory($id)
    {
        $data = [];
        $data['status'] = 'OK';
        $category = MainCategory::where([
            'MainCatId' => $id
        ])->first();
        if ($category == null) {
            return $this->errorsWithMessage(true, 'Category Not Found', 500);
        }
        $data['parent'] = $this->category->getParentsByCategory($id);

        $childs = DB::table('MainCategory')->select([
            'parent_id',
            'MainCatId',
            'MainCatName',
            'image_file',
            'slug',
            'is_image_optimized'
        ])->get();

        $categoryHierarchy = new CategoryTree();
        $categoryHierarchy->setupItems($childs);
        $structure = $categoryHierarchy->render($id);

        $data['category'] = [
            'MainCatId' => $category->MainCatId,
            'MainCatName' => $category->MainCatName,
            'parent_id' => $category->parent_id,
            'image_file' => $category->image_file == null ? null : getBaseImageUrl("Category/{$category->image_file}"),
            'child' => $structure,
            'slug' => $category->slug
        ]; // new CategoryResource($category);

        // MainCategory::$wantChild = true;

        /**
         * Array
         * (
         * [0] => 1953
         * [1] => 1952
         * [2] => 1986
         * [4] => 2035
         * [6] => 2273
         * )
         */

        // $data['child'] = $structure;//CategoryResource::collection($this->category->getChildByMainCategory($id));

        return $this->successWithData($data);
    }

    /**
     *
     * @param Request $request
     */
    public function getCategoryMenu(Request $request)
    {
        $start = microtime(true);
        $data = [];
        $userPreference = null;
        if ((getLoggedInUserId() != null) || ($request->get('device_token', null) != null)) {
            $start = microtime(true);
            $userPreference = $this->user->getFilterPreference($request);
            $time_elapsed_secs = microtime(true) - $start;
            // echo "User Preference Total Time : " . $time_elapsed_secs;
        }
        if ($userPreference != null) {
            // echo "ok";
            $this->category->userPreference = $userPreference;
            $data = $this->category->getCategoryByUserPreference($request);
        } else {

            $data = $this->category->getCategoryWithoutPreference($request);
            $time_elapsed_secs = microtime(true) - $start;
            // echo "Category Menu Total Time : " . $time_elapsed_secs; //0.087918996810913
        }
        return $this->successWithData($data);
    }
    public function getCategorySlug(Request $request)
    {
        $data = [];
        $model = DB::table('MainCategory')->select([
            'MainCatId',
            'MainCatName',
            'slug',
            'is_image_optimized'
        ])->get();
//         $data['result'] = preg_replace('/\[|\]/', '', collect(CategoryListSlugResource::collection($model))->toJson());
        $array = CategoryListSlugResource::collection($model);
        $data['result'] = (object) json_decode(json_encode($array), FALSE);
        return $this->successWithData($data);
    }
    
    private  $slug = '';
    function getParentsByCategoryStructure($parentId, $append = '/'){
        $cat = MainCategory::where(['MainCatId' => $parentId])->first();
        if ($cat != null){
            $this->slug .= $append . $cat->MainCatName;
            if ($cat->parent_id != 0){
                $this->getParentsByCategoryStructure($cat->parent_id, '/');
            }
        }
        return $this->slug;
    }
    
    public function updateSlug(){
        $models = MainCategory::whereNull('slug')->where('MainCatId', '>', 0)->get();
        foreach ($models as $model){
            $this->slug = $model->MainCatName;
            $parentsStructure = $this->getParentsByCategoryStructure($model->parent_id);
            $parentsStructure = trim( implode('/', array_reverse(explode('/', $parentsStructure))));
            $parentsStructure = strtolower($parentsStructure);
            $parentsStructure = str_replace(' ', '-', $parentsStructure);
            echo ($parentsStructure);
            $model->update([
                'slug' => $parentsStructure
            ]);
        }
        die();
    }
    
    
    
    
}