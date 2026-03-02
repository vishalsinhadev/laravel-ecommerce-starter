<?php
namespace App\Models;

use App\Helper\FileHelper;
use App\Helper\MenuTree;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class MainCategory extends Model
{

    public static $wantChild = false;

    public static $wantCustomChild = false;

    public static $childIds = [];

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'MainCategory';

    protected $primaryKey = 'MainCatId';

    protected $fillable = [
        'MainCatName',
        'parent_id',
        'image_file',
        'image_ico',
        'bg_image',
        'order_by_id',
        'slug',
        'is_image_optimized'
    ];

    public function childs()
    {
        return $this->hasMany(MainCategory::class, 'parent_id', 'MainCatId')->orderBy('order_by_id', 'asc');
    }

    public function parent()
    {
        return $this->belongsTo(MainCategory::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(MainCategory::class, 'parent_id', 'MainCatId')->orderBy('order_by_id', 'asc');
    }

    public function childrenRecursive()
    {
        return $this->children()->with('childrenRecursive');
    }

    public static $childIdList = [];

    static public function getChildList($parentId)
    {
        $models = self::where('parent_id', $parentId)->get();
        if ($models != null) {
            foreach ($models as $model) {
                array_push(self::$childIdList, $model->MainCatId);
                self::getChildList($model->MainCatId);
            }
        }
        return self::$childIdList;
    }

    static public function getChildByIds($id)
    {
        // $sql = 'SELECT
        // DISTINCT
        // CONCAT(IFNULL(ggparent.MainCatId,""), "-", IFNULL(gparent.MainCatId,""), "-", IFNULL(parent.MainCatId,"") , "-" , child.MainCatId) id,
        // CONCAT(IFNULL(ggparent.MainCatName,""), "-", IFNULL(gparent.MainCatName,""), "-", IFNULL(parent.MainCatName,"") , "-" , child.MainCatName) name,
        // p.catid as productcatid,
        // child.MainCatId as childid,
        // child.MainCatName as childname,
        // parent.MainCatId as parentid,
        // parent.MainCatName as parentname,
        // gparent.MainCatId as gparentid,
        // gparent.MainCatName as gparentname,
        // ggparent.MainCatId as ggparentid,
        // ggparent.MainCatName as ggparentname
        // FROM
        // MainCategory child
        // INNER JOIN
        // product p ON child.MainCatId = p.catid
        // LEFT JOIN
        // MainCategory parent ON child.parent_id = parent.MainCatId
        // LEFT JOIN
        // MainCategory gparent ON parent.parent_id = gparent.MainCatId
        // LEFT JOIN
        // MainCategory ggparent ON gparent.parent_id = ggparent.MainCatId
        // order by
        // ggparent.MainCatId, gparent.MainCatId, parent.MainCatId, child.MainCatId;
        // where child.parent_id = $id';

        // $results = DB::select($sql);
        if (! is_array($id)) {
            $id = [
                $id
            ];
        }
        $models = self::whereIn('MainCatId', $id)->get();
        // $parents = self::whereIn('parent_id',$ids)->get();
        if ($models !== null) {
            $ids = array();
            foreach ($models as $model) {
                $ids[] = $model->MainCatId;
                $temp = self::getChildList($model->MainCatId, $ids);
                $ids = array_merge($ids, $temp);
            }
            return $ids;
        }
    }

    /**
     *
     * @deprecated
     * @param number $parentId
     * @return NULL[]
     */
    static public function getCategoryMenus($parentId = 0)
    {
        if ($parentId == 0) {
            $categories = self::where([
                'parent_id' => $parentId
            ])->orderBy('MainCatId', 'asc')->get();
        } else {
            $categories = self::where([
                'parent_id' => $parentId
            ])->orderBy('MainCatName', 'asc')->get();
        }

        $menus = [];
        foreach ($categories as $category) {
            $menus[$category->MainCatName . '*.*' . $category->MainCatId] = $category->getSubCategory();
        }
        return $menus;
    }

    /**
     *
     * @deprecated
     */
    function getSubCategory()
    {
        $categories = self::where([
            'parent_id' => $this->MainCatId
        ])->orderBy('MainCatName', 'asc')->get();
        $menus = [];
        foreach ($categories as $category) {
            $subCat = $category->getSubCategory();
            $menus[$category->MainCatName . '*.*' . $category->MainCatId] = $subCat;
        }
        return $menus;
    }

    /**
     *
     * @deprecated
     * @param array $data
     * @param number $type
     * @return mixed
     */
    static public function getParseData($data, $type = 1)
    {
        $data = explode('*.*', $data);
        if ($type == 2) {
            return $data[1];
        }
        return $data[0];
    }

    static public function getMainCategory()
    {
        return self::where([
            'parent_id' => 0
        ])->orderBy('MainCatId', 'asc')->get();
    }

    public function getCategoryImageUrl()
    {
        if ($this->image_file == null) {
            return asset('/assets/images') . '/default.jpg';
        }
        $resize = '';
        if (isset($this->is_image_optimized)) {
            if ($this->is_image_optimized == 1) {
                $resize = 'resize/';
            }
        }
        return FileHelper::getFile("Category/$resize{$this->image_file}");
    }

    public function getFirstLevelCategory($id)
    {
        $model = self::where([
            'MainCatId' => $id
        ])->first();
        if ($model != null) {
            if ($model->parent_id != 0) {
                $this->getFirstLevelCategory($model->parent_id);
            }
            return $model;
        }
        return null;
    }

    public function getFileFromS3()
    {
        if ($this->image_file == null) {
            return null;
        }
        return getBaseImageUrl("Category/{$this->image_file}");
    }

    public function uploadFileToS3($fileName, $file)
    {
        return FileHelper::uploadFileToS3($fileName, $file);
    }

    static public function fixChildChain($childs, $temp, $count = 0, $parent = null)
    {
        if (isset($childs[$count]) || ($parent != null)) {
            $cat = MainCategory::select([
                'parent_id'
            ])->where([
                'MainCatId' => ($parent == null) ? $childs[$count] : $parent
            ])->first();
            if (($cat != null) && ! in_array($cat->parent_id, [
                1,
                2,
                3,
                4,
                5,
                6
            ])) {
                self::$childIds[] = $cat->parent_id;
                self::fixChildChain($childs, $temp, $count, $cat->parent_id);
            } else {
                self::fixChildChain($childs, $temp, ($count + 1), null);
            }
        }

        return array_merge($temp, self::$childIds);
    }

    static public function getChildParentStructure($source, $parent = 0)
    {
        $children = [];

        foreach ($source as $s) {
            $resize = '';
            if (isset($s->is_image_optimized)) {
                if ($s->is_image_optimized == 1) {
                    $resize = 'resize/';
                }
            }
            $children[$s->MainCatId] = [
                'MainCatId' => $s->MainCatId,
                'MainCatName' => html_entity_decode($s->MainCatName),
                'parent_id' => $s->parent_id,
                'image' => $s->image_file == null ? null : getBaseImageUrl('Category/' . "$resize" . $s->image_file),
                'from' => 'category',
                'slug' => $s->slug
            ];
        }

        $nested = array();

        foreach ($children as &$s) {
            if ($s['parent_id'] == $parent) {
                // no parent_id so we put it in the root of the array
                $nested[] = &$s;
            } else {
                $pid = $s['parent_id'];
                if (isset($children[$pid])) {
                    // If the parent ID exists in the source array
                    // we add it to the 'children' array of the parent after initializing it.

                    if (! isset($children[$pid]['child'])) {
                        $children[$pid]['child'] = array();
                    }

                    $children[$pid]['child'][] = &$s;
                }
            }
        }

        return $nested;
    }

    /**
     * SELECT DISTINCT CONCAT_WS(
     * COALESCE(CONCAT(ggparent.MainCatName,"/"),''),
     * COALESCE(CONCAT(gparent.MainCatName,"/"),''),
     * COALESCE(CONCAT(parent.MainCatName,"/"),'') ,
     * child.MainCatName) AS name,
     * p.catid as productcatid,
     * child.MainCatId as childid,
     * child.MainCatName as childname,
     * parent.MainCatId as parentid,
     * parent.MainCatName as parentname,
     * gparent.MainCatId as gparentid,
     * gparent.MainCatName as gparentname,
     * ggparent.MainCatId as ggparentid,
     * ggparent.MainCatName as ggparentname
     * FROM
     * MainCategory child
     * INNER JOIN
     * product p ON child.MainCatId = p.catid
     * LEFT JOIN
     * MainCategory parent ON child.parent_id = parent.MainCatId
     * LEFT JOIN
     * MainCategory gparent ON parent.parent_id = gparent.MainCatId
     * LEFT JOIN
     * MainCategory ggparent ON gparent.parent_id = ggparent.MainCatId
     * order by
     * ggparent.MainCatId, gparent.MainCatId, parent.MainCatId, child.MainCatId
     */
    static public function getAvailableCategoryOfVenue($venueId = null)
    {
        if ($venueId === null) {
            $sql = 'SELECT
                    DISTINCT
                    CONCAT(IFNULL(ggparent.MainCatId,""), "-", IFNULL(gparent.MainCatId,""), "-", IFNULL(parent.MainCatId,"") , "-" , child.MainCatId) id,
                    CONCAT(IFNULL(ggparent.MainCatName,""), "-", IFNULL(gparent.MainCatName,""), "-", IFNULL(parent.MainCatName,"") , "-" , child.MainCatName) name,
                    p.catid as productcatid,
                    child.MainCatId as childid,
                    child.MainCatName as childname,
                    parent.MainCatId as parentid,
                    parent.MainCatName as parentname,
                	gparent.MainCatId as gparentid,
                    gparent.MainCatName as gparentname,
                    ggparent.MainCatId as ggparentid,
                    ggparent.MainCatName as ggparentname
                FROM
                    MainCategory child
                INNER JOIN
                    product p ON child.MainCatId = p.catid
                LEFT JOIN
                    MainCategory parent ON child.parent_id = parent.MainCatId
                LEFT JOIN
                    MainCategory gparent ON parent.parent_id = gparent.MainCatId
                LEFT JOIN
                    MainCategory ggparent ON gparent.parent_id = ggparent.MainCatId
                order by
                    ggparent.MainCatId, gparent.MainCatId, parent.MainCatId, child.MainCatId;';
        } else {
            if (is_array($venueId)) {
                $venueId = join("','", $venueId);
            }
            $sql = 'SELECT
                    DISTINCT
                    CONCAT(IFNULL(ggparent.MainCatId,""), "-", IFNULL(gparent.MainCatId,""), "-", IFNULL(parent.MainCatId,"") , "-" , child.MainCatId) id,
                    CONCAT(IFNULL(ggparent.MainCatName,""), "-", IFNULL(gparent.MainCatName,""), "-", IFNULL(parent.MainCatName,"") , "-" , child.MainCatName) name,
                    p.catid as productcatid,
                    child.MainCatId as childid,
                    child.MainCatName as childname,
                    parent.MainCatId as parentid,
                    parent.MainCatName as parentname,
                	gparent.MainCatId as gparentid,
                    gparent.MainCatName as gparentname,
                    ggparent.MainCatId as ggparentid,
                    ggparent.MainCatName as ggparentname
                FROM
                    MainCategory child
                INNER JOIN
                    product p ON child.MainCatId = p.catid
                INNER JOIN
                    venueproduct vp ON p.ProductId = vp.ProductId and vp.VenueId in (\'' . $venueId . '\')
                LEFT JOIN
                    MainCategory parent ON child.parent_id = parent.MainCatId
                LEFT JOIN
                    MainCategory gparent ON parent.parent_id = gparent.MainCatId
                LEFT JOIN
                    MainCategory ggparent ON gparent.parent_id = ggparent.MainCatId
                order by
                    ggparent.MainCatId, gparent.MainCatId, parent.MainCatId, child.MainCatId;';
        }

        $results = DB::select($sql);

        $arr = [];
        if (! empty($results)) {
            foreach ($results as $result) {
                if ($result->ggparentid != null) {
                    $arr[] = $result->ggparentid;
                }
                if ($result->gparentid != null) {
                    $arr[] = $result->gparentid;
                }
                if ($result->parentid != null) {
                    $arr[] = $result->parentid;
                }
                if ($result->childid != null) {
                    $arr[] = $result->childid;
                }
            }
        }
        $arr = array_unique($arr);
        $source = self::whereIn('MainCatId', $arr)->orderBy('order_by_id', 'asc')->get();
        $childParentStructure = self::getChildParentStructure($source);
        // $menuModels = DB::a();//Menu::get();

        $queryMenu = DB::table('menu');
        if ($venueId != null) {
            $queryMenu = $queryMenu->whereIn('is_for_venue', [
                Menu::YES_FOR_VENUE,
                Menu::FOR_ALL
            ]);
        } else {
            $queryMenu = $queryMenu->whereIn('is_for_venue', [
                Menu::NO_FOR_VENUE,
                Menu::FOR_ALL
            ]);
        }

        $menuModels = $queryMenu->get();

        if ($menuModels != null) {
            $menuTree = new MenuTree();
            $menuTree->setupItems($menuModels);
            $menus = $menuTree->render(null);

            // foreach ($menuModels as $menu) {
            // $menus[] = [
            // 'MainCatId' => $menu->id,
            // 'MainCatName' => $menu->name,
            // 'parent_id' => $menu->parent_id,
            // 'image' => '',
            // 'api' => $menu->api,
            // 'params' => $menu->params,
            // 'child' => [
            // 'MainCatId' => $menu->id,
            // 'MainCatName' => $menu->name,
            // 'parent_id' => $menu->parent_id,
            // 'image' => '',
            // 'api' => $menu->api,
            // 'params' => $menu->params
            // ]
            // ];
            // }
            $childParentStructure = array_merge($childParentStructure, $menus);
        }

        return [
            'ids' => $arr,
            'structure' => $childParentStructure
        ];
    }

    public function getVenueType()
    {
        return 'vendorone';
    }
}