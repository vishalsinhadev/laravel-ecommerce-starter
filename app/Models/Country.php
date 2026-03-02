<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Country extends Model
{

    public $timestamps = false;

    protected $table = 'countries';

    protected $fillable = [
        'country_code',
        'country_name',
        'image'
    ];

    public function getFileFromS3()
    {
        if ($this->image != null) {
            return getBaseImageUrl("Country/{$this->image}");
        }
        return null;
    }

    static public function getCountryMenus($parentId = 0)
    {
        $categories = self::where([
            'parent_id' => $parentId
        ])->orderBy('MainCatId', 'asc')->get();
        $menus = [];
        foreach ($categories as $category) {
            $menus[$category->MainCatName . '*.*' . $category->MainCatId] = $category->getSubCategory();
        }
        return $menus;
    }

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

    static public function getParseData($data, $type = 1)
    {
        $data = explode('*.*', $data);
        if ($type == 2) {
            return $data[1];
        }
        return $data[0];
    }
}
