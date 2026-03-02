<?php
namespace App\Service;

use App\Http\Resources\ProductResource;
use App\Http\Resources\VenueResource;
use App\Http\Resources\Product\ProductSearchResource;
use App\Http\Resources\Venue\VenueSearchResource;
use App\Models\MainCategory;
use App\Models\Product;
use App\Models\RecentSearch;
use App\Models\Venue;
use App\Models\VenueProduct;
use App\Http\Resources\ProductFilterResource;

/**
 *
 * @author Sinha
 *        
 */
class ProductService
{

    public function getSearchResultv2($search, $catId = null)
    {
        $productQuery = Product::with('venue')->select([
            'product.id',
            'product.slug',
            'product.ProductId',
            'product.Name',
            'product.maincatid',
            'product.producervenueid',
            'product.ProductLogo',
            'product.is_image_optimized',
            'ec.MainCatName as eccatname'
        ])
            ->Join('MainCategory as ec', 'product.maincatid', '=', 'ec.MainCatId', 'left outer')
            ->search($search, null, true);
        if ($catId != null) {
            $productQuery = $productQuery->where([
                'product.maincatid' => $catId
            ]);
        }

        $product = $productQuery->limit(3)->get();
        $venueQuery = Venue::select([
            'venue.VenueId',
            'venue.Name',
            'venue.venuetype'
        ])->search($search, null, true);
        $venue = $venueQuery->limit(3)->get();
        return [
            'product' => ProductSearchResource::collection($product),
            'product_count' => $productQuery->count(),
            'venue' => VenueSearchResource::collection($venue),
            'venue_count' => $venueQuery->count()
        ];
    }

    public function getSearchResult($request)
    {
        $search = $request->q;
        $venueQuery = Venue::search($search, null, true);
        $VenueIds = [];
        if ($request->get('type', 'global') == 'local') {
            $lat = $request->get('lat');
            $lng = $request->get('lng');
            $radius = $request->get('radius');
            $VenueIds = Venue::getNearestVenues($lat, $lng, $radius)->toArray();
            $venueQuery = $venueQuery->whereIn('VenueId', $VenueIds);
        }
        $searchResults = [];
        $baseQuery = $this->getBaseSearchQuery($search, $VenueIds);
        $venue = clone $venueQuery;
        $venueCount = clone $venueQuery;
        $productresult = $baseQuery->take(3)->get();
        $venueResult = $venue->take(3)->get();
        $searchResults['products'] = $productresult;
        $searchResults['productsResult'] = ProductResource::collection($productresult);
        $searchResults['venue'] = $venueResult;
        $searchResults['venueResult'] = VenueResource::collection($venueResult);
        $searchResults['productCount'] = $baseQuery->count();
        $searchResults['venueCount'] = $venueCount->count();
        return $searchResults;
    }

    public function getBaseSearchQuery($search, $VenueIds = [])
    {
        $q = Product::search($search, null, true)->with('venue')->select([
            'product.Name',
            'product.producervenueid',
            'product.ProductId',
            'product.ProductLogo',
            // 'venue.Name as venuename',
            'product.id',
            'product.slug',
            'product.catid'
        ]);
        if (count($VenueIds) > 0) {
            $q->whereIn('producervenueid', $VenueIds);
        }
        return $q;
    }

    public function getCommonQuery($request, $baseFor = 'results')
    {
        $userId = getLoggedInUserId();

        if ($baseFor == 'results') {
            $products = Product::select([
                'product.ProductId',
                'product.Name',
                'product.maincatid',
                'product.catid',
                'product.producervenueid',
                'product.ProductLogo',
                'product.slug',
                'product.id',
                'venue.Name as venuename',
                'MainCategory.MainCatName as catname',
                'ec.MainCatName as eccatname',
                'favoriteproduct.UserId as isFav',
                'venueproduct.price as vPrice',
                'productformat.format as pformat'
            ])->selectRaw('AVG(checkin.Rating) AS average_rating')
                ->Join('venue', 'venue.VenueId', '=', 'product.producervenueid', 'left outer')
                ->Join('favoriteproduct', function ($join) use ($userId) {
                $join->on('product.ProductId', '=', 'favoriteproduct.ProductId')
                    ->where('favoriteproduct.UserId', '=', $userId);
            }, '', '', 'left outer')
                ->Join('MainCategory', 'product.catid', '=', 'MainCategory.MainCatId', 'left outer')
                ->Join('MainCategory as ec', 'product.maincatid', '=', 'ec.MainCatId', 'left outer')
                ->Join('venueproduct', function ($join) {
                $join->on('product.ProductId', '=', 'venueproduct.ProductId')
                    ->where('venueproduct.is_primary', '=', 1);
            }, '', '', 'left outer')
                ->Join('productformat', 'venueproduct.productformatid', '=', 'productformat.pfID', 'left outer');

            $products = $products->Join('checkin', 'product.ProductId', '=', 'checkin.ProductId', 'left outer');
        } else {
            $products = Product::select([
                'product.maincatid'
            ])->selectRaw('COUNT(DISTINCT product.ProductId) as total')
                ->Join('venue', 'venue.VenueId', '=', 'product.producervenueid', 'left outer')
                ->Join('MainCategory', 'product.catid', '=', 'MainCategory.MainCatId', 'left outer')
                ->Join('MainCategory as ec', 'product.maincatid', '=', 'ec.MainCatId', 'left outer')
                ->Join('venueproduct', function ($join) {
                $join->on('product.ProductId', '=', 'venueproduct.ProductId')
                    ->where('venueproduct.is_primary', '=', 1);
            }, '', '', 'left outer')
                ->Join('productformat', 'venueproduct.productformatid', '=', 'productformat.pfID', 'left outer');
            $products = $products->Join('checkin', 'product.ProductId', '=', 'checkin.ProductId', 'left outer');
        }

        if ($request->get('lat', null) != null && $request->get('lng', null) != null && $request->get('radius', null) != null) {
            $lat = $request->get('lat');
            $lng = $request->get('lng');
            $radius = $request->get('radius');
            $VenueIds = Venue::getNearestVenues($lat, $lng, $radius)->toArray();

            $products->whereIn('venueproduct.VenueId', $VenueIds);
        }
        if ($request->has('q')) {
            $search = $request->get('q');

            if ($search != '') {
                $productsIds = Product::select([
                    'product.id'
                ])->search($search, null, true)
                    ->pluck('product.id')
                    ->toArray();

                $products->whereIn('product.id', $productsIds);
                if ($request->get('sortby', '') == '' && ! $request->ajax() && $productsIds != null) {
                    // $data['first'] = $productsIds[0] ?? null;
                    $ids_ordered = implode(',', $productsIds);
                    $products->orderByRaw("FIELD(product.id, $ids_ordered)");
                    $this->handleRecentSearch($request);
                }
            }
        }
        if ($request->has('category_id') && isArrayNotEmpty($request->get('category_id', []))) {
            $cat = MainCategory::getChildByIds($request->get('category_id'));
            $products->whereIn('product.catid', $cat);
        }
        if ($request->has('country') && isArrayNotEmpty($request->get('country', []))) {
            $products->whereIn('venue.Country', $request->get('country'));
        }
        if ($request->has('state') && isArrayNotEmpty($request->get('state', []))) {
            $products->whereIn('venue.State', $request->get('state'));
        }
        if ($request->has('city') && isArrayNotEmpty($request->get('city', []))) {
            $products->whereIn('venue.City', $request->get('city'));
        }
        if ($request->has('abvvalue')) {
            if (strpos($request->get('abvvalue'), '-') != false) {
                list ($min, $max) = explode('-', $request->get('abvvalue'));
                if (isset($min) && isset($max)) {
                    $products->whereRaw('cast(product.ABV as decimal(5,2)) between "' . $min . '" and "' . $max . '"')
                        ->whereNotNull('product.ABV')
                        ->where('product.ABV', '!=', '')
                        ->where('product.ABV', '!=', 'No ABV');
                }
            }
        }

        if ($request->has('brewery_id') && isArrayNotEmpty($request->get('brewery_id', []))) {
            $products->whereIn('product.producervenueid', $request->get('brewery_id'));
        }
        if ($request->has('venue_id') && isArrayNotEmpty($request->get('venue_id', []))) {
            if ($request->get('q', '') == '') {
                $products->whereIn('venueproduct.VenueId', $request->get('venue_id'));
            }
        }
        if ($request->has('rating') && ($request->get('rating', '') != '') && ($request->get('rating', '') != 0)) {
            $products->where('checkin.Rating', '>=', $request->get('rating'));
        }
        if ($request->has('min') && ($request->get('min', '') != '') && ($request->get('min') != 0)) {
            $products->where('venueproduct.Price', '>=', $request->get('min'));
        }
        if ($request->has('max') && ($request->get('max', '') != '') && ($request->get('max') != 500)) {
            $products->where('venueproduct.Price', '<=', $request->get('max'));
        }
        return $products;
    }

    public function getBaseFilterQuery($request, $category)
    {
        $data = [];
        $products = $this->getCommonQuery($request);

        if ($request->get('sortby', '') == '') {
            if ($request->get('q', '') == '') {
                $products->orderBy('venueproduct.stockqty', 'desc');
            }
        }
        if ($request->has('sortby')) {
            $sortBy = $request->get('sortby');
            switch ($sortBy) {
                case 'newproduct':
                    $products->where('venueproduct.Price', '>', 0);
                    $products->orderBy('venueproduct.created_at', 'DESC');
                    break;
                case 'pricelowhigh':
                    $products->where('venueproduct.Price', '>', 0);
                    $products->orderBy('venueproduct.Price', 'ASC');
                    break;
                case 'pricehighlow':
                    $products->where('venueproduct.Price', '>', 0);
                    $products->orderBy('venueproduct.Price', 'DESC');
                    break;
                case 'nameaz':
                    $products->orderBy('product.Name', 'ASC');
                    break;
                case 'nameza':
                    $products->orderBy('product.Name', 'DESC');
                    break;
                case 'ratehighlow':
                    $products->orderBy('checkin.Rating', 'DESC');
                    break;
                case 'ratelowhigh':
                    $products->orderBy('checkin.Rating', 'ASC');
                    break;
            }
        }
        $products = $products->where([
            'product.maincatid' => $category
        ]);

        $data['query'] = $products;
        return $data;
    }

    public function handleRecentSearch($request)
    {
        $userId = null;
        if ($request->get('user_id', '') == '') {
            if (auth()->user() == null) {
                return false;
            }
        }
        $query = $request->get('q', '');
        if ($query != '') {
            $userId = $request->get('user_id', '');
            $userId = ($userId == '') ? auth()->user()->Id : $userId;

            if ($userId == null) {
                return false;
            }
            if ($userId != null) {
                if ($request->get('recent_search', 0) == 1) {
                    $isExist = RecentSearch::where([
                        'UserId' => $userId,
                        'SearchText' => $query
                    ])->exists();
                    if ($isExist == false) {
                        return RecentSearch::create([
                            'UserId' => $userId,
                            'SearchText' => $query
                        ]);
                    }
                } elseif (! $request->ajax()) {
                    $isExist = RecentSearch::where([
                        'UserId' => $userId,
                        'SearchText' => $query
                    ])->exists();
                    if ($isExist == false) {
                        return RecentSearch::create([
                            'UserId' => $userId,
                            'SearchText' => $query
                        ]);
                    }
                }
            }
        }
    }

    public function getTopRatedProducts($request)
    {
        $ids = null;
        $date = new \DateTime();
        $date->modify('-30 days');
        $formatted_datetime = $date->format('Y-m-d H:i:s');
        $cdatetime = date('Y-m-d H:i:s');
        if ($request->get('venue_id', '') != '') {
            $ids = [
                $request->get('venue_id')
            ];
        }

        if (($request->get('userlat') != '') && ($request->get('userlong') != '') && ($request->get('radius') != '')) {
            $ids = Venue::getNearestVenues($request->get('userlat'), $request->get('userlong'), $request->get('radius'));
        }

        $userId = getLoggedInUserId();
        $products = Product::select([
            'product.*',
            'venue_product_customization.name as vpname',
            'venue_product_customization.logo as vplogo',
            'productformat.format as pformat',
            'venueproduct.price as vPrice',
            'venue.Name as venuename',
            'venue.VenueId as venue_id',
            'MainCategory.MainCatName as catname',
            'ec.MainCatName as eccatname',
            'favoriteproduct.UserId as isFav'
        ])->selectRaw('AVG(checkin.Rating) AS average_rating')
            ->Join('venueproduct', function ($join) {
            $join->on('product.ProductId', '=', 'venueproduct.ProductId')
                ->where('venueproduct.is_primary', '=', 1);
        }, '', '', 'left outer')
            ->Join('favoriteproduct', function ($join) use ($userId) {
            $join->on('product.ProductId', '=', 'favoriteproduct.ProductId')
                ->where('favoriteproduct.UserId', '=', $userId);
        }, '', '', 'left outer')
            ->Join('venue', 'venue.VenueId', '=', 'product.producervenueid', 'left outer')
            ->Join('venue_product_customization', function ($join) use ($ids) {
            if ($ids == null) {
                $ids = [];
            }
            $join->on('product.ProductId', '=', 'venue_product_customization.product_id')
                ->whereIn('venue_product_customization.venue_id', $ids);
        }, '', '', 'left outer')
            ->Join('MainCategory', 'product.catid', '=', 'MainCategory.MainCatId', 'left outer')
            ->Join('MainCategory as ec', 'product.maincatid', '=', 'ec.MainCatId', 'left outer')
            ->Join('checkin', function ($join) use ($formatted_datetime, $cdatetime) {
            $join->on('product.ProductId', '=', 'checkin.ProductId')
                ->whereBetween('checkin.created_at', [
                $formatted_datetime,
                $cdatetime
            ]);
        })
            ->join('productformat', 'venueproduct.productformatid', '=', 'productformat.pfID', 'left outer')
            ->orderByRaw('average_rating desc');

        if ($ids != null && is_array($ids)) {
            $products = $products->whereIn('venueproduct.VenueId', $ids);
        }

        $products->where('product.maincatid', $request->get('catid', 1))
            ->groupBy('product.ProductId');
        if ($request->has('sortby')) {
            $sortBy = $request->get('sortby');
            switch ($sortBy) {
                case 'newproduct':
                    $products->where('venueproduct.Price', '>', 0);
                    $products->orderBy('venueproduct.created_at', 'DESC');
                    break;
                case 'pricelowhigh':
                    $products->where('venueproduct.Price', '>', 0);
                    $products->orderBy('venueproduct.Price', 'ASC');
                    break;
                case 'pricehighlow':
                    $products->where('venueproduct.Price', '>', 0);
                    $products->orderBy('venueproduct.Price', 'DESC');
                    break;
                case 'nameaz':
                    $products->orderBy('product.Name', 'ASC');
                    break;
                case 'nameza':
                    $products->orderBy('product.Name', 'DESC');
                    break;
                case 'ratehighlow':
                    $products->orderBy('checkin.Rating', 'DESC');
                    break;
                case 'ratelowhigh':
                    $products->orderBy('checkin.Rating', 'ASC');
                    break;
            }
        }
        return $products;
    }

    public function getTrendingProducts($request)
    {
        $ids = null;
        $date = new \DateTime();
        $date->modify('-30 days');
        $formatted_datetime = $date->format('Y-m-d H:i:s');
        $cdatetime = date('Y-m-d H:i:s');
        // $productsIds = OrdersItems::select([
        // 'pid'
        // ])->selectRaw('COUNT(quantity) AS product_quantity')
        // ->whereBetween('created_at', [
        // $formatted_datetime,
        // $cdatetime
        // ])
        // ->orderByRaw('product_quantity desc')
        // ->pluck('pid')
        // ->toArray();

        if ($request->get('venue_id', '') != '') {
            $ids = [
                $request->get('venue_id')
            ];
        }

        if (($request->get('userlat') != '') && ($request->get('userlong') != '') && ($request->get('radius') != '')) {
            $ids = Venue::getNearestVenues($request->get('userlat'), $request->get('userlong'), $request->get('radius'));
        }

        $userId = getLoggedInUserId();
        $products = Product::select([
            'product.*',
            'venue_product_customization.name as vpname',
            'venue_product_customization.logo as vplogo',
            'venue.VenueId as venue_id',
            'productformat.format as pformat',
            'venueproduct.price as vPrice',
            'venue.Name as venuename',
            'MainCategory.MainCatName as catname',
            'ec.MainCatName as eccatname',
            'favoriteproduct.UserId as isFav'
        ])->selectRaw('AVG(checkin.Rating) AS average_rating')
            ->selectRaw('COUNT(orderitems.quantity) AS product_quantity')
            ->Join('venueproduct', function ($join) {
            $join->on('product.ProductId', '=', 'venueproduct.ProductId')
                ->where('venueproduct.is_primary', '=', 1);
        }, '', '', 'left outer')
            ->Join('favoriteproduct', function ($join) use ($userId) {
            $join->on('product.ProductId', '=', 'favoriteproduct.ProductId')
                ->where('favoriteproduct.UserId', '=', $userId);
        }, '', '', 'left outer')
            ->Join('orderitems', function ($join) use ($formatted_datetime, $cdatetime) {
            $join->on('product.ProductId', '=', 'orderitems.pid')
                ->whereBetween('orderitems.created_at', [
                $formatted_datetime,
                $cdatetime
            ]);
        })
            ->Join('venue', 'venue.VenueId', '=', 'product.producervenueid', 'left outer')
            ->Join('venue_product_customization', function ($join) use ($ids) {
            if ($ids == null) {
                $ids = [];
            }
            $join->on('product.ProductId', '=', 'venue_product_customization.product_id')
                ->whereIn('venue_product_customization.venue_id', $ids);
        }, '', '', 'left outer')
            ->Join('MainCategory', 'product.catid', '=', 'MainCategory.MainCatId', 'left outer')
            ->Join('MainCategory as ec', 'product.maincatid', '=', 'ec.MainCatId', 'left outer')
            ->Join('checkin', 'product.ProductId', '=', 'checkin.ProductId', 'left outer')
            ->Join('productformat', 'venueproduct.productformatid', '=', 'productformat.pfID', 'left outer')
            ->orderByRaw('product_quantity desc');

        if ($ids != null && is_array($ids)) {
            // $pids = VenueProduct::select('ProductId')->whereIn('VenueId', $ids)
            // ->pluck('ProductId')
            // ->toArray();
            // $productsIds = array_unique(array_merge($productsIds, $pids));

            $products = $products->whereIn('venueproduct.VenueId', $ids);
        }

        $products->where('product.maincatid', $request->get('catid', 1))
            ->groupBy('product.ProductId');
        if ($request->has('sortby')) {
            $sortBy = $request->get('sortby');
            switch ($sortBy) {
                case 'newproduct':
                    $products->where('venueproduct.Price', '>', 0);
                    $products->orderBy('venueproduct.created_at', 'DESC');
                    break;
                case 'pricelowhigh':
                    $products->where('venueproduct.Price', '>', 0);
                    $products->orderBy('venueproduct.Price', 'ASC');
                    break;
                case 'pricehighlow':
                    $products->where('venueproduct.Price', '>', 0);
                    $products->orderBy('venueproduct.Price', 'DESC');
                    break;
                case 'nameaz':
                    $products->orderBy('product.Name', 'ASC');
                    break;
                case 'nameza':
                    $products->orderBy('product.Name', 'DESC');
                    break;
                case 'ratehighlow':
                    $products->orderBy('checkin.Rating', 'DESC');
                    break;
                case 'ratelowhigh':
                    $products->orderBy('checkin.Rating', 'ASC');
                    break;
            }
        }
        return $products;
    }

    public function getRecommendProducts($request)
    {
        $userId = getLoggedInUserId();
        $type = $request->type;

        $recproductlist = Product::select([
            'product.*',
            'productformat.format as pformat',
            'venueproduct.price as vPrice',
            'venue.Name as venuename',
            'MainCategory.MainCatName as catname',
            'ec.MainCatName as eccatname',
            'favoriteproduct.UserId as isFav'
        ])->selectRaw('AVG(checkin.Rating) AS average_rating')
            ->Join('venueproduct', function ($join) {
            $join->on('product.ProductId', '=', 'venueproduct.ProductId')
                ->where('venueproduct.is_primary', '=', 1);
        }, '', '', 'left outer')
            ->Join('favoriteproduct', function ($join) use ($userId) {
            $join->on('product.ProductId', '=', 'favoriteproduct.ProductId')
                ->where('favoriteproduct.UserId', '=', $userId);
        }, '', '', 'left outer')
            ->Join('venue', 'venue.VenueId', '=', 'product.producervenueid', 'left outer')
            ->Join('MainCategory', 'product.catid', '=', 'MainCategory.MainCatId', 'left outer')
            ->Join('MainCategory as ec', 'product.maincatid', '=', 'ec.MainCatId', 'left outer')
            ->Join('checkin', 'product.ProductId', '=', 'checkin.ProductId', 'left outer')
            ->Join('productformat', 'venueproduct.productformatid', '=', 'productformat.pfID', 'left outer')
            ->Join('recommendproduct', 'recommendproduct.ProductId', '=', 'product.ProductId');
        if ($type != null) {
            if (! is_array($type)) {
                $type = [
                    $type
                ];
            }
            $recproductlist = $recproductlist->whereIn('product.maincatid', $type);
        }
        if ($userId != null) {
            $recproductlist = $recproductlist->where('recommendproduct.UserId', '=', $userId);
        }
        $recproductlist = $recproductlist->groupBy('product.ProductId');
        return $recproductlist;
    }

    public function getRecommendProductDetails($request)
    {
        // @todo Radius
        $userid = getLoggedInUserId();
        $catid = $request->catid;
        $lat = $request->userlat;
        $lng = $request->userlong;
        $radius = $request->get('radius', 50);
        $mainproductid = $request->get('mainproductid');

        $venueIds = [];
        if ($lat != '' && $lng != '') {
            $venueIds = Venue::getNearestVenues($request->get('userlat'), $request->get('userlong'), $radius);
        }
        if ($request->get('venue_id') != '') {
            $venueIds = [
                $request->get('venue_id')
            ];
        }
        $product = Product::select([
            'product.*',
            'venue_product_customization.name as vpname',
            'venue_product_customization.logo as vplogo',
            'productformat.format as pformat',
            'venueproduct.price as vPrice',
            'venue.Name as venuename',
            'MainCategory.MainCatName as catname',
            'ec.MainCatName as eccatname',
            'favoriteproduct.UserId as isFav'
        ])->selectRaw('AVG(checkin.Rating) AS average_rating')
            ->Join('favoriteproduct', function ($join) use ($userid) {
            $join->on('product.ProductId', '=', 'favoriteproduct.ProductId')
                ->where('favoriteproduct.UserId', '=', $userid);
        }, '', '', 'left outer')
            ->Join('venue', 'venue.VenueId', '=', 'product.producervenueid', 'left outer')
            ->Join('venue_product_customization', function ($join) use ($venueIds) {
            $join->on('product.ProductId', '=', 'venue_product_customization.product_id')
                ->whereIn('venue_product_customization.venue_id', $venueIds);
        }, '', '', 'left outer')
            ->Join('MainCategory', 'product.catid', '=', 'MainCategory.MainCatId', 'left outer')
            ->Join('MainCategory as ec', 'product.maincatid', '=', 'ec.MainCatId', 'left outer')
            ->Join('checkin', 'product.ProductId', '=', 'checkin.ProductId', 'left outer');

        if ($catid != null) {
            $cat = MainCategory::getChildByIds($catid);
            $product = $product->whereIn('product.catid', $cat);
        }
        if (isset($venueIds)) {
            $product->Join('venueproduct', function ($join) {
                $join->on('product.ProductId', '=', 'venueproduct.ProductId')
                    ->where('venueproduct.is_primary', '=', 1);
            });
            $product = $product->where('venueproduct.stockqty', '>', '0');
            $product = $product->whereIn('venueproduct.VenueId', $venueIds);
            ProductFilterResource::$availableForVenues = $venueIds;
        } else {
            $product->Join('venueproduct', function ($join) {
                $join->on('product.ProductId', '=', 'venueproduct.ProductId')
                    ->where('venueproduct.is_primary', '=', 1);
            }, '', '', 'inner');
        }
        $product = $product->Join('productformat', 'venueproduct.productformatid', '=', 'productformat.pfID', 'left outer')->where('product.ProductId', '!=', $mainproductid);
        $product = $product->groupBy('product.ProductId')
            ->orderBy('average_rating', 'desc')
            ->orderBy('vPrice', 'desc');

        return $product;
    }

    public function getProductDetailForCart($request, $id)
    {
        $ids = null;
        $products = Product::where([
            'ProductId' => $id
        ]);
        if ($request->get('venue_id', '') != '') {
            $ids = [
                $request->get('venue_id')
            ];
        }

        if (($request->get('userlat') != '') && ($request->get('userlong') != '') && ($request->get('radius') != '')) {
            $ids = Venue::getNearestVenues($request->get('userlat'), $request->get('userlong'), $request->get('radius'));
        }
        if ($ids != null && is_array($ids)) {
            $products->whereIn('ProductId', function ($query) use ($ids) {
                $query->select('ProductId')
                    ->whereIn('VenueId', $ids)
                    ->from((new VenueProduct())->getTable());
            });
            $products->whereIn('VenueId', $ids);
        }
        return $products;
    }

    public function getFavouriteProducts($request)
    {
        $userId = getLoggedInUserId();

        $products = Product::select([
            'product.*',
            'productformat.format as pformat',
            'venueproduct.price as vPrice',
            'venue.Name as venuename',
            'venue.VenueId as venue_id',
            'MainCategory.MainCatName as catname',
            'ec.MainCatName as eccatname',
            'favoriteproduct.UserId as isFav'
        ])->Join('venue', 'venue.VenueId', '=', 'product.producervenueid', 'left outer')
            ->Join('venueproduct', function ($join) {
            $join->on('product.ProductId', '=', 'venueproduct.ProductId')
                ->where('venueproduct.is_primary', '=', 1);
        }, '', '', 'left outer')
            ->Join('favoriteproduct', function ($join) use ($userId) {
            $join->on('product.ProductId', '=', 'favoriteproduct.ProductId')
                ->where('favoriteproduct.UserId', '=', $userId);
        }, '', '', 'left outer')
            ->join('productformat', 'venueproduct.productformatid', '=', 'productformat.pfID', 'left outer')
            ->Join('MainCategory', 'product.catid', '=', 'MainCategory.MainCatId', 'left outer')
            ->Join('MainCategory as ec', 'product.maincatid', '=', 'ec.MainCatId', 'left outer')
            ->Join('checkin', 'product.ProductId', '=', 'checkin.ProductId', 'left outer')
            ->where([
            'favoriteproduct.UserId' => $userId
        ]);
        if ($request->get('q', '') != '') {
            $products->search($request->get('q'));
        }
        if ($request->get('sortby', '') != '') {
            $sortBy = $request->get('sortby');
            switch ($sortBy) {
                case 'newproduct':
                    $products->where('venueproduct.Price', '>', 0);
                    $products->orderBy('venueproduct.created_at', 'DESC');
                    break;
                case 'pricelowhigh':
                    $products->where('venueproduct.Price', '>', 0);
                    $products->orderBy('venueproduct.Price', 'ASC');
                    break;
                case 'pricehighlow':
                    $products->where('venueproduct.Price', '>', 0);
                    $products->orderBy('venueproduct.Price', 'DESC');
                    break;
                case 'nameaz':
                    $products->orderBy('product.Name', 'ASC');
                    break;
                case 'nameza':
                    $products->orderBy('product.Name', 'DESC');
                    break;
                case 'ratehighlow':
                    $products->orderBy('checkin.Rating', 'DESC');
                    break;
                case 'ratelowhigh':
                    $products->orderBy('checkin.Rating', 'ASC');
                    break;
            }
        } else {
            $products->orderByRaw('favoriteproduct.created_at desc');
        }
        if ($request->get('category_id', '') != '') {
            $products->where([
                'product.maincatid' => $request->get('category_id')
            ]);
        }
        $products = $products->groupBy('product.ProductId');

        return $products;
    }

    public function getKegs($request)
    {
        $userId = getLoggedInUserId();

        $data = [];
        $products = Product::select([
            'product.ProductId',
            'product.Name',
            'product.maincatid',
            'product.catid',
            'product.producervenueid',
            'product.ProductLogo',
            'product.slug',
            'product.id',
            'productformat.format as format',
            'venueproduct.price as vPrice',
            'productformat.format as pformat',
            'venue.Name as venuename',
            'MainCategory.MainCatName as catname',
            'ec.MainCatName as eccatname',
            'favoriteproduct.UserId as isFav',
            'productformat.is_keg as keg'
        ])->selectRaw('AVG(checkin.Rating) AS average_rating')
            ->Join('venue', 'venue.VenueId', '=', 'product.producervenueid', 'left outer')
            ->Join('favoriteproduct', function ($join) use ($userId) {
            $join->on('product.ProductId', '=', 'favoriteproduct.ProductId')
                ->where('favoriteproduct.UserId', '=', $userId);
        }, '', '', 'left outer')
            ->Join('MainCategory', 'product.catid', '=', 'MainCategory.MainCatId', 'left outer')
            ->Join('MainCategory as ec', 'product.maincatid', '=', 'ec.MainCatId', 'left outer')
            ->Join('checkin', 'product.ProductId', '=', 'checkin.ProductId', 'left outer');

        $products = $products->join('productformat', function ($join) {
            $join->on('productformat.productid', '=', 'product.ProductId')
                ->where('productformat.is_keg', 1);
        }, '', '', 'left outer')
            ->join('venueproduct', function ($join) {
            $join->on('venueproduct.productformatid', '=', 'productformat.pfID');
            $join->on('venueproduct.ProductId', '=', 'product.ProductId');
        }, '', '', 'left outer');

        if ($request->get('lat', null) != null && $request->get('lng', null) != null && $request->get('radius', null) != null) {
            $lat = $request->get('lat');
            $lng = $request->get('lng');
            $radius = $request->get('radius');
            $VenueIds = Venue::getNearestVenues($lat, $lng, $radius)->toArray();

            $products->whereIn('venueproduct.VenueId', $VenueIds);
        }

        if ($request->get('sortby', '') == '') {
            if ($request->get('q', '') == '') {
                $products->orderBy('venueproduct.stockqty', 'desc');
            }
        }
        if ($request->has('q')) {
            $search = $request->get('q');
            if ($search != '') {
                $productsIds = Product::select([
                    'product.id'
                ])->search($search, null, true)
                    ->pluck('product.id')
                    ->toArray();
                $products->whereIn('product.id', $productsIds);
                if ($request->get('sortby', '') == '' && ! $request->ajax() && $productsIds != null) {
                    $data['first'] = $productsIds[0] ?? null;
                    $ids_ordered = implode(',', $productsIds);
                    $products->orderByRaw("FIELD(product.id, $ids_ordered)");
                    $this->handleRecentSearch($request);
                }
            }
        }
        if ($request->has('sortby')) {
            $sortBy = $request->get('sortby');
            switch ($sortBy) {
                case 'newproduct':
                    $products->where('venueproduct.Price', '>', 0);
                    $products->orderBy('venueproduct.created_at', 'DESC');
                    break;
                case 'pricelowhigh':
                    $products->where('venueproduct.Price', '>', 0);
                    $products->orderBy('venueproduct.Price', 'ASC');
                    break;
                case 'pricehighlow':
                    $products->where('venueproduct.Price', '>', 0);
                    $products->orderBy('venueproduct.Price', 'DESC');
                    break;
                case 'nameaz':
                    $products->orderBy('product.Name', 'ASC');
                    break;
                case 'nameza':
                    $products->orderBy('product.Name', 'DESC');
                    break;
                case 'ratehighlow':
                    $products->orderBy('checkin.Rating', 'DESC');
                    break;
                case 'ratelowhigh':
                    $products->orderBy('checkin.Rating', 'ASC');
                    break;
            }
        }

        $data['query'] = $products;
        return $data;
    }
}
    
    