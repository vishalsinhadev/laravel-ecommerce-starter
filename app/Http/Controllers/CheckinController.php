<?php
/**
 * @author Vishal Sinha <vishalsinhadev@gmail.com>
 */
namespace App\Http\Controllers;

use App\Helper\FileHelper;
use App\Http\Resources\CheckinNearByResource;
use App\Http\Resources\CheckinResource;
use App\Http\Traits\ApiResponseTrait;
use App\Models\Checkin;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductRating;
use App\Service\CheckinService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Models\CheckinComments;
use App\Http\Resources\CheckinCommentResource;
use App\Models\User;

class CheckinController extends Controller
{
    use ApiResponseTrait;

    public $checkin;

    public function __construct(CheckinService $service)
    {
        $this->checkin = $service;
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function byProduct(Request $request)
    {
        $data = [];
        $userid = getLoggedInUserId();
        $search = $request->get('q', null);
        $topsearch = Checkin::with([
            'like',
            'nearvenue',
            'purchasevenue'
        ])->select([
            'checkin.*',
            'product.Name as productname',
            'venue.Name as venuename'
        ])
            ->selectRaw('COUNT(checkincomments.comment) AS comment_count')
            ->selectRaw('COUNT(checkinlike.likereaction) AS like_count')
            ->join('product', 'product.ProductId', '=', 'checkin.ProductId')
            ->Join('venue', 'venue.VenueId', '=', 'product.producervenueid', 'left outer')
            ->Join('checkincomments', 'checkincomments.checkinid', '=', 'checkin.CheckinId', 'left outer')
            ->Join('checkinlike', 'checkinlike.checkinid', '=', 'checkin.CheckinId', 'left outer');

        $productId = $request->get('product_id', null);
        if ($productId != null) {
            $topsearch->where([
                'checkin.ProductId' => $productId
            ]);
        }

        if ($search) {
            $topsearch = $topsearch->where('product.Name', 'like', '%' . $search . '%');
        }
        // getCustomQuery($topsearch->groupBy('checkin.ProductId'));
        $sortBy = $request->get('sort_by', null);
        if ($sortBy != null) {
            $sortByOrder = $request->get('sort_by_order', null);
            switch ($sortBy) {
                case 'product_name':
                    $topsearch->orderBy('product.Name', $sortByOrder);
                    break;
                case 'rating':
                    $topsearch->orderBy('checkin.Rating', 'DESC');
                    break;
            }
        } else {
            $topsearch = $topsearch->orderBy('checkin.created_at', 'desc');
        }
        $topsearch = $topsearch->groupBy('checkin.CheckinId')->paginate();
        $data['result'] = CheckinNearByResource::collection($topsearch);
        $data['pagination'] = getPaginationData($topsearch);
        return $this->successWithData($data);
    }

    public function mine(Request $request)
    {
        $data = [];
        $userid = getLoggedInUserId();
        $search = $request->get('q', null);
        try {
            $topsearch = Checkin::with([
                'like',
                'nearvenue',
                'purchasevenue'
            ])->select([
                'checkin.*',
                'product.Name as productname',
                'venue.Name as venuename'
            ])
                ->selectRaw('COUNT(checkincomments.comment) AS comment_count')
                ->selectRaw('COUNT(checkinlike.likereaction) AS like_count')
                ->where([
                'checkin.UserId' => $userid
            ])
                ->join('product', 'product.ProductId', '=', 'checkin.ProductId')
                ->Join('venue', 'venue.VenueId', '=', 'product.producervenueid', 'left outer')
                ->Join('checkincomments', 'checkincomments.checkinid', '=', 'checkin.CheckinId', 'left outer')
                ->Join('checkinlike', 'checkinlike.checkinid', '=', 'checkin.CheckinId', 'left outer');
            $productId = $request->get('product_id', null);
            if ($productId != null) {
                $topsearch->where([
                    'checkin.ProductId' => $productId
                ]);
            }
            if ($search) {
                $topsearch = $topsearch->where('product.Name', 'like', '%' . $search . '%');
            }
            $sortBy = $request->get('sort_by', null);
            if ($sortBy != null) {
                $sortByOrder = $request->get('sort_by_order', null);
                switch ($sortBy) {
                    case 'product_name':
                        $topsearch->orderBy('product.Name', $sortByOrder);
                        break;
                    case 'rating':
                        $topsearch->orderBy('checkin.Rating', 'DESC');
                        break;
                }
            } else {
                $topsearch = $topsearch->orderBy('checkin.created_at', 'desc');
            }
            // getCustomQuery($topsearch->groupBy('checkin.ProductId'));
            $topsearch = $topsearch->groupBy('checkin.CheckinId')->paginate();

            $user = User::where([
                'Id' => $userid
            ])->first();
            if ($user != null) {
                CheckinNearByResource::$lat = $user->latitude;
                CheckinNearByResource::$long = $user->longitude;
                CheckinNearByResource::$userid = $userid;
            }

            $data['result'] = CheckinNearByResource::collection($topsearch);
            $data['pagination'] = getPaginationData($topsearch);
            return $this->successWithData($data);
        } catch (\Exception $e) {
            $data['err'] = $e->getMessage();
            return $this->successWithData($data);
        }
    }

    public function friend(Request $request)
    {
        $data = [];
        $userid = getLoggedInUserId();
        $search = $request->get('q', null);
        $topsearch = Checkin::with([
            'like',
            'nearvenue',
            'purchasevenue'
        ])->select([
            'checkin.*',
            'product.Name as productname',
            'venue.Name as venuename'
        ])
            ->selectRaw('COUNT(checkincomments.comment) AS comment_count')
            ->selectRaw('COUNT(checkinlike.likereaction) AS like_count')
            ->where(function ($q) {
            $q->whereIn('checkin.UserId', function ($q) {
                return $q->select('user_id')
                    ->where('friend_id', getLoggedInUserId())
                    ->from('friends');
            })
                ->orWhereIn('checkin.UserId', function ($q) {
                return $q->select('user_id')
                    ->where('friend_id', getLoggedInUserId())
                    ->from('friends');
            });
        })
            ->join('product', 'product.ProductId', '=', 'checkin.ProductId')
            ->Join('venue', 'venue.VenueId', '=', 'product.producervenueid', 'left outer')
            ->Join('checkincomments', 'checkincomments.checkinid', '=', 'checkin.CheckinId', 'left outer')
            ->Join('checkinlike', 'checkinlike.checkinid', '=', 'checkin.CheckinId', 'left outer');

        $friendId = $request->get('friend_id', null);
        if ($friendId != null) {
            $topsearch->where([
                'checkin.UserId' => $friendId
            ]);
        }
        $productId = $request->get('product_id', null);
        if ($productId != null) {
            $topsearch->where([
                'checkin.ProductId' => $productId
            ]);
        }
        if ($search) {
            $topsearch = $topsearch->where('product.Name', 'like', '%' . $search . '%');
        }
        // getCustomQuery($topsearch->groupBy('checkin.ProductId'));
        $sortBy = $request->get('sort_by', null);
        if ($sortBy != null) {
            $sortByOrder = $request->get('sort_by_order', null);
            switch ($sortBy) {
                case 'product_name':
                    $topsearch->orderBy('product.Name', $sortByOrder);
                    break;
                case 'rating':
                    $topsearch->orderBy('checkin.Rating', 'DESC');
                    break;
            }
        } else {
            $topsearch = $topsearch->orderBy('checkin.created_at', 'desc');
        }
        $topsearch = $topsearch->groupBy('checkin.CheckinId')->paginate();
        $data['result'] = CheckinNearByResource::collection($topsearch);
        $data['pagination'] = getPaginationData($topsearch);
        return $this->successWithData($data);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function nearby(Request $request)
    {
        $data = [];
        $userid = getLoggedInUserId();
        $userlat = $request->userlat;
        $userlong = $request->userlong;
        $radius = $request->radius;
        $search = $request->get('q', null);

        if (($request->get('userlat', null) == null) || ($request->get('userlong', null) == null) || ($request->get('radius', null) == null)) {
            return $this->errorsWithMessage(true, 'lat long and radius are required', 500);
        }

        $ids = Checkin::getNearestCheckins($request->get('userlat'), $request->get('userlong'), $request->get('radius'))->toArray();

        $topsearch = Checkin::with([
            'like',
            'nearvenue',
            'purchasevenue'
        ])->select([
            'checkin.*',
            'product.Name as productname',
            'venue.Name as venuename'
        ])
            ->selectRaw('COUNT(checkincomments.comment) AS comment_count')
            ->selectRaw('COUNT(checkinlike.likereaction) AS like_count')
            ->whereIn('checkin.CheckinId', $ids)
            ->join('product', 'product.ProductId', '=', 'checkin.ProductId')
            ->Join('venue', 'venue.VenueId', '=', 'product.producervenueid', 'left outer')
            ->Join('checkincomments', 'checkincomments.checkinid', '=', 'checkin.CheckinId', 'left outer')
            ->Join('checkinlike', 'checkinlike.checkinid', '=', 'checkin.CheckinId', 'left outer');

        if ($search) {
            $topsearch = $topsearch->where('product.Name', 'like', '%' . $search . '%');
        }
        $newvenuelist = implode(',', $ids);
        $sortBy = $request->get('sort_by', null);
        if ($sortBy != null) {
            $sortByOrder = $request->get('sort_by_order', null);
            switch ($sortBy) {
                case 'product_name':
                    $topsearch->orderBy('product.Name', $sortByOrder);
                    break;
                case 'rating':
                    $topsearch->orderBy('checkin.Rating', 'DESC');
                    break;
            }
        } else {
            $topsearch = $topsearch->orderByRaw("field(checkin.CheckinId,$newvenuelist)");
        }
        $topsearch = $topsearch->groupBy('checkin.CheckinId');
        $topsearch = $topsearch->paginate();
        CheckinNearByResource::$lat = $userlat;
        CheckinNearByResource::$long = $userlong;
        CheckinNearByResource::$userid = $userid;
        $data['result'] = CheckinNearByResource::collection($topsearch);
        $data['pagination'] = getPaginationData($topsearch);
        return $this->successWithData($data);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $data = [];
        $UserId = getLoggedInUserId();
        if ($request->userlat == null) {
            $user = auth()->user();
            if ($user) {
                $userlat = $user->latitude;
                $userlong = $user->longitude;
            }
        } else {
            $userlat = $request->userlat;
            $userlong = $request->userlong;
        }

        $productid = $request->productid;

        if (is_numeric($productid)) {
            $pId = Product::select([
                'ProductId'
            ])->where([
                'id' => $productid
            ])->first();
            if ($pId == null) {
                return $this->errorsWithMessage(true, 'Product Not Found', 500);
            }
            $productid = $pId->ProductId;
        }

        $friendid = $request->friendid;
        $modeltext = $request->checkintext;
        $prodrating = $request->prodrating;
        $servingstyle = $request->servingstyle;
        $flavourprofile = $request->flavourprofile;
        $purchasevenueid = $request->purchasevenueid;
        $nearvenueid = $request->nearvenueid;
        $cdate = date('Y-m-d h:i:s');
        $model = new Checkin();
        $model->UserId = $UserId;
        $model->ProductId = $productid;
        $model->Rating = $prodrating;
        $model->purchasevenueid = $purchasevenueid;
        $model->Comment = $modeltext;
        $model->FriendId = $friendid;
        $model->userlat = $userlat;
        $model->userlong = $userlong;
        $model->flavourprofile = $flavourprofile;
        $model->servingstyle = $servingstyle;
        $model->nearvenueid = $nearvenueid;
        $model->addeddate = $cdate;
        $model->privacy = $request->get('privacy', 0);
        $image = $request->file('avatar');
        if ($image) {
            $imageFileName = 'checkin_' . $UserId . '-' . time() . '.' . $image->getClientOriginalExtension();
            $s3 = Storage::disk('s3');
            $filePath = createFilePath("Checkin/{$imageFileName}");
            $s3->put($filePath, file_get_contents($image));
            $model->Image = $imageFileName;
        }
        if ($model->save()) {
            if ($image) {
                $product = Product::where([
                    'ProductId' => $productid
                ])->first();

                if ($product->ProductLogo == null || $product->ProductLogo == 'badge-default.png') {
                    $imageFileName = $productid . '_' . $image->getClientOriginalName() . '-' . time() . '.' . $image->getClientOriginalExtension();
                    $s3 = Storage::disk('s3');
                    $filePath = createFilePath("Product/{$productid}/$imageFileName");
                    $s3->put($filePath, file_get_contents($image));

                    $product->update([
                        'ProductLogo' => $imageFileName,
                        'is_image_optimized' => 0
                    ]);
                }
                $imageFileName = $image->getClientOriginalName() . '-' . time() . '.' . $image->getClientOriginalExtension();
                $s3 = Storage::disk('s3');
                $filePath = createFilePath("ProductImage/$imageFileName");
                $s3->put($filePath, file_get_contents($image));

                ProductImage::createFile($productid, $model, $imageFileName, $model->CheckinId);
            }
            $data['result'] = new CheckinResource($model);
            return $this->successWithData($data);
        }
    }

    /**
     * Display the specified resource.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $data = [];
        $UserId = getLoggedInUserId();
        $userlat = $request->userlat;
        $userlong = $request->userlong;
        $productid = $request->productid;
        $friendid = $request->friendid;
        $checkintext = $request->checkintext;
        $prodrating = $request->prodrating;
        $servingstyle = $request->servingstyle;
        $flavourprofile = $request->flavourprofile;
        $purchasevenueid = $request->purchasevenueid;
        $nearvenueid = $request->nearvenueid;
        $checkinid = $id; // $request->checkinid;
        $model = Checkin::where([
            'CheckinId' => $checkinid,
            'UserId' => $UserId
        ])->first();
        if (! $model) {
            return $this->errorsWithMessage(true, 'Checkin not exists.', 500);
        }
        if ($image = $request->file('files')) {
            if ($model->Image != null) {
                FileHelper::removeFileInS3("Checkin/$model->Image");
            }

            $product = Product::where([
                'ProductId' => $productid
            ])->first();
            $imageFileName = $image->getClientOriginalName() . '-' . $UserId . '-' . time() . '.' . $image->getClientOriginalExtension();
            $s3 = Storage::disk('s3');
            $filePath = createFilePath("Checkin/{$imageFileName}");
            $s3->put($filePath, file_get_contents($image));
            if ($product->ProductLogo == $model->Image || $product->ProductLogo == 'badge-default.png') {
                $product->update([
                    'ProductLogo' => $imageFileName,
                    'is_image_optimized' => 0
                ]);
                $s3 = Storage::disk('s3');
                $filePath = createFilePath("Product/{$productid}/{$imageFileName}");
                $s3->put($filePath, file_get_contents($image));
            }
            $model->update([
                'Image' => $imageFileName
            ]);
            // $imageFileName = $image->getClientOriginalName() . '-' . time() . '.' . $image->getClientOriginalExtension();
            ProductImage::createFile($productid, $model, $imageFileName, $model->CheckinId);
            $s3 = Storage::disk('s3');
            $filePath = createFilePath("ProductImage/{$imageFileName}");
            $s3->put($filePath, file_get_contents($image));
        }

        $model->update([
            'ProductId' => $productid,
            'Rating' => $prodrating,
            'purchasevenueid' => $purchasevenueid,
            'Comment' => $checkintext,
            'FriendId' => $friendid,
            'userlat' => $userlat,
            'userlong' => $userlong,
            'flavourprofile' => $flavourprofile,
            'servingstyle' => $servingstyle,
            'nearvenueid' => $nearvenueid,
            'servingstyle' => $servingstyle
        ]);

        $data['result'] = new CheckinResource($model);
        return $this->successWithData($data);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function delete(Request $request)
    {
        $UserId = getLoggedInUserId();
        $checkinid = $request->checkinid;
        Checkin::deleteRelated($checkinid);
        Checkin::where([
            'CheckinId' => $checkinid,
            'UserId' => $UserId
        ])->delete();
        return $this->successWithData([], 'Successfully Deleted');
    }

    public function venue(Request $request)
    {
        $data = [];
        $venueid = $request->venueid;
        $search = $request->searchtext;
        $topsearch = Checkin::with([
            'like',
            'nearvenue',
            'purchasevenue'
        ])->select([
            'checkin.*',
            'product.Name as productname',
            'venue.Name as venuename'
        ])
            ->selectRaw('COUNT(checkincomments.comment) AS comment_count')
            ->selectRaw('COUNT(checkinlike.likereaction) AS like_count')
            ->where([
            'checkin.purchasevenueid' => $venueid
        ])
            ->orwhere('checkin.nearvenueid', '=', $venueid)
            ->join('product', 'product.ProductId', '=', 'checkin.ProductId')
            ->Join('venue', 'venue.VenueId', '=', 'product.producervenueid', 'left outer')
            ->Join('checkincomments', 'checkincomments.checkinid', '=', 'checkin.CheckinId', 'left outer')
            ->Join('checkinlike', 'checkinlike.checkinid', '=', 'checkin.CheckinId', 'left outer');

        if ($search) {
            $topsearch = $topsearch->where('product.Name', 'like', '%' . $search . '%');
        }
        $topsearch = $topsearch->groupBy('checkin.CheckinId')
            ->orderBy('checkin.addeddate', 'desc')
            ->paginate();

        $data['result'] = CheckinNearByResource::collection($topsearch);
        $data['pagination'] = getPaginationData($topsearch);
        return $this->successWithData($data);
    }

    public function list($id, Request $request)
    {
        if (is_numeric($id)) {
            $pId = Product::select([
                'ProductId'
            ])->where([
                'id' => $id
            ])->first();
            if ($pId == null) {
                return $this->errorsWithMessage(true, 'Product Not Found', 500);
            }
            $id = $pId->ProductId;
        }
        $totalAvgRating = Checkin::where([
            'ProductId' => $id
        ])->avg('Rating');
        $totalCount = Checkin::where([
            'ProductId' => $id
        ])->count();
        $one = Checkin::where([
            'ProductId' => $id
        ])->where('Rating', '>', 0)
            ->where('Rating', '<=', 1)
            ->count();
        $two = Checkin::where([
            'ProductId' => $id
        ])->where('Rating', '>', 1)
            ->where('Rating', '<=', 2)
            ->count();
        $three = Checkin::where([
            'ProductId' => $id
        ])->where('Rating', '>', 2)
            ->where('Rating', '<=', 3)
            ->count();
        $four = Checkin::where([
            'ProductId' => $id
        ])->where('Rating', '>', 3)
            ->where('Rating', '<=', 4)
            ->count();
        $five = Checkin::where([
            'ProductId' => $id
        ])->where('Rating', '>', 4)
            ->where('Rating', '<=', 5)
            ->count();

        $result = Checkin::where([
            'ProductId' => $id
        ]);

        if ($request->has('sort_by')) {
            $sortBy = $request->get('sort_by');

            switch ($sortBy) {
                case 'newest':
                    $result->orderBy('created_at', 'DESC');
                    break;
                case 'oldest':
                    $result->orderBy('created_at', 'ASC');
                    break;
                case 'ratehighlow':
                    $result->orderBy('Rating', 'DESC');
                    break;
                case 'ratelowhigh':
                    $result->orderBy('Rating', 'ASC');
                    break;
            }
        } else {
            $result->orderBy('created_at', 'DESC');
        }
        $result = $result->paginate();

        $data = [];
        $data['result'] = CheckinResource::collection($result);
        $data['rating'] = compact('totalAvgRating', 'totalCount', 'one', 'two', 'three', 'four', 'five');
        $data['pagination'] = getPaginationData($result);
        return $this->successWithData($data);
    }

    public function getComments($checkInId)
    {
        $result = CheckinComments::where([
            'checkinid' => $checkInId
        ])->paginate();
        $data = [];
        $data['result'] = CheckinCommentResource::collection($result);
        $data['pagination'] = getPaginationData($result);
        return $this->successWithData($data);
    }
}
