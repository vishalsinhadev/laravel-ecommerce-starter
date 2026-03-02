<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use App\Helper\FileHelper;
use App\Http\Traits\SearchableTrait;

class Product extends Model
{
    use SearchableTrait;

    const STATE_PENDING = 0;

    const STATE_DONE = 1;

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'product';

    protected $primaryKey = 'id';

    protected $fillable = [
        'ProductId',
        'Name',
        'producervenueid',
        'maincatid',
        'catid',
        'Region',
        'ABV',
        'Description',
        'ibu',
        'state_id',
        'ProductLogo',
        'AddedOn',
        'slug',
        'SKU',
        'is_image_optimized'
    ];

    protected $searchable = [
        /**
         * Columns and their priority in search results.
         * Columns with higher values are more important.
         * Columns with equal values have equal importance.
         *
         * @var array
         */
        'columns' => [
            'product.Name' => 10,
            'venue.Name' => 10,
            'product_keywords.keywords' => 10
        ],
        'joins' => [
            'venue' => [
                'product.producervenueid',
                'venue.VenueId'
            ],
            'product_keywords' => [
                'product.ProductId',
                'product_keywords.product_id'
            ]
        ]
    ];

    public function availableProductFormat($venueId)
    {
        if ($venueId == null) {
            $venueId = [];
        }
        $pfIds = VenueProduct::select([
            'productformatid'
        ])->where([
            'ProductId' => $this->ProductId,
            'noWebSales' => 0
        ])
            ->whereIn('VenueId', $venueId)
            ->distinct('productformatid')
            ->pluck('productformatid');
        return ($pfIds != null) ? ProductFormat::whereIn('pfID', $pfIds->toArray())->get() : [];
    }

    public function venue()
    {
        return $this->belongsTo(Venue::class, 'producervenueid', 'VenueId');
    }

    public function productformat()
    {
        return $this->hasMany(ProductFormat::class, 'productid', 'ProductId');
    }

    public function productImages()
    {
        return $this->hasMany(ProductImage::class, 'PId', 'ProductId');
    }

    public function productRating()
    {
        return $this->hasOne(Checkin::class, 'ProductId', 'ProductId');
    }

    public function venueProduct()
    {
        return $this->hasOne(VenueProduct::class, 'ProductId', 'ProductId')->where([
            'is_primary' => 1
        ]);
    }

    // public function venueProductFormat()
    // {
    // return $this->hasOne(VenueProduct::class, 'ProductId', 'ProductId')->where([
    // 'is_primary' => 1
    // ])->getFormat();
    // }
    public function getCategory()
    {
        return $this->hasOne(MainCategory::class, 'MainCatId', 'catid');
    }

    public function getFavorite()
    {
        return $this->hasOne(Favourite::class, 'ProductId', 'ProductId');
    }

    public function getFormatAndPrice()
    {
        $data = [];
        $venueProduct = VenueProduct::where([
            'ProductId' => $this->ProductId
        ])->first();
        if (null != $venueProduct) {
            $data['format'] = $venueProduct->getFormat->format;
            $data['price'] = $venueProduct->Price;
        } else {
            $data['format'] = $this->productformat()->first()->format;
        }
        return $data;
    }

    static public function getTopRatedProduct($type, $limit)
    {
        $date = new \DateTime();
        $date->modify('-30 days');
        $formatted_datetime = $date->format('Y-m-d H:i:s');
        $cdatetime = date('Y-m-d H:i:s');

        $topsearch = Checkin::select([
            'checkin.ProductId',
            'product.Name',
            'product.is_image_optimized',
            'venueproduct.Price',
            'product.ProductLogo'
        ])->selectRaw('AVG(checkin.Rating) AS average_rating')
            ->Join('product', 'product.ProductId', '=', 'checkin.ProductId')
            ->Join('productformat', 'product.ProductId', '=', 'productformat.productid')
            ->Join('venueproduct', 'productformat.pfID', '=', 'venueproduct.productformatid')
            ->Join('venue', 'venue.VenueId', '=', 'product.producervenueid')
            ->whereBetween('checkin.created_at', [
            $formatted_datetime,
            $cdatetime
        ])
            ->whereIn('product.maincatid', getIdByProductType($type));

        $topsearch = $topsearch->groupBy('checkin.ProductId');
        return $topsearch->orderByRaw('average_rating desc')
            ->limit($limit)
            ->get();
    }

    public function getProductImageUrl()
    {
        return FileHelper::getFile("{$this->ProductId}/{$this->ProductLogo}");
    }

    public function getFileFromS3()
    {
        if ($this->ProductLogo == null || $this->ProductLogo == 'badge-default.png	') {
            $defaultImage = MainCategory::where([
                'MainCatId' => $this->maincatid
            ])->first();
            if ($defaultImage != null) {
                return $defaultImage->getFileFromS3();
            } else {
                return null;
            }
        }
        $resize = '';
        if (isset($this->is_image_optimized)) {
            if ($this->is_image_optimized == 1) {
                $resize = 'resize/';
            }
        }
        if (isset($this->vplogo)) {
            if ($this->vplogo == null) {
                return null;
            }
            return getBaseImageUrl("Product/{$this->ProductId}/$resize{$this->vplogo}");
        }
        return getBaseImageUrl("Product/{$this->ProductId}/$resize{$this->ProductLogo}");
    }

    public function uploadFileToS3($fileName, $file)
    {
        return FileHelper::uploadFileToS3($fileName, $file);
    }

    static public function getRecommendProduct($type, $limit)
    {
        if (auth()->user()) {
            $userid = auth()->user()->Id;

            $recproductlist = RecommendProduct::select([
                'recommendproduct.ProductId',
                'product.Name',
                'product.ProductLogo',
                'venueproduct.Price'
            ])->Join('product', 'product.ProductId', '=', 'recommendproduct.ProductId')
                ->Join('productformat', 'product.ProductId', '=', 'productformat.productid')
                ->Join('venueproduct', 'productformat.pfID', '=', 'venueproduct.productformatid')
                ->Join('venue', 'venue.VenueId', '=', 'product.producervenueid')
                ->whereIn('product.maincatid', getIdByProductType($type))
                ->where('recommendproduct.UserId', '=', $userid)
                ->groupBy('recommendproduct.ProductId');
            $data = $recproductlist->limit($limit)->get();

            if ($data->isNotEmpty()) {
                return $data;
            }
        }
        return self::getTopRatedProduct($type, $limit);
    }

    static public function getTrendingProduct($type, $limit)
    {
        $date = new \DateTime();
        $date->modify('-30 days');
        $formatted_datetime = $date->format('Y-m-d H:i:s');
        $cdatetime = date('Y-m-d H:i:s');

        $topsearch = Checkin::select('checkin.ProductId', DB::raw('COUNT(checkin.ProductId) as cpid'), 'product.Name', 'product.ProductLogo', 'venueproduct.Price')->Join('product', 'product.ProductId', '=', 'checkin.ProductId')
            ->Join('productformat', 'product.ProductId', '=', 'productformat.productid')
            ->Join('venueproduct', 'productformat.pfID', '=', 'venueproduct.productformatid')
            ->Join('venue', 'venue.VenueId', '=', 'product.producervenueid')
            ->whereBetween('checkin.created_at', [
            $formatted_datetime,
            $cdatetime
        ])
            ->whereIn('product.maincatid', getIdByProductType($type));
        $topsearch = $topsearch->groupBy('checkin.ProductId');
        return $topsearch->orderByRaw('cpid DESC')
            ->limit($limit)
            ->get();
    }

    static public function getNewlyAddedProducts($venueid, $getCategoryData)
    {
        if ($getCategoryData == 1) {
            $products = Product::select([
                'product.Name',
                'product.is_image_optimized',
                'venue_product_customization.name as vpname',
                'venue_product_customization.logo as vplogo',
                'product.ProductId',
                'product.maincatid',
                'product.ProductLogo',
                'venue.Name as venuename',
                'product.catid',
                'product.slug',
                'product.id',
                'venueproduct.VenueId',
                'venueproduct.is_primary',
                'producervenueid',
                'productformat.format as pformat',
                'venueproduct.created_at as venueproduct_created_at',
                'venueproduct.Price as vPrice',
                // 'venueproduct.noWebSales as noWebSales',
                'MainCategory.MainCatName as catname',
                'ec.MainCatName as eccatname',
                'favoriteproduct.UserId as isFav'
            ])->selectRaw('AVG(checkin.Rating) AS average_rating')
                ->Join('favoriteproduct', function ($join) {
                $join->on('product.ProductId', '=', 'favoriteproduct.ProductId')
                    ->where('favoriteproduct.UserId', '=', getLoggedInUserId());
            }, '', '', 'left outer')
                ->Join('venue_product_customization', function ($join) use ($venueid) {
                if (! is_array($venueid)) {
                    $venueid = [
                        $venueid
                    ];
                }
                $join->on('product.ProductId', '=', 'venue_product_customization.product_id')
                    ->whereIn('venue_product_customization.venue_id', $venueid);
            }, '', '', 'left outer')
                ->Join('productformat', 'product.ProductId', '=', 'productformat.productid', 'left outer')
                ->Join('venueproduct', 'productformat.pfID', '=', 'venueproduct.productformatid', 'left outer')
                ->Join('checkin', 'product.ProductId', '=', 'checkin.ProductId', 'left outer')
                ->Join('venue', 'venue.VenueId', '=', 'product.producervenueid', 'left outer')
                ->Join('MainCategory', 'product.catid', '=', 'MainCategory.MainCatId', 'left outer')
                ->Join('MainCategory as ec', 'product.maincatid', '=', 'ec.MainCatId', 'left outer')
                ->where('venueproduct.VenueId', '=', $venueid)
                ->where('venueproduct.is_primary', '=', 1);
        } else {
            $products = Product::select([
                'product.Name',
                'product.is_image_optimized',
                'venue_product_customization.name as vpname',
                'venue_product_customization.logo as vplogo',
                'product.ProductId',
                'product.maincatid',
                'product.ProductLogo',
                'venue.Name as venuename',
                'product.catid',
                'product.slug',
                'product.id',
                'venueproduct.VenueId',
                'venueproduct.is_primary',
                'producervenueid',
                'productformat.format as pformat',
                'venueproduct.created_at as venueproduct_created_at',
                'venueproduct.Price as vPrice',
                'favoriteproduct.UserId as isFav'
            ])->selectRaw('AVG(checkin.Rating) AS average_rating')
                ->Join('favoriteproduct', function ($join) {
                $join->on('product.ProductId', '=', 'favoriteproduct.ProductId')
                    ->where('favoriteproduct.UserId', '=', getLoggedInUserId());
            }, '', '', 'left outer')
                ->Join('venue_product_customization', function ($join) use ($venueid) {
                if (! is_array($venueid)) {
                    $venueid = [
                        $venueid
                    ];
                }
                $join->on('product.ProductId', '=', 'venue_product_customization.product_id')
                    ->whereIn('venue_product_customization.venue_id', $venueid);
            }, '', '', 'left outer')
                ->Join('productformat', 'product.ProductId', '=', 'productformat.productid', 'left outer')
                ->Join('venueproduct', 'productformat.pfID', '=', 'venueproduct.productformatid', 'left outer')
                ->Join('checkin', 'product.ProductId', '=', 'checkin.ProductId', 'left outer')
                ->Join('venue', 'venue.VenueId', '=', 'product.producervenueid', 'left outer')
                ->where('venueproduct.VenueId', '=', $venueid)
                ->where('venueproduct.is_primary', '=', 1);
        }

        $products->orderBy('venueproduct_created_at', 'DESC');
        return $products;
    }

    public function isFavorite()
    {
        if (auth()->user() != null) {
            return $this->getFavorite()
                ->where([
                'UserId' => auth()->id()
            ])
                ->exists() == true ? 1 : 0;
        }
        if (isset($_GET['user_id'])) {
            return $this->getFavorite()
                ->where([
                'UserId' => $_GET['user_id']
            ])
                ->exists() == true ? true : false;
        }
        return 0;
    }

    static public function getProductFormat($ProductId)
    {
        $formats = Product::select([
            'product.Name as pname',
            'product.is_image_optimized',
            'product.ProductId',
            'product.ProductLogo',
            'product.slug',
            'product.id',
            'venue.latitude',
            'venue.longitude',
            'venue.Name as vname',
            'venue.deliverradiusinmiles',
            'venue.shiptostates',
            'productformat.pfID',
            'venueproduct.Price',
            'venue.VenueId as venueid',
            'productformat.format',
            'venueproduct.stockqty',
            'venue.pickradiusinmiles',
            'venueproduct.Id as vpid',
            'venue.deliveryfeestype',
            'venue.deliveryfees',
            'venue.shippingfeestype',
            'venue.shippingfees',
            'venue.mindeliveryamount',
            'venue.minshipamount',
            'venueproduct.noWebSales',
            'product.ProductLogo'
        ])->leftJoin('productformat', 'product.ProductId', '=', 'productformat.productid')
            ->leftJoin('venueproduct', 'productformat.pfID', '=', 'venueproduct.productformatid')
            ->leftJoin('venue', 'venueproduct.VenueId', '=', 'venue.VenueId')
            ->where('product.ProductId', '=', $ProductId)
            ->where('venueproduct.ProductId', '=', $ProductId)
            ->where('venueproduct.noWebSales', '=', 0)
            ->get();
        return $formats;
    }

    static public function getProductVenueName($ProductId)
    {
        $names = Product::where('ProductId', '=', $ProductId)->leftJoin('venue', 'venue.VenueId', '=', 'product.producervenueid')
            ->select('product.Name as pname', 'venue.Name as vname')
            ->get();
        return $names;
    }

    public function getNewModifyFormat()
    {
        $newformat = preg_replace('/[\/\\. ,:-]/', '-', $this->format);
        return $newformat;
    }

    public static function getCategoryName($productId)
    {
        $product = Product::select([
            'catid'
        ])->where([
            'ProductId' => $productId
        ])->first();
        if ($product != null) {
            $category = MainCategory::select([
                'MainCatName'
            ])->where([
                'MainCatId' => $product->catid
            ])->first();
            if ($category != null) {
                return html_entity_decode($category->MainCatName);
            }
        }
        return null;
    }

    public static function getSubCategoryName($productId)
    {
        $product = Product::select([
            'catid'
        ])->where([
            'ProductId' => $productId
        ])->first();
        if ($product != null) {
            $category = MainCategory::select([
                'MainCatName',
                'parent_id'
            ])->where([
                'MainCatId' => $product->catid
            ])->first();
            if ($category != null) {
                if ($category->parent != null) {
                    return html_entity_decode($category->parent->MainCatName);
                }
            }
        }
        return null;
    }

    public function getProductCategoryName($id)
    {
        $product = $this;
        if ($product->catid == null) {
            $mainCat = MainCategory::select([
                'MainCatName'
            ])->where([
                'MainCatId' => $product->maincatid
            ])->first();
            if ($mainCat != null) {
                return html_entity_decode($mainCat->MainCatName);
            }
        } else {
            $category = self::getCategoryName($id);
            $subCategory = self::getSubCategoryName($id);
            $final = $category != null ? $category : null;
            $final .= $subCategory != null ? ' - ' . $subCategory : null;
            return $final;
        }
    }

    public function isAvailableForVenue($venueId)
    {
        if ($venueId == null) {
            return true;
        }
        if ($venueId != null) {
            if (! is_array($venueId)) {
                $venueId = [
                    $venueId
                ];
            }
            $venueProduct = VenueProduct::select([
                'ProductId'
            ])->where([
                'ProductId' => $this->ProductId
            ])
                ->whereIn('VenueId', $venueId)
                ->exists();
            if ($venueProduct == true) {
                return true;
            }
        }
        return false;
    }

    public function isNewProduct()
    {
        $venueprodcreatedata = $this->venueproduct_created_at;
        $dateFromDatabase = strtotime($venueprodcreatedata);
        $datewentyfourHoursAgo = strtotime("-24 hours");

        if ($dateFromDatabase >= $datewentyfourHoursAgo) {
            $isShowNewBadge = true;
        } else {
            $isShowNewBadge = false;
        }
        return $isShowNewBadge;
    }

    public function getMyRating()
    {
        $userId = getLoggedInUserId();
        if ($userId == null) {
            return 0;
        }
        $data = $this->productRating()
            ->selectRaw('AVG(checkin.Rating) AS average_rating')
            ->where([
            'UserId' => $userId
        ])
            ->get();
        return (($data != null) && isset($data[0]->average_rating)) ? $data[0]->average_rating : 0;
    }

    public function getFriendCheckInRating()
    {
        $userId = getLoggedInUserId();
        if ($userId == null) {
            return 0;
        }
        $data = Checkin::selectRaw('AVG(checkin.Rating) AS average_rating')->where([
            'ProductId' => $this->ProductId
        ])
            ->whereIn('UserId', function ($query) use ($userId) {
            $query->select([
                'friend_id'
            ])
                ->where(function ($q) use ($userId) {
                $q->where('user_id', $userId)
                    ->orWhere('friend_id', $userId);
            })
                ->from('friends');
        })
            ->first();
        return (($data != null) && ($data->average_rating != null)) ? $data->average_rating : 0;
    }

    public static $cats = [];

    function getChain($start, $end = null)
    {
        $category = MainCategory::select([
            'MainCatName',
            'MainCatId',
            'parent_id'
        ])->where([
            'MainCatId' => $end
        ])->first();
        if ($category != null) {
            static::$cats[] = [
                $category->MainCatId,
                $category->MainCatName
            ];
            if ($category->parent_id != $start) {
                $this->getChain($start, $category->parent_id);
            } else {
                $category = MainCategory::select([
                    'MainCatName',
                    'MainCatId'
                ])->where([
                    'MainCatId' => $start
                ])->first();
                if ($category != null) {
                    static::$cats[] = [
                        $category->MainCatId,
                        $category->MainCatName
                    ];
                }
            }
        }
        return static::$cats;
    }

    public function getCategoryChain($start, $end = null)
    {
        $cats = [];
        if ($end != null) {
            $cats = $this->getChain($start, $end);
        } else {
            $category = MainCategory::select([
                'MainCatName',
                'MainCatId'
            ])->where([
                'MainCatId' => $start
            ])->first();
            if ($category != null) {
                $cats[] = [
                    $category->MainCatId,
                    $category->MainCatName
                ];
            }
        }
        return $cats;
    }

    public function foodProduct()
    {
        return $this->hasMany(FoodProduct::class, 'product_id', 'ProductId');
    }
}