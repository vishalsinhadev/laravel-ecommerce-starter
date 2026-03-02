<?php
namespace App\Service;

use App\Models\MainCategory;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Models\OrdersItems;
use App\Models\Checkin;
use App\Models\Venue;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\MenuProductResource;

/**
 *
 * @author Sinha
 *        
 */
class CategoryService
{

    public $userPreference;

    public static $category = [];

    public function getChildByMainCategory($category_id)
    {
        return MainCategory::where([
            'parent_id' => $category_id
        ])->orderBy('order_by_id', 'DESC')->get();
    }

    function parentsCategory($id)
    {
        $category = MainCategory::where([
            'MainCatId' => $id
        ])->first();
        if ($category != null && ! in_array($category->parent_id, [
            0
        ])) {
            self::$category[] = new CategoryResource($category);
            $this->parentsCategory($category->parent_id);
        } else if ($category != null) {
            self::$category[] = new CategoryResource($category);
        }
        return self::$category;
    }

    public function getParentsByCategory($category_id)
    {
        $data = [];
        $data = $this->parentsCategory($category_id);
        return $data;
    }

    public function getCategoryMenus($parentId = 0)
    {
        return MainCategory::with('childrenRecursive')->where('parent_id', $parentId)->get();
    }

    public function getTopRatedProducts()
    {
        $date = new \DateTime();
        $date->modify('-30 days');
        $formatted_datetime = $date->format('Y-m-d H:i:s');
        $cdatetime = date('Y-m-d H:i:s');

        $productsIds = Checkin::select([
            'ProductId'
        ])->selectRaw('AVG(checkin.Rating) AS average_rating')
            ->whereBetween('created_at', [
            $formatted_datetime,
            $cdatetime
        ])
            ->groupBy('checkin.ProductId')
            ->orderBy('average_rating', 'desc')
            ->pluck('ProductId')
            ->toArray();

        $products = Product::select([
            'product.ProductId',
            'product.Name',
            'product.producervenueid',
            'product.maincatid',
            'product.catid',
            'product.ProductLogo',
            'product.slug',
            'venueproduct.price as vPrice',
            'productformat.format as pformat',
            'venue.Name as venuename',
            'MainCategory.MainCatName as catname',
            'ec.MainCatName as eccatname'
        ])->selectRaw('AVG(checkin.Rating) AS average_rating')/* ->selectRaw('CONCAT(IFNULL(parent.MainCatName,"") , "-" , MainCategory.MainCatName) as customCategoryName')
        */  ->whereIn('product.ProductId', $productsIds)
            ->Join('venueproduct', function ($join) {
            $join->on('product.ProductId', '=', 'venueproduct.ProductId')
                ->where('venueproduct.is_primary', '=', 1);
        })
            ->Join('venue', 'venue.VenueId', '=', 'product.producervenueid', 'left outer')
            ->Join('productformat', 'venueproduct.productformatid', '=', 'productformat.pfID', 'left outer')
            ->Join('MainCategory', 'product.catid', '=', 'MainCategory.MainCatId', 'left outer')
            ->Join('MainCategory as ec', 'product.maincatid', '=', 'ec.MainCatId', 'left outer')
            ->Join('checkin', 'product.ProductId', '=', 'checkin.ProductId', 'left outer')
        /* ->Join('MainCategory as parent', function ($join) {
         $join->on('MainCategory.parent_id', '=', 'parent.MainCatId')
         ->where('MainCategory.MainCatId', '=', 'product.catid');
         }, '', '', 'left outer') */;
        return $products;
    }

    public function getTrendingProducts()
    {
        $date = new \DateTime();
        $date->modify('-30 days');
        $formatted_datetime = $date->format('Y-m-d H:i:s');
        $cdatetime = date('Y-m-d H:i:s');

        $trendingProductsIds = OrdersItems::select([
            'pid'
        ])->selectRaw('COUNT(quantity) AS product_quantity')
            ->whereBetween('created_at', [
            $formatted_datetime,
            $cdatetime
        ])
            ->orderByRaw('product_quantity desc')
            ->groupBy('orderitems.pid')
            ->pluck('pid')
            ->toArray();

        // dd($trendingProductsIds);

        $products = Product::select([
            'product.ProductId',
            'product.Name',
            'product.producervenueid',
            'product.maincatid',
            'product.catid',
            'product.ProductLogo',
            'product.slug',
            'venueproduct.price as vPrice',
            'productformat.format as pformat',
            'venue.Name as venuename',
            'MainCategory.MainCatName as catname',
            'ec.MainCatName as eccatname'
        ])->selectRaw('AVG(checkin.Rating) AS average_rating')/* ->selectRaw('CONCAT(IFNULL(parent.MainCatName,"") , "-" , MainCategory.MainCatName) as customCategoryName') */
        ->whereIn('product.ProductId', $trendingProductsIds)
            ->Join('venueproduct', function ($join) {
            $join->on('product.ProductId', '=', 'venueproduct.ProductId')
                ->where('venueproduct.is_primary', '=', 1);
        })
            ->Join('venue', 'venue.VenueId', '=', 'product.producervenueid', 'left outer')
            ->Join('productformat', 'venueproduct.productformatid', '=', 'productformat.pfID', 'left outer')
            ->Join('MainCategory', 'product.catid', '=', 'MainCategory.MainCatId', 'left outer')
            ->Join('MainCategory as ec', 'product.maincatid', '=', 'ec.MainCatId', 'left outer')
            ->Join('checkin', 'product.ProductId', '=', 'checkin.ProductId', 'left outer')
        /* ->Join('MainCategory as parent', function ($join) {
         $join->on('MainCategory.parent_id', '=', 'parent.MainCatId')
         ->where('MainCategory.MainCatId', '=', 'product.catid');
         }, '', '', 'left outer') */;

        // select `product`.*, `venueproduct`.`price` as `vPrice` from `product` inner join `venueproduct` on `product`.`ProductId`
        // = `venueproduct`.`ProductId` and `venueproduct`.`is_primary` = '1' where `product`.`ProductId` in
        // ('5e0ecc00-8011-11ea-8637-8bb070efcebb', 'b48830c0-752d-11ea-8376-2f956810eaf6') and `VenueId` in
        // ('2271f309-ee7e-11e9-8f17-06b38d350656')

        // select `product`.`ProductId`, `venueproduct`.`price` as `vPrice`, `venueproduct`.`ProductId`,
        // `venueproduct`.`is_primary`, `orderitems`.`pid`, `orderitems`.`created_at` from `product` inner join `venueproduct` on
        // `product`.`ProductId` = `venueproduct`.`ProductId` and `venueproduct`.`is_primary` = '1' inner join `orderitems` on
        // `product`.`ProductId` = `orderitems`.`pid` and `orderitems`.`created_at` between '2020-06-25 10:13:35' and '2020-07-25
        // 10:13:35'

        // $products = Product::select([
        // 'product.ProductId',
        // 'venueproduct.price as vPrice',
        // 'venueproduct.ProductId',
        // 'venueproduct.is_primary',
        // 'orderitems.pid',
        // 'orderitems.created_at'
        // ])->Join('venueproduct', function ($join) use ($formatted_datetime, $cdatetime) {
        // $join->on('product.ProductId', '=', 'venueproduct.ProductId')
        // ->where('venueproduct.is_primary', '=', 1);
        // })
        // ->Join('orderitems', function ($join) use ($formatted_datetime, $cdatetime) {
        // $join->on('product.ProductId', '=', 'orderitems.pid')
        // ->whereBetween('orderitems.created_at', [
        // $formatted_datetime,
        // $cdatetime
        // ]);
        // });

        // $builder = $products;
        // $addSlashes = str_replace('?', "'?'", $builder->toSql());
        // $r = vsprintf(str_replace('?', '%s', $addSlashes), $builder->getBindings());
        // print_r($r);
        // die('okok');

        return $products;
    }
}