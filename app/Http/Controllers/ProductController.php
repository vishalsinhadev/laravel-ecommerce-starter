<?php
/**
 * @author Vishal Sinha <vishalsinhadev@gmail.com>
 */
namespace App\Http\Controllers;

use App\Http\Resources\ProductCartResource;
use App\Http\Resources\ProductFilterResource;
use App\Http\Resources\ProductImageResource;
use App\Http\Resources\ProductNewlyResource;
use App\Http\Resources\ProductResource;
use App\Http\Resources\VenueProductResource;
use App\Http\Resources\VenueResource;
use App\Http\Traits\ApiResponseTrait;
use App\Models\Favourite;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductKeyword;
use App\Models\Venue;
use App\Models\VenueProduct;
use App\Service\ProductService;
use App\Service\VenueService;
use Illuminate\Http\Request;
use App\Service\UserService;
use App\Models\VenueSetting;
use App\Models\ProductFormat;

class ProductController extends Controller
{
    use ApiResponseTrait;

    public $product;

    public $venue;

    public function createXML(Request $request)
    {
        $venueId = $request->get('venueId', '2271f309-ee7e-11e9-8f17-06b38d350656');
        $products = Product::select([
            'product.ProductId as ProductId',
            'product.Name as Name',
            'product.Description as Description',
            'venueproduct.Price as price',
            'venueproduct.stockqty as quantity',
            'product.SKU as sku',
            'product.slug',
            'product.ProductLogo',
            'venue.Name as VenueName'
        ])->Join('venue', 'product.producervenueid', '=', 'venue.VenueId')
            ->Join('venueproduct', function ($join) use ($venueId) {
            $join->on('product.ProductId', '=', 'venueproduct.ProductId')
                ->where('venueproduct.VenueId', $venueId)
                ->where('venueproduct.is_primary', '=', 1);
        })
            ->limit(50)
            ->get();

        $venueSetting = VenueSetting::where([
            'venue_id' => $venueId
        ])->first();

        foreach ($products as $key => $product) {

            $link = sprintf("https://%s/product/%s/%s", $venueSetting->external_website, $product->slug, $product->ProductId);
            $productLogo = $product->ProductLogo;
            if (str_contains($productLogo, '.webp')) {
                $productLogo = str_replace(".webp", "", $productLogo);
            }
            $productLogo = trim($productLogo);

            $imageLink = getBaseImageUrl('Product/' . $product->ProductId . '/' . $productLogo);

            echo htmlentities(sprintf("<item> \n
                <g:target_customer_id>%s</g:target_customer_id> \n
                <g:store_code>%s</g:store_code>
                <g:id>%s</g:id>
                <g:title>%s</g:title>
                <g:brand>%s</g:brand>
                <g:description>%s</g:description>
                <g:link>%s</g:link>
                <g:image_link>%s</g:image_link>
                <g:availability>in_stock</g:availability>
                <g:price>%s USD</g:price> 
                <g:quantity>%s</g:quantity> 
                <g:gtin>%s</g:gtin>
                <g:timestamp>%s</g:timestamp>
                </item> ", '563809814', '2271f309-ee7e-11e9-8f17-06b38d350656', $product->ProductId, $product->Name, $product->VenueName, $product->Description, $link, $imageLink, $product->price, $product->quantity == null ? 10 : $product->quantity, $product->sku, date('Y-m-d') . "T14:08:45+00:00"));
        }
    }

    public function __construct(ProductService $service, VenueService $venueService)
    {
        $this->product = $service;
        $this->venue = $venueService;
    }

    public function getProductFilterSearch(Request $request)
    {
        $data = [];
        $categories = [
            1,
            2,
            3,
            4,
            5,
            6
        ];
        $category = $request->get('category', 1);
        $count = [];
        $query = $this->product->getCommonQuery($request, 'count')
            ->groupBy('product.maincatid')
            ->get();

        $count[1] = 0;
        $count[2] = 0;
        $count[3] = 0;
        $count[4] = 0;
        $count[5] = 0;
        $count[6] = 0;

        foreach ($categories as $key => $cat) {
            if ((isset($query[$key]))) {
                $count[$query[$key]->maincatid] = $query[$key]->total;
            }
        }

        $venueQuery = $this->venue->getBaseFilterQuery($request);
        $venue = clone $venueQuery;

        // getCustomQuery($venue);
        // die();

        $venueCount = $venueQuery->count();

        if ($category != - 1) {
            $products = $this->product->getBaseFilterQuery($request, $category);
            $products = $products['query'];

            // getCustomQuery($products);

            $products = $products->groupBy('product.ProductId');
            $products = $products->paginate(21);
            ProductFilterResource::$availableForVenues = $request->get('venue_id', []);
            ProductFilterResource::$formatList = false;
            // ProductFilterResource::$removeKeys = [
            // 'avg_rating',
            // 'Region',
            // 'SKU',
            // 'ibu',
            // 'updated_at',
            // 'created_at'
            // ];
            $data['result'] = ProductFilterResource::collection($products);
            $data['last_page'] = $products->lastPage();
            $data['pagination'] = getPaginationData($products);
            $data['count'] = $count;
            $data['countVenue'] = $venueCount;
        } else {
            $venues = $venue->paginate(21);
            $data['result'] = VenueResource::collection($venues);
            $data['last_page'] = $venues->lastPage();
            $data['pagination'] = getPaginationData($venues);
            $data['count'] = $count;
            $data['countVenue'] = $venueCount;
        }
        return $this->successWithData($data);
    }

    public function getTopRatedProducts(Request $request)
    {
        $data = [];
        if ($request->get('catid', null) == null) {
            return $this->errorsWithMessage('Required', 'Please Pass Category Id', 500);
        }
        $products = $this->product->getTopRatedProducts($request)->paginate();
        ProductFilterResource::$availableForVenues = $request->get('venue_id');
        $data['result'] = ProductFilterResource::collection($products);
        $data['product_image'] = getBaseImageUrl("Product/");
        $data['pagination'] = getPaginationData($products);
        return $this->successWithData($data);
    }

    public function getTrendingProducts(Request $request)
    {
        $data = [];
        if ($request->get('catid', null) == null) {
            return $this->errorsWithMessage('Required', 'Please Pass Category Id', 500);
        }
        $products = $this->product->getTrendingProducts($request)->paginate();
        ProductFilterResource::$availableForVenues = $request->get('venue_id');
        $data['result'] = ProductFilterResource::collection($products);
        $data['product_image'] = getBaseImageUrl("Product/");
        $data['pagination'] = getPaginationData($products);
        return $this->successWithData($data);
    }

    public function getRecommendProducts(Request $request)
    {
        $data = [];
        $products = $this->product->getRecommendProducts($request)->paginate();
        // error,data,result,venuename,image_file,maincatid,prating,Name,vPrice,format,isFavorite,ProductId
        // ProductId, isFavorite, slug, ProductLogo, Name, category_name, venue_name, is_available_for_venues, vPrice, avg_rating,
        // ProductFilterResource::$acceptKeys = [
        // 'venue_name',
        // 'image_file',
        // 'maincatid',
        // 'prating',
        // 'Name',
        // 'vPrice',
        // 'format',
        // 'is_favorite',
        // 'ProductId',
        // 'ProductLogo',
        // 'category_name',
        // 'is_available_for_venues',
        // 'avg_rating'
        // ];
        $data['result'] = ProductFilterResource::collection($products);
        $data['pagination'] = getPaginationData($products);
        return $this->successWithData($data);
    }

    public function getRecommendProductDetails(Request $request)
    {
        $data = [];
        $products = $this->product->getRecommendProductDetails($request)->paginate();
        $data['result'] = ProductFilterResource::collection($products);
        $data['pagination'] = getPaginationData($products);
        return $this->successWithData($data);
    }

    public function getProductDetailForCart(Request $request, $id)
    {
        $data = [];
        $ids = null;
        $venueId = [];
        if ($request->get('venue_id', '') != '') {
            $ids = [
                $request->get('venue_id')
            ];
        }
        $product = Product::select([
            'product.*',
            'venue_product_customization.name as vpname',
            'venue_product_customization.logo as vplogo',
            'venue_product_customization.description as vpdescription',
            'venue.Name as venuename',
            'MainCategory.slug as category_slug',
            'MainCategory.MainCatName as catname',
            'ec.MainCatName as eccatname',
            'favoriteproduct.UserId as isFav'
        ])->selectRaw('AVG(checkin.Rating) AS average_rating')
            ->Join('favoriteproduct', function ($join) {
            $join->on('product.ProductId', '=', 'favoriteproduct.ProductId')
                ->where('favoriteproduct.UserId', '=', getLoggedInUserId());
        }, '', '', 'left outer')
            ->Join('venue', 'venue.VenueId', '=', 'product.producervenueid', 'left outer')
            ->Join('venue_product_customization', function ($join) use ($ids) {
            $ids = ($ids === null) ? [] : $ids;
            $join->on('product.ProductId', '=', 'venue_product_customization.product_id')
                ->whereIn('venue_product_customization.venue_id', $ids);
        }, '', '', 'left outer')
            ->Join('MainCategory', 'product.catid', '=', 'MainCategory.MainCatId', 'left outer')
            ->Join('MainCategory as ec', 'product.maincatid', '=', 'ec.MainCatId', 'left outer')
            ->Join('checkin', 'product.ProductId', '=', 'checkin.ProductId', 'left outer')
            ->where([
            'product.ProductId' => $id
        ])
            ->orWhere([
            'product.slug' => $id
        ])
            ->first();
        if ($product == null) {
            return $this->errorsWithMessage(true, 'Product Not Found', 500);
        }

        if ($request->get('type') == 'pickup') {
            if (($request->get('userlat') != '') && ($request->get('userlong') != '') && ($request->get('radius') != '')) {
                $ids = Venue::getNearestVenues($request->get('userlat'), $request->get('userlong'), $request->get('radius'))->toArray();
                $venue_id = $request->get('venue_id');
                if ($venue_id != null) {
                    if (! in_array($venue_id, $ids)) {
                        $ids = null;
                    } else {
                        $ids = [
                            $venue_id
                        ];
                    }
                }
            } elseif ($request->get('venue_id', '') == '') {
                return $this->errorsWithMessage(true, 'Latitude, Longitude and Radius required or venue id required', 500);
            }
        }
        if ($request->get('type') == 'delivery') {
            if (($request->get('userlat') != '') && ($request->get('userlong') != '')) {
                $venuesId = VenueProduct::select([
                    'VenueId'
                ])->where([
                    'ProductId' => $id
                ])->pluck('VenueId');
                $getVenues = Venue::select([
                    'VenueId',
                    'deliverradiusinmiles',
                    'latitude',
                    'longitude'
                ])->whereIn('VenueId', $venuesId);
                if ($request->get('state') != '') {
                    // $getVenues = $getVenues->where([
                    // 'State' => $request->get('state')
                    // ]);
                    $state = $request->get('state');
                    // $getVenues = $getVenues->whereRaw("find_in_set('{$state}',delivery_states)");
                }
                if ($request->get('country') != '') {
                    $getVenues = $getVenues->where([
                        'Country' => $request->get('country')
                    ]);
                }

                // getCustomQuery($getVenues);

                $getVenues = $getVenues->get();

                if ($getVenues != null) {
                    foreach ($getVenues as $getVenue) {
                        $distance = getCalculatedDistance($request->get('userlat'), $request->get('userlong'), $getVenue->latitude, $getVenue->longitude);

                        if ($distance < $getVenue->deliverradiusinmiles) {
                            $venueId[] = $getVenue->VenueId;
                        }
                    }
                    $ids = $venueId;
                    $venue_id = $request->get('venue_id');
                    if ($venue_id != null) {
                        if (! in_array($venue_id, $ids)) {
                            $ids = null;
                        } else {
                            $ids = [
                                $venue_id
                            ];
                        }
                    }
                }
            } elseif ($request->get('venue_id', '') == '') {
                return $this->errorsWithMessage(true, 'Latitude, Longitude required or venue id required', 500);
            }
        }
        if ($request->get('type') == 'shipping') {
            if (($request->get('state', '') == '')) {
                return $this->errorsWithMessage(true, 'For shipping, State is required', 500);
            }
            $state = $request->get('state');
            $getVenues = Venue::select([
                'VenueId'
            ])->whereRaw("find_in_set('{$state}',shiptostates)")->get();
            foreach ($getVenues as $getVenue) {
                $venueId[] = $getVenue->VenueId;
            }
            $ids = $venueId;
            $venue_id = $request->get('venue_id');
            if ($venue_id != null) {
                if (! in_array($venue_id, $ids)) {
                    $ids = null;
                } else {
                    $ids = [
                        $venue_id
                    ];
                }
            }
        }
        if ($ids != null && is_array($ids)) {

            // @todo check this part
            $urlDomain = (new UserService())->getUrlDomain($request);

            if ((strpos($urlDomain, "vendorone.com") !== false) || (strpos($urlDomain, "localhost") !== false) || (strpos($urlDomain, "vendortwo.com") !== false) || ($urlDomain == null)) {} else {
                $venueId = VenueSetting::select([
                    'venue_id'
                ])->where([
                    "external_website" => $urlDomain
                ])->first();
                if ($venueId != null) {
                    $ids = $venueId->pluck('venue_id')->toArray();
                } else {
                    $ids = [];
                }
            }

            $venues = VenueProduct::where([
                'ProductId' => $id
            ])->whereIn('VenueId', $ids)
                ->orderBy('Price', 'asc')
                ->paginate();
        }
        ProductCartResource::$venueIds = $ids;
        $data['result'] = [
            'product' => new ProductCartResource($product),
            'venue_product' => (isset($venues) && ($venues != null)) ? VenueProductResource::collection($venues) : []
        ];
        return $this->successWithData($data);
    }

    public function getProductSearch(Request $request)
    {
        $search = $request->get('q', '');
        $mainCatId = $request->get('catid', null);
        if ($search != '') {
            $searchResults = $this->product->getSearchResultv2($search, $mainCatId);
            return $this->successWithData($searchResults);
        }

        return $this->errorsWithMessage(true, 'No results found', 500);
    }

    public function getProductImages(Request $request)
    {
        $data = [];
        $images = ProductImage::where([
            'PId' => $request->product_id
        ])->paginate();
        $data['result'] = ProductImageResource::collection($images);
        $data['pagination'] = getPaginationData($images);
        return $this->successWithData($data);
    }

    public function getNewlyAddedProducts(Request $request)
    {
        $data = [];
        $venueid = $request->venueid;
        $num_rec_per_page = $request->get('page-size', 25);
        $getCategoryData = $request->get('get-category', 1);
        $getnewlyaddedproducts = Product::getNewlyAddedProducts($venueid, $getCategoryData);
        $products = $getnewlyaddedproducts->groupBy('venueproduct.ProductId');
        $products = $products->paginate($num_rec_per_page);
        // ProductNewlyResource::$acceptKeys = [
        // 'Producttype',
        // 'fullProductLogo',
        // 'prating',
        // 'Name',
        // 'productprice',
        // 'productformat',
        // 'isFavorite',
        // 'venuename'
        // ];
        $data['result'] = ProductNewlyResource::collection($products);
        $data['pagination'] = getPaginationData($products);
        return $this->successWithData($data);
    }

    public function setFavorite($id)
    {
        $userId = getLoggedInUserId();
        $favourite = Favourite::where([
            'ProductId' => $id,
            'UserId' => $userId
        ])->first();
        if ($favourite != null) {
            $favourite->delete();
            return $this->successWithData([], 'Successfully Removed From Favourite List');
        }
        $favourite = new Favourite();
        $favourite->ProductId = $id;
        $favourite->UserId = $userId;
        $favourite->save();
        return $this->successWithData([], 'Successfully Added In Favourite List');
    }

    public function favoriteList(Request $request)
    {
        $data = [];
        $products = $this->product->getFavouriteProducts($request)->paginate();
        $data['result'] = ProductResource::collection($products);
        $data['count'] = $this->product->getFavouriteProductCounts($request)->get();
        $data['pagination'] = getPaginationData($products);
        return $this->successWithData($data);
    }

    public function getKegs(Request $request)
    {
        $data = [];
        $products = $this->product->getKegs($request);
        $products = $products['query'];
        $products = $products->groupBy('product.ProductId');
        $products = $products->paginate(21);
        ProductFilterResource::$availableForVenues = $request->get('venue_id', []);
        ProductFilterResource::$formatList = false;
        $data['result'] = ProductFilterResource::collection($products);
        $data['last_page'] = $products->lastPage();
        $data['pagination'] = getPaginationData($products);

        return $this->successWithData($data);
    }

    public function keywords()
    {
        Product::whereNotIn('ProductId', function ($query) {
            $query->select('product_id')->from('product_keywords');
        })->chunkById(1000, function ($datas) {
            foreach ($datas as $data) {
                ProductKeyword::createOrUpdate($data->ProductId, $data->Name, $data->venue->Name ?? '');
            }
        });
    }

    public function fixFormatSku()
    {
        $productFormats = ProductFormat::whereNull('sku')->get();
        foreach ($productFormats as $productFormat) {
            $sku = Product::where([
                'ProductId' => $productFormat->productid
            ])->first();
            if ($sku != null) {
                $productFormat->update([
                    'sku' => $sku->SKU
                ]);
            }
        }
    }
}