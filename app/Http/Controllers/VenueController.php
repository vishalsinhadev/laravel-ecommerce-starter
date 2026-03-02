<?php
/**
 * @author Vishal Sinha <vishalsinhadev@gmail.com>
 */
namespace App\Http\Controllers;

use App\Http\Resources\VenueResource;
use App\Http\Resources\BizUsers\BizUsersResource;
use App\Http\Resources\Venue\VenueDetailResource;
use App\Http\Resources\Venue\VenueHoursResource;
use App\Http\Resources\Venue\VenueStoreResource;
use App\Http\Resources\VenueSetting\VenueSettingResource;
use App\Http\Traits\ApiResponseTrait;
use App\Models\BizUsers;
use App\Models\EmailQueue;
use App\Models\Product;
use App\Models\StoreEnquiry;
use App\Models\Venue;
use App\Models\VenueHour;
use App\Models\VenueSetting;
use App\Service\VenueService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VenueController extends Controller
{
    use ApiResponseTrait;

    public $venue;

    public function __construct(VenueService $venueService)
    {
        $this->venue = $venueService;
    }

    public function getNearBy(Request $request)
    {
        $data = [];
        $result = $this->venue->getNearByVenue($request)->paginate(20);
        VenueResource::$distance = true;
        VenueResource::$userLat = $request->get('userlat');
        VenueResource::$userLng = $request->get('userlong');

        $data['result'] = VenueResource::collection($result);
        $data['pagination'] = getPaginationData($result);
        return $this->successWithData($data);
    }

    public function getAvailableStores(Request $request)
    {
        $data = [];
        $result = $this->venue->getAvailableStores($request)->paginate(20);
        $data['result'] = VenueResource::collection($result);
        $data['pagination'] = getPaginationData($result);
        return $this->successWithData($data);
    }

    /**
     * Get list of venue store which deliver product on given location
     */
    public function getVenueStoresByLocation(Request $request)
    {
        $data = [];
        $result = $this->venue->getVenueStoresByLocation($request)->paginate(20);
        $data['result'] = VenueResource::collection($result);
        $data['pagination'] = getPaginationData($result);
        return $this->successWithData($data);
    }

    // Will Remove
    public function detail(Request $request, $id)
    {
        $data = [];
        $userId = getLoggedInUserId();
        $venuelist = Venue::with([
            'venueCheckin',
            'venueProduct'
        ])->select([
            'venue.*',
            'favoritevenue.UserId as isFav',
            'user_notification.notification_type as notificationType'
        ])
            ->selectRaw('AVG(venue_checkin.rating) AS average_rating')
            ->where([
            'venue.VenueId' => $id
        ])
            ->Join('favoritevenue', function ($join) use ($userId) {
            $join->on('venue.VenueId', '=', 'favoritevenue.VenueId')
                ->where('favoritevenue.UserId', '=', $userId);
        }, '', '', 'left outer')
            ->Join('user_notification', function ($join) use ($userId) {
            $join->on('venue.VenueId', '=', 'user_notification.venueid')
                ->where('user_notification.userid', '=', $userId);
        }, '', '', 'left outer')
            ->Join('venue_checkin', 'venue.VenueId', '=', 'venue_checkin.venue_id', 'left outer')
            ->first();
        $data['result'] = new VenueDetailResource($venuelist);
        return $this->successWithData($data);
    }

    public function getCountry(Request $request)
    {
        $type = $request->type;

        $venue = Venue::whereIn('VenueId', function ($query) {
            $query->select('venueid')->from('venueproduct');
        });
        if ($type == 's') {
            $picks = $venue->selectRaw('DISTINCT(State)')
                ->where('State', '!=', 'NULL')
                ->orderBy('State', 'asc')
                ->get();
        } else {
            $picks = $venue->selectRaw('DISTINCT(Country)')
                ->where('Country', '!=', 'NULL')
                ->orderBy('Country', 'asc')
                ->get();
        }
        $countryarray = array();
        if ($type == 'c') {
            $countryarray = array();
            if (count($picks) > 0) {
                foreach ($picks as $picksdata) {
                    $countrydata = array();
                    $countrydata['Country'] = $picksdata->Country;
                    $subfinall = array();
                    if ($picksdata->Country) {
                        $picksstate = DB::table('venue')->whereIn('VenueId', function ($query) {
                            $query->select('venueid')
                                ->from('venueproduct');
                        })
                            ->select(DB::raw('DISTINCT(State)'))
                            ->where('Country', '=', $picksdata->Country)
                            ->where('State', '!=', 'NULL')
                            ->orderBy('State', 'asc')
                            ->get();
                        if (count($picksstate) > 0) {
                            foreach ($picksstate as $picksstatedata) {
                                $statedata = array();
                                $statedata['State'] = $picksstatedata->State;
                                $cityfinal = array();
                                if ($picksstatedata->State) {
                                    $pickscity = DB::table('venue')->whereIn('VenueId', function ($query) {
                                        $query->select('venueid')
                                            ->from('venueproduct');
                                    })
                                        ->select(DB::raw('DISTINCT(City)'))
                                        ->where('State', '=', $picksstatedata->State)
                                        ->where('City', '!=', 'NULL')
                                        ->orderBy('City', 'asc')
                                        ->get();
                                    if (count($pickscity) > 0) {
                                        foreach ($pickscity as $pickscitydata) {
                                            $citydata = array();
                                            $citydata['City'] = $pickscitydata->City;
                                            array_push($cityfinal, $citydata);
                                        }
                                    }
                                }
                                $statedata['citydata'] = $cityfinal;
                                array_push($subfinall, $statedata);
                            }
                        }
                    }
                    $countrydata['CountryStates'] = $subfinall;
                    array_push($countryarray, $countrydata);
                }
            }
        }
        if ($type == 's') {
            if ($picks) {
                $data = $picks;
                return $this->successWithData($data);
            } else {
                return $this->errorsWithMessage(true, 'No Data', 500);
            }
        } else {
            if ($countryarray) {
                $data = $countryarray;
                return $this->successWithData($data);
            } else {
                return $this->errorsWithMessage(true, 'No Data', 500);
            }
        }
    }

    public function byType(Request $request)
    {
        $data = [];
        $type = $request->type;
        $venues = Venue::with([
            'venueRating'
        ])->where([
            'venuetype' => $type
        ]);
        if ($request->get('q', '') != '') {
            $q = $request->get('q');
            $venues = $venues->where('Name', 'like', '%' . $q . '%');
        }
        $venues = $venues->orderBy('Name', 'ASC')->paginate();
        $data['result'] = VenueResource::collection($venues);
        $data['pagination'] = getPaginationData($venues);
        return $this->successWithData($data);
    }

    public function enquiry(Request $request)
    {
        $data = [];
        $this->validate($request, [
            'name' => 'required',
            'email' => 'required',
            'phone_no' => 'required',
            'store_name' => 'required',
            'address' => 'required',
            'store_type' => 'required',
            'about' => 'required'
        ]);
        $model = StoreEnquiry::create($request->only([
            'name',
            'email',
            'phone_no',
            'store_name',
            'address',
            'store_type',
            'about'
        ]));
        EmailQueue::add([
            'view' => 'mails.store-enquiry',
            'data' => [
                'model' => $model
            ],
            'subject' => "Store Enquiry",
            'to_email' => getAppConfig('email.bcc_email'),
            'to_name' => getAppConfig('email.bcc_name'),
            'cc_email' => null,
            'cc_name' => null,
            'bcc_email' => null,
            'bcc_name' => null
        ]);
        $data['result'] = $model;
        return $this->successWithData($data);
    }

    public function about($venueId)
    {
        $data = [];
        $venue = Venue::where([
            'VenueId' => $venueId
        ])->first();
        if ($venue == null) {
            return $this->errorsWithMessage(true, 'Venue Not Found', 500);
        }
        $venueHours = VenueHour::where([
            'venueid' => $venueId
        ])->get();
        $venueAdmin = BizUsers::where([
            'venueid' => $venueId,
            'biz_users_role' => 1
        ])->first();
        $productsCount = Product::select([
            'product.maincatid'
        ])->selectRaw('COUNT(DISTINCT product.ProductId) as total')
            ->Join('venueproduct', function ($join) {
            $join->on('product.ProductId', '=', 'venueproduct.ProductId')
                ->where('venueproduct.is_primary', '=', 1);
        }, '', '', 'left outer')
            ->Join('productformat', 'venueproduct.productformatid', '=', 'productformat.pfID', 'left outer')
            ->where('venueproduct.VenueId', $venueId)
            ->groupBy('product.maincatid')
            ->get();
        $venueSocial = VenueSetting::where([
            'venue_id' => $venueId
        ])->first();
        $data['venue'] = new VenueResource($venue);
        $data['venue_hours'] = VenueHoursResource::collection($venueHours);
        $data['user'] = new BizUsersResource($venueAdmin);
        $data['productsCount'] = $productsCount;
        $data['social_links'] = ($venueSocial == null) ? [] : new VenueSettingResource($venueSocial);
        return $this->successWithData($data);
    }

    public function getSlot($id, $type)
    {
        $data = [];
        $result = $this->venue->getVenueSlot($id, $type)->get();
        $data['result'] = VenueHoursResource::collection($result);
        return $this->successWithData($data);
    }

    public function storeNearMe(Request $request)
    {
        $data = [];
        $result = $this->venue->getStoreNearMe($request);
        $data['result'] = $result;
        return $this->successWithData($data);
    }

    public function getStoreLists(Request $request)
    {
        $data = [];
        $result = $this->venue->getStoreLists($request)->paginate(20);
        $data['result'] = VenueStoreResource::collection($result);
        $data['pagination'] = getPaginationData($result);
        return $this->successWithData($data);
    }

    public function cityByState(Request $request)
    {
        $this->validate($request, [
            'country' => 'required'
        ]);
        $data = [];
        $result = $this->venue->getCityByState($request);
        $data['result'] = $result;
        return $this->successWithData($data);
    }

    public function aboutDetail($venueId)
    {
        $data = [];
        if (is_numeric($venueId)) {
            $venue = Venue::where([
                'venue_id_integer' => $venueId
            ])->first();
            $venueId = $venue->VenueId;
        } else {
            $venue = Venue::where([
                'VenueId' => $venueId
            ])->first();
        }

        if ($venue == null) {
            return $this->errorsWithMessage(true, 'Venue Not Found', 500);
        }
        $venueHours = VenueHour::where([
            'venueid' => $venueId
        ])->get();
        $venueAdmin = BizUsers::where([
            'venueid' => $venueId,
            'biz_users_role' => 1
        ])->first();
        $productsCount = Product::select([
            'product.maincatid'
        ])->selectRaw('COUNT(DISTINCT product.ProductId) as total')
            ->Join('venueproduct', function ($join) {
            $join->on('product.ProductId', '=', 'venueproduct.ProductId')
                ->where('venueproduct.is_primary', '=', 1);
        }, '', '', 'left outer')
            ->Join('productformat', 'venueproduct.productformatid', '=', 'productformat.pfID', 'left outer')
            ->where('venueproduct.VenueId', $venueId)
            ->groupBy('product.maincatid')
            ->get();
        $venueSocial = VenueSetting::where([
            'venue_id' => $venueId
        ])->first();
        $data['venue'] = ($venue == null) ? [] : new VenueResource($venue);
        $data['venue_hours'] = ($venueHours == null) ? [] : VenueHoursResource::collection($venueHours);
        $data['user'] = ($venueAdmin == null) ? [] : new BizUsersResource($venueAdmin);
        $data['productsCount'] = $productsCount;
        $data['social_links'] = ($venueSocial == null) ? [] : new VenueSettingResource($venueSocial);
        return $this->successWithData($data);
    }

    public function share(Request $request, $venueId)
    {
        if (is_numeric($venueId)) {
            $venue = Venue::where([
                'venue_id_integer' => $venueId
            ])->first();
            $venueId = $venue->VenueId;
        } else {
            $venue = Venue::where([
                'VenueId' => $venueId
            ])->first();
        }
        if ($venue == null) {
            return $this->errorsWithMessage(true, 'Venue Not Found', 500);
        }
        $this->validate($request, [
            'to_email' => 'required',
            'note' => 'required'
        ]);
        $venueSetting = VenueSetting::where([
            'venue_id' => $venue->VenueId
        ])->first();
        $url = null;
        if ($venueSetting != null) {
            $url = $venueSetting->external_website;
            if ($url == null) {
                $url = $venueSetting->sub_domain . "." . getAppConfig('url_domain');
            }
        }
        EmailQueue::add([
            'view' => 'mails.venue-share',
            'data' => [
                'data' => $request->get('note'),
                'venue' => $venue,
                'url' => $url
            ],
            'subject' => "A new Venue Store share with you",
            'to_email' => $request->get('to_email'),
            'to_name' => $request->get('to_email'),
            'cc_email' => null,
            'cc_name' => null,
            'bcc_email' => getAppConfig('email.bcc_email'),
            'bcc_name' => getAppConfig('email.bcc_name')
        ]);
        return $this->successWithMessage("Successfully Mail Sent to " . $request->get('to_email'));
    }
}