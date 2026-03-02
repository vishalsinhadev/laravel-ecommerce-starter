<?php

namespace App\Http\Traits;

use App\Http\Resources\VenueResource;
use App\Http\Resources\Product\ProductCardResource;
use App\Models\MainCategory;
use App\Models\VenueProduct;
use Illuminate\Http\Request;

trait ProductGroup
{
    public function getTaggedProduct(Request $request, $id)
    {
        $data = [];
        $venueid = $request->get('venue_id');
        $products = $this->product->getTaggedProducts($request, $id);
        $products = $products->groupBy('venueproduct.ProductId')->paginate();
        ProductCardResource::$availableForVenues = $venueid;
        $data['result'] = ProductCardResource::collection($products);
        $data['pagination'] = getPaginationData($products);
        $data['product_image'] = getBaseImageUrl("Product/");
        return $data;
    }

    public function topRated(Request $request)
    {
        $data = [];
        if ($request->get('catid', null) == null) {
            return $this->errorsWithMessage('Required', 'Please Pass Category Id', 500);
        }
        $products = $this->product->getTopRatedProducts($request);
        $categoryProduct = clone $products;

        $categoryProduct = $categoryProduct->select('product.maincatid')
            ->distinct('product.maincatid')
            ->orderBy('product.maincatid', 'asc')
            ->pluck('product.maincatid')
            ->toArray();

        $newTopRatedData = [];
        foreach ($categoryProduct as $datas) {
            $newTopRatedData[] = [
                'id' => $datas
            ];
        }
        $products->where('product.maincatid', $request->get('catid', 1))
            ->groupBy('product.ProductId');
        $products = $products->orderByRaw('average_rating desc')->paginate();
        ProductCardResource::$availableForVenues = $request->get('venue_id');
        $data['result'] = ProductCardResource::collection($products);
        $data['pagination'] = getPaginationData($products);
        $data['product_image'] = getBaseImageUrl("Product/");
        $data['categories'] = $newTopRatedData;
        return $data;
    }

    public function trending(Request $request)
    {
        $data = [];
        if ($request->get('catid', null) == null) {
            return $this->errorsWithMessage('Required', 'Please Pass Category Id', 500);
        }
        $products = $this->product->getTrendingProducts($request);

        // getCustomQuery($products);

        $categoryProduct = clone $products;
        $categoryProduct = $categoryProduct->select('product.maincatid')
            ->distinct('product.maincatid')
            ->orderBy('product.maincatid', 'asc')
            ->pluck('product.maincatid')
            ->toArray();

        $newTrendingData = [];
        foreach ($categoryProduct as $datas) {
            $newTrendingData[] = [
                'id' => $datas
            ];
        }
        $products->where('product.maincatid', $request->get('catid', 1))
            ->groupBy('product.ProductId');
        $products = $products->orderByRaw('product_quantity desc')->paginate();
        ProductCardResource::$availableForVenues = $request->get('venue_id');
        $data['result'] = ProductCardResource::collection($products);
        $data['pagination'] = getPaginationData($products);
        $data['product_image'] = getBaseImageUrl("Product/");
        $data['categories'] = $newTrendingData;
        return $data;
    }

    public function getNewlyAddedProducts(Request $request)
    {
        $data = [];
        $venueid = $request->get('venue_id');

        if ($venueid == null) {
            $venueid = $request->get('venueid');
        }
        $pageSize = $request->get('page-size', 25);
        $getnewlyaddedproducts = $this->product->getNewlyAddedProducts($request);

        $products = $getnewlyaddedproducts->groupBy('venueproduct.ProductId');

        $products = $products->paginate($pageSize);
        ProductCardResource::$availableForVenues = $venueid;
        $data['result'] = ProductCardResource::collection($products);
        $data['pagination'] = getPaginationData($products);
        $data['product_image'] = getBaseImageUrl("Product/");
        return $data;
    }

    function getCategoryCount($results, $catId)
    {
        $count = 0;
        foreach ($results as $result) {
            if ($result->maincatid == $catId) {
                $count = $result->total;
                break;
            }
        }
        return $count;
    }
    function getProductFilterSearch(Request $request)
    {
        $start = microtime(true);
        $data = [];
        $category = $request->get('category', 1);
        $query = $this->product->getCommonQuery($request, 'count')
            ->groupBy('product.maincatid')
            ->get();

        $categories = MainCategory::select([
            'MainCatId',
            'MainCatName',
            'slug'
        ])->where([
            'parent_id' => 0
        ])->get();
        $countCategory = [];
        foreach ($categories as $cat) {
            $countCategory[] = [
                'main_cat_id' => $cat->MainCatId,
                'main_cat_name' => $cat->MainCatName,
                'slug' => $cat->slug,
                'total' => $this->getCategoryCount($query, $cat->MainCatId),
                'venue_type' => $cat->getVenueType()
            ];
        }

        if ($category != -1) {
            $products = $this->product->getBaseFilterQuery($request, $category);
            $products = $products['query'];
            $products = $products->groupBy('product.ProductId');

            // getCustomQuery($products);

            $products = $products->paginate($request->get('page-size', 21));
            ProductCardResource::$availableForVenues = $request->get('venue_id', []);
            $data['result'] = ProductCardResource::collection($products);
            $data['last_page'] = $products->lastPage();
            $data['pagination'] = getPaginationData($products);
            $data['countCategory'] = $countCategory;
            // $data['countVenue'] = $venueCount;
            $data['product_image'] = getBaseImageUrl("Product/");

            if (isArrayNotEmpty($request->get('venue_id', []))) {
                $data['max_price'] = VenueProduct::whereIn('VenueId', $request->get('venue_id', []))->whereIn('ProductId', function ($query) use ($category) {
                    $query->select('ProductId')
                        ->where('maincatid', $category)
                        ->from('product');
                })
                    ->max('venueproduct.price');
            } elseif ($category >= 1) {
                $data['max_price'] = VenueProduct::whereIn('ProductId', function ($query) use ($category) {
                    $query->select('ProductId')
                        ->where('maincatid', $category)
                        ->from('product');
                })->max('venueproduct.price');
            } else {
                $data['max_price'] = VenueProduct::max('venueproduct.price');
            }
        } else {
            $venueQuery = $this->venue->getBaseFilterQuery($request);
            $venue = clone $venueQuery;
            $venueCount = $venueQuery->count();

            $venues = $venue->paginate($request->get('page-size', 21));
            $data['result'] = VenueResource::collection($venues);
            $data['last_page'] = $venues->lastPage();
            $data['pagination'] = getPaginationData($venues);
            $data['countVenue'] = $venueCount;
            $data['venue_image'] = getBaseImageUrl("Venue/");
        }
        $data['execution_time'] = ((microtime(true) - $start) * 1000) . " Milliseconds";

        return $data;
    }
}
