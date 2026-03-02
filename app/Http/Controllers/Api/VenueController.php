<?php
/**
 * @author Sinha
 */
namespace App\Http\Controllers\Api;

use App\Models\User;
use App\Http\Controllers\Controller;
use App\Models\Checkin;
use App\Models\FavouriteVenue;
use App\Models\UserVenueNotification;
use App\Models\Venue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VenueController extends Controller
{

    public function venuedetail(Request $request)
    {
        $userid = getLoggedInUserId();
        $VenueId = $request->VenueId;

        $newfinal = array();

        $venuelist = Venue::where('VenueId', '=', $VenueId)->get();

        if (count($venuelist) > 0) {
            $final = array();
            $subfinall = array();
            $j = 0;
            foreach ($venuelist as $venuelistdata) {
                $unfavourite = FavouriteVenue::where('VenueId', $venuelistdata->VenueId)->where('UserId', '=', $userid)->first();
                if ($unfavourite) {
                    $favorite = '1';
                } else {
                    $favorite = '0';
                }

                $totalinterest = FavouriteVenue::where('VenueId', $venuelistdata->VenueId)->get()->count();

                $venueid = $venuelistdata->VenueId;

                $totalcheckin = Checkin::where('purchasevenueid', '=', $venueid)->orwhere('nearvenueid', '=', $venueid)->count();

                $uniquecheckin = Checkin::where('purchasevenueid', '=', $venueid)->orwhere('nearvenueid', '=', $venueid)
                    ->groupBy('UserId')
                    ->get();

                $venuehours = DB::table('venuehours')->where('venueid', '=', $venueid)
                    ->where('venuetimings', '=', 'pickup')
                    ->get();

                $venuehoursfinal = [];

                foreach ($venuehours as $venuehour) {
                    $venuehoursarray = [];
                    $venuehoursarray['dayname'] = $venuehour->dayname;
                    $venuehoursarray['isclosed'] = $venuehour->isclosed;
                    if ($venuehour->isclosed == 0) {
                        $mins = ($venuehour->opentimemins == 0) ? '00' : $venuehour->opentimemins;
                        $openTime = $venuehour->opentimehours . ':' . $mins . ':00';
                        $openTime = date('h:i A', strtotime($openTime));
                        $venuehoursarray['opentime'] = $openTime;

                        $closemins = ($venuehour->closedtimemins == 0) ? '00' : $venuehour->closedtimemins;
                        $closeTime = $venuehour->closedtimehours . ':' . $closemins . ':00';
                        $closeTime = date('h:i A', strtotime($closeTime));
                        $venuehoursarray['closedtime'] = $closeTime;
                    }
                    $venuehoursarray['venueid'] = $venuehour->venueid;
                    array_push($venuehoursfinal, $venuehoursarray);
                }

                $uniquepatron = Checkin::select(DB::raw('*, count(*) as abc'))->where('purchasevenueid', '=', $venueid)
                    ->orwhere('nearvenueid', '=', $venueid)
                    ->orderBy('abc', 'desc')
                    ->groupBy('UserId')
                    ->get();

                $uniquepatronfinal = array();
                if ($uniquepatron) {
                    foreach ($uniquepatron as $uniquepatrondata) {
                        $uniquepatronarray = array();
                        $uniquepatronarray['userid'] = $uniquepatrondata->UserId;
                        $fuserdata = User::where('Id', '=', $uniquepatrondata->UserId)->first();
                        $fusername = $fuserdata['FirstName'] . ' ' . $fuserdata['LastName'];
                        $fuserpic = $fuserdata['ProfilePic'];

                        $uniquepatronarray['fusername'] = $fusername;
                        $uniquepatronarray['fuserpic'] = $fuserpic;
                        array_push($uniquepatronfinal, $uniquepatronarray);
                    }
                }

                // $venumenu = DB::table('venuemenu')->where('venueid', '=', $venueid)->get();
                $venumenufinal = array();
                /*
                 * if ($venumenu) {
                 * foreach ($venumenu as $venumenudata) {
                 * $venumenuarray = array();
                 *
                 * $venueproduct = DB::table('venueproduct')->where('venuemenuid', '=', $venumenudata->Id)->paginate(10); // ->get();
                 * $productlistfinal = array();
                 * foreach ($venueproduct as $venueproductdata) {
                 * $productlist = Product::where('ProductId', '=', $venueproductdata->ProductId)->get();
                 *
                 * foreach ($productlist as $productlistdata) {
                 * $prating = DB::table('productrating')->where('ProductId', $productlistdata->ProductId)->avg('Rating');
                 * $productlistarray = array();
                 * $productlistarray['ProductId'] = $productlistdata->ProductId;
                 * $productlistarray['Name'] = $productlistdata->Name;
                 * $productlistarray['Region'] = $productlistdata->Region;
                 * $productlistarray['ABV'] = $productlistdata->ABV;
                 * $productlistarray['Producttype'] = $productlistdata->ProdType;
                 * $productlistarray['ProductLogo'] = $productlistdata->ProductLogo;
                 * $productlistarray['ibu'] = $productlistdata->ibu;
                 *
                 * $maincategory = MainCategory::where('MainCatId', '=', $productlistdata->maincatid)->value('MainCatName');
                 * $category = MainCategory::where('MainCatId', '=', $productlistdata->maincatid)->value('MainCatName');
                 *
                 * $productlistarray['maincategory'] = $maincategory;
                 * $productlistarray['category'] = $category;
                 *
                 * $productlistarray['prating'] = round($prating);
                 * $venuname = DB::table('venue')->where('VenueId', '=', $productlistdata->producervenueid)->value('Name');
                 * $productlistarray['venuname'] = $venuname;
                 * array_push($productlistfinal, $productlistarray);
                 * }
                 * }
                 *
                 * $venumenuarray['menuid'] = $venumenudata->Id;
                 * $venumenuarray['menuname'] = $venumenudata->menuname;
                 * $venumenuarray['menutype'] = $venumenudata->menutype;
                 * $venumenuarray['productdata'] = $productlistfinal;
                 * $venumenuarray['prodcount'] = $venueproduct->total();
                 *
                 * array_push($venumenufinal, $venumenuarray);
                 * }
                 * }
                 */

                if ($userid) {
                    $venuenotification = DB::table('user_notification')->where('userid', '=', $userid)
                        ->where('venueid', '=', $VenueId)
                        ->value('notification_type');
                } else {
                    $venuenotification = '';
                }

                $countvenueproduct = DB::table('venueproduct')->where('venueid', '=', $VenueId)->count();

                $rec = array();
                $rec['VenueId'] = $venuelistdata->VenueId;
                $rec['Name'] = $venuelistdata->Name;
                $rec['venuetype'] = $venuelistdata->venuetype;
                $rec['VenueLogo'] = $venuelistdata->VenueLogo;
                $rec['VenueFullLogo'] = $venuelistdata->getFileFromS3();
                $rec['Address1'] = $venuelistdata->Address1;
                $rec['Address2'] = $venuelistdata->Address2;
                $rec['City'] = $venuelistdata->City;
                $rec['State'] = $venuelistdata->State;
                $rec['Country'] = $venuelistdata->Country;
                $rec['Zip'] = $venuelistdata->Zip;
                $rec['Phone'] = $venuelistdata->Phone;
                $rec['Description'] = $venuelistdata->Description;
                $rec['website'] = $venuelistdata->website;
                $rec['fblink'] = $venuelistdata->fblink;
                $rec['twlink'] = $venuelistdata->twlink;
                $rec['paymentexp'] = $venuelistdata->paymentexp;
                $rec['fblink'] = $venuelistdata->fblink;
                $rec['twlink'] = $venuelistdata->twlink;
                $rec['totalcheckin'] = $totalcheckin;
                $rec['uniquecheckin'] = count($uniquecheckin);
                $rec['venuenotification'] = $venuenotification;
                // $rec['monthlycheckin'] = $cdata;
                $rec['venuehours'] = $venuehoursfinal;
                $rec['uniquepatron'] = $uniquepatronfinal;
                $rec['menudata'] = $venumenufinal;
                $rec['countvenueproduct'] = $countvenueproduct;
                array_push($final, $rec);
            }
            return json_encode(array(
                'status' => 1,
                'response' => $final
            ));
        } else {
            return json_encode(array(
                'status' => 0,
                'response' => 'No Product List here'
            ));
        }
    }

    public function venuenotification(Request $request)
    {
        $userid = getLoggedInUserId();
        
        $VenueId = $request->VenueId;
        $notificationtype = $request->notifytype;

        if ($userid == '') {
            return json_encode(array(
                'status' => 0,
                'response' => 'Please login.'
            ));
        }

        $userexist = DB::table('users')->where('Id', '=', $userid)->first();
        if ($userexist == null) {
            return json_encode(array(
                'status' => 0,
                'response' => 'User not exist.'
            ));
        }

        $venueexist = Venue::where('VenueId', '=', $VenueId)->first();
        if ($venueexist == null) {
            return json_encode(array(
                'status' => 0,
                'response' => 'Venue not exist.'
            ));
        }

        try {
            $id = UserVenueNotification::updateOrCreate([
                'userid' => $userid,
                'venueid' => $VenueId
            ], [
                'notification_type' => $notificationtype
            ]);
            return json_encode(array(
                'status' => 1,
                'response' => 'Updated.'
            ));
        } catch (\Exception $e) {
            return json_encode(array(
                'status' => 0,
                'response' => $e->getMessage()
            ));
        }
    }

    public function venueproductname(Request $request)
    {
        $picks = DB::table('venueproduct')->select('venue.VenueId', 'venue.Name')
            ->Join('venue', 'venue.VenueId', '=', 'venueproduct.VenueId')
            ->groupBy('venueproduct.VenueId')
            ->get();

        if ($picks) {
            return json_encode(array(
                'status' => 1,
                'response' => $picks
            ));
        } else {
            return json_encode(array(
                'status' => 0,
                'response' => 'No Venue.'
            ));
        }
    }
}