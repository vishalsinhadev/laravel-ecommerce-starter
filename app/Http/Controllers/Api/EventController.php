<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\FavouriteEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EventController extends Controller
{

    public function getinterestedevents(Request $request)
    {
        $userid = getLoggedInUserId();
        $sortby = $request->sortby;
        $getdata = $request->getdata;

        $date = new \DateTime();
        $date->modify('+30 days');
        $formatted_datetime = $date->format('Y-m-d H:i:s');
        $formatted_date = $date->format('Y-m-d');

        $to = date('Y-m-d');
        $cdatetime = date('Y-m-d H:i:s');
        // echo $cdatetime;die();
        DB::enableQueryLog();

        $trendingeventlist = Event::select('event.*')->Join('favoriteevent', 'favoriteevent.EventId', '=', 'event.EventId')
            ->whereBetween('Startdate', [
            $cdatetime,
            $formatted_datetime
        ])
            ->where('favoriteevent.UserId', '=', $userid)
            ->groupBy('favoriteevent.EventId');

        if ($sortby == '')
            $trendingeventlist = $trendingeventlist->orderBy('event.Startdate', 'asc'); // ->get();

        if ($getdata == 'web') {
            if ($sortby == 'nameaz') {
                $trendingeventlist = $trendingeventlist->orderBy('event.Name', 'asc'); // usort($newfinal, array($this, "trendingaz") );
            }
            if ($sortby == 'nameza') {
                $trendingeventlist = $trendingeventlist->orderBy('event.Name', 'desc'); // usort($newfinal, array($this, "trendingza") );
            }
        }
        $trendingeventlist = $trendingeventlist->get();
        /*
         * dd(DB::getQueryLog());
         * DB::enableQueryLog();
         * $trendingeventlist = FavouriteEvent::groupBy('EventId')->get();
         * dd(DB::getQueryLog());
         */
        $newfinal = array();
        if (count($trendingeventlist) > 0) {
            // foreach($trendingeventlist as $trendingeventlistdata)
            // {
            // $eventlist = DB::table('event')->where('EventId', '=', $trendingeventlistdata->EventId)->get();

            $final = array();
            $subfinall = array();
            $j = 0;
            foreach ($trendingeventlist as $eventlistdata) // eventlist as
            {
                $addedby = $eventlistdata->AddedBy;
                $venuedetail = DB::table('venue')->where('VenueId', '=', $addedby)->get();
                $venuearr = array();
                if (count($venuedetail) > 0) {
                    $j = 0;
                    foreach ($venuedetail as $venuedetailarray) {
                        $venuearr[$j]['Name'] = $venuedetailarray->Name;
                        $venuearr[$j]['Phone'] = $venuedetailarray->Phone;
                        $venuearr[$j]['VenueId'] = $venuedetailarray->VenueId;
                        $j ++;
                    }
                }

                $unfavourite = FavouriteEvent::where('EventId', $eventlistdata->EventId)->where('UserId', '=', $userid)->first();
                if ($unfavourite) {
                    $favorite = '1';
                } else {
                    $favorite = '0';
                }

                $totalinterest = FavouriteEvent::where('EventId', $eventlistdata->EventId)->get()->count();

                $eventstartdate = $eventlistdata->Startdate;
                $eventenddate = $eventlistdata->Enddate;
                $neweventstartdate = date('M d, Y h:i A', strtotime($eventstartdate));
                $neweventenddate = date('M d, Y h:i A', strtotime($eventenddate));

                $eventlistarray = array();
                $eventlistarray['EventId'] = $eventlistdata->EventId;
                $eventlistarray['Name'] = $eventlistdata->Name;
                $eventlistarray['Startdate'] = $neweventstartdate; // $eventlistdata->Startdate;
                $eventlistarray['Enddate'] = $neweventenddate; // $eventlistdata->Enddate;
                $eventlistarray['description'] = $eventlistdata->Description;
                $eventlistarray['AddedDate'] = $eventlistdata->AddedDate;
                $eventlistarray['EventLogo'] = $eventlistdata->EventLogo;
                $eventlistarray['fullEventLogo'] = null;//$eventlistdata->getEventImageUrl(); // FileHelper::getEventFile("events/{$eventlistdata->EventId}/{$eventlistdata->EventLogo}");
                $eventlistarray['Address1'] = $eventlistdata->Address1;
                $eventlistarray['Address2'] = $eventlistdata->Address2;
                $eventlistarray['City'] = $eventlistdata->City;
                $eventlistarray['State'] = $eventlistdata->State;
                $eventlistarray['ZipCde'] = $eventlistdata->ZipCde;
                $eventlistarray['Phone'] = $eventlistdata->Phone;
                $eventlistarray['isFavorite'] = $favorite;
                $eventlistarray['totalinterest'] = $totalinterest;
                $eventlistarray['hosteddetail'] = $venuearr;
                array_push($final, $eventlistarray);
            }
            /*
             * $rec = array();
             * $rec['EventId'] = $trendingeventlistdata->EventId;
             * $rec['TrendingEventData'] = $final;
             * array_push($newfinal,$rec);
             */
            // }

            return json_encode(array(
                'status' => 1,
                'response' => $final
            ));
        } else {
            return json_encode(array(
                'status' => 0,
                'response' => 'No Events List here'
            ));
        }
    }

    public function getevents(Request $request)
    {
        $userid = getLoggedInUserId();
        $type = $request->type;
        $sortby = $request->sortby;
        $getdata = $request->getdata;
        if ($type == 'global') {
            $date = new \DateTime();
            $date->modify('-5 days');
            $formatted_datetime = $date->format('Y-m-d H:i:s');
            $formatted_date = $date->format('Y-m-d');

            // $from = date('2018-01-01');
            $to = date('Y-m-d');
            $cdatetime = date('Y-m-d H:i:s');
            // echo $date = \Carbon\Carbon::today()->subDays(5);

            // $users = User::where('created_at', '>=', $date)->get();

            // $recentlyadded = \DB::table('event')->whereBetween('AddedDate', [$formatted_date, $to])->get();

            if ($sortby == '') {
                $recentlyadded = Event::whereBetween('AddedDate', [
                    $formatted_date,
                    $to
                ])->get();
            } else {
                // $recentlyadded = \DB::table('event')->whereBetween('AddedDate', [$formatted_date, $to])->orderBy('Name',$sortby)->get();
                $recentlyadded = Event::whereBetween('AddedDate', [
                    $formatted_date,
                    $to
                ]); // ->get();
                if ($sortby == 'nameaz') {
                    $recentlyadded = $recentlyadded->orderBy('event.Name', 'asc');
                }
                if ($sortby == 'nameza') {
                    $recentlyadded = $recentlyadded->orderBy('event.Name', 'desc');
                }
                $recentlyadded = $recentlyadded->get();
            }

            $final = array();
            $subfinall = array();
            if (count($recentlyadded) > 0) {
                $j = 0;
                foreach ($recentlyadded as $recentlyaddeddata) {
                    $addedby = $recentlyaddeddata->AddedBy;
                    $venuedetail = DB::table('venue')->where('VenueId', '=', $addedby)->get();
                    $venuearr = array();
                    if (count($venuedetail) > 0) {
                        $j = 0;
                        foreach ($venuedetail as $venuedetailarray) {
                            $venuearr[$j]['Name'] = $venuedetailarray->Name;
                            $venuearr[$j]['Phone'] = $venuedetailarray->Phone;
                            $venuearr[$j]['VenueId'] = $venuedetailarray->VenueId;
                            $j ++;
                        }
                    }

                    $unfavourite = FavouriteEvent::where('EventId', $recentlyaddeddata->EventId)->where('UserId', '=', $userid)->first();
                    if ($unfavourite) {
                        $favorite = '1';
                    } else {
                        $favorite = '0';
                    }

                    $totalinterest = FavouriteEvent::where('EventId', $recentlyaddeddata->EventId)->get()->count();

                    $eventstartdate = $recentlyaddeddata->Startdate;
                    $eventenddate = $recentlyaddeddata->Enddate;
                    $neweventstartdate = date('M d, Y h:i A', strtotime($eventstartdate));
                    $neweventenddate = date('M d, Y h:i A', strtotime($eventenddate));

                    $eventlistarray = array();
                    $eventlistarray['EventId'] = $recentlyaddeddata->EventId;
                    $eventlistarray['Name'] = $recentlyaddeddata->Name;
                    $eventlistarray['Startdate'] = $neweventstartdate; // $recentlyaddeddata->Startdate;
                    $eventlistarray['Enddate'] = $neweventenddate; // $recentlyaddeddata->Enddate;
                    $eventlistarray['description'] = $recentlyaddeddata->Description;
                    $eventlistarray['AddedDate'] = $recentlyaddeddata->AddedDate;
                    $eventlistarray['EventLogo'] = $recentlyaddeddata->EventLogo;
                    $eventlistarray['fullEventLogo'] = null;//$recentlyaddeddata->getEventImageUrl(); // FileHelper::getEventFile("events/{$recentlyaddeddata->EventId}/{$recentlyaddeddata->EventLogo}");
                    $eventlistarray['Address1'] = $recentlyaddeddata->Address1;
                    $eventlistarray['Address2'] = $recentlyaddeddata->Address2;
                    $eventlistarray['City'] = $recentlyaddeddata->City;
                    $eventlistarray['State'] = $recentlyaddeddata->State;
                    $eventlistarray['ZipCde'] = $recentlyaddeddata->ZipCde;
                    $eventlistarray['Phone'] = $recentlyaddeddata->Phone;
                    $eventlistarray['isFavorite'] = $favorite;
                    $eventlistarray['totalinterest'] = $totalinterest;
                    $eventlistarray['hosteddetail'] = $venuearr;
                    array_push($final, $eventlistarray);
                }
                return json_encode(array(
                    'status' => 1,
                    'response' => $final
                ));
            } else {
                return json_encode(array(
                    'status' => 0,
                    'response' => 'No Event List here'
                ));
            }

            $upcoming = DB::table('event')->where('StartDate', '>', $cdatetime)->get();

            // $productlist = DB::table('product')->where('ProductId', '=', $ProductId)->get();

            return json_encode(array(
                'status' => 1,
                'response' => $recentlyadded,
                'upcoming' => $upcoming
            ));
        }
    }

    public function setfavoriteevent(Request $request)
    {
        $userid = getLoggedInUserId();
        $EventId = $request->EventId;
        $setfavourite = $request->setfavourite;
        $userlat = $request->userlat;
        $userlong = $request->userlong;

        $Favourite = new FavouriteEvent();
        $Favourite->EventId = $EventId;
        $Favourite->UserId = $userid;
        $Favourite->userlat = $userlat;
        $Favourite->userlong = $userlong;

        if ($unfavourite = FavouriteEvent::where('EventId', $EventId)->where('UserId', '=', $userid)->first()) {
            if ($setfavourite == '1') {
                return json_encode(array(
                    'status' => 0,
                    'response' => 'Already Favorite.'
                ));
            }
            if ($setfavourite == '0') {
                $affectedRows = FavouriteEvent::where('EventId', $EventId)->where('UserId', '=', $userid)->delete();
                return json_encode(array(
                    'status' => 1,
                    'response' => 'Set Unfavorite.'
                ));
                return $affectedRows;
            }
        } else {
            if ($setfavourite == '1') {
                if ($Favourite->save()) {
                    return json_encode(array(
                        'status' => 1,
                        'response' => 'Set favorite'
                    ));
                }
            }
        }

        return json_encode(array(
            'status' => 0,
            'response' => 'Failed to insert. Please try again.'
        ));
    }

    public function geteventdetail(Request $request)
    {
        $userid = getLoggedInUserId();
        $EventId = $request->EventId;

        $newfinal = array();

        $eventlist = DB::table('event')->where('EventId', '=', $EventId)->get();

        if (count($eventlist) > 0) {
            $final = array();
            $subfinall = array();
            $j = 0;
            foreach ($eventlist as $eventlistdata) {
                $addedby = $eventlistdata->AddedBy;
                $venuedetail = DB::table('venue')->where('VenueId', '=', $addedby)->get();
                $venuearr = array();
                if (count($venuedetail) > 0) {
                    $j = 0;
                    foreach ($venuedetail as $venuedetailarray) {
                        $venuearr[$j]['Name'] = $venuedetailarray->Name;
                        $venuearr[$j]['Phone'] = $venuedetailarray->Phone;
                        $venuearr[$j]['VenueId'] = $venuedetailarray->VenueId;
                        $venuearr[$j]['Venuelat'] = $venuedetailarray->latitude;
                        $venuearr[$j]['Venuelong'] = $venuedetailarray->longitude;
                        $venuearr[$j]['VenueLogo'] = $venuedetailarray->VenueLogo;

                        $currentday = date('l');
                        $venuehours = DB::table('venuehours')->where('venueid', '=', $addedby)
                            ->where('dayname', '=', $currentday)
                            ->first();
                        $todayvenuehour = '';
                        if ($venuehours) {
                            $venueclosed = $venuehours->isclosed;
                            if ($venueclosed) {
                                $todayvenuehour = 'Closed';
                            } else {
                                $todayvenuehour = 'Open Today ' . $venuehours->opentime . '-' . $venuehours->closedtime;
                            }
                        }
                        $venuearr[$j]['todayvenuehour'] = $todayvenuehour;

                        $j ++;
                    }
                }

                $unfavourite = FavouriteEvent::where('EventId', $eventlistdata->EventId)->where('UserId', '=', $userid)->first();
                if ($unfavourite) {
                    $favorite = '1';
                } else {
                    $favorite = '0';
                }

                $totalinterest = FavouriteEvent::where('EventId', $eventlistdata->EventId)->get()->count();

                $eventstartdate = $eventlistdata->Startdate;
                $eventenddate = $eventlistdata->Enddate;
                $neweventstartdate = date('M d, Y h:i A', strtotime($eventstartdate));
                $neweventenddate = date('M d, Y h:i A', strtotime($eventenddate));

                $eventlistarray = array();
                $eventlistarray['EventId'] = $eventlistdata->EventId;
                $eventlistarray['Name'] = $eventlistdata->Name;
                $eventlistarray['Startdate'] = $neweventstartdate;
                $eventlistarray['Enddate'] = $neweventenddate;
                $eventlistarray['description'] = $eventlistdata->Description;
                $eventlistarray['AddedDate'] = $eventlistdata->AddedDate;
                $eventlistarray['EventLogo'] = $eventlistdata->EventLogo;
                $eventlistarray['Address1'] = $eventlistdata->Address1;
                $eventlistarray['Address2'] = $eventlistdata->Address2;
                $eventlistarray['City'] = $eventlistdata->City;
                $eventlistarray['State'] = $eventlistdata->State;
                $eventlistarray['ZipCde'] = $eventlistdata->ZipCde;
                $eventlistarray['Phone'] = $eventlistdata->Phone;
                $eventlistarray['isFavorite'] = $favorite;
                $eventlistarray['totalinterest'] = $totalinterest;
                $eventlistarray['hosteddetail'] = $venuearr;
                array_push($final, $eventlistarray);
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

    public function trendingeventlist(Request $request)
    {
        $userid = getLoggedInUserId();
        $sortby = $request->sortby;
        $getdata = $request->getdata;

        $date = new \DateTime();
        $date->modify('+30 days');
        $formatted_datetime = $date->format('Y-m-d H:i:s');
        $formatted_date = $date->format('Y-m-d');

        $to = date('Y-m-d');
        $cdatetime = date('Y-m-d H:i:s');
        // echo $cdatetime;die();
        DB::enableQueryLog();

        $trendingeventlist = Event::select('event.*', DB::raw("COUNT(favoriteevent.EventId) as count_row"))->Join('favoriteevent', 'favoriteevent.EventId', '=', 'event.EventId')
            ->
        // ->leftJoin('favoriteevent', 'favoriteevent.EventId', '=', 'event.EventId')
        whereBetween('event.Startdate', [
            $cdatetime,
            $formatted_datetime
        ])
            ->groupBy('favoriteevent.EventId');

        if ($sortby == '') {
            $trendingeventlist = $trendingeventlist->orderBy('count_row', 'desc');
            // $trendingeventlist = $trendingeventlist->orderBy('event.Startdate', 'asc');//->get();
        }

        if ($getdata == 'web') {
            if ($sortby == 'nameaz') {
                $trendingeventlist = $trendingeventlist->orderBy('event.Name', 'asc'); // usort($newfinal, array($this, "trendingaz") );
            }
            if ($sortby == 'nameza') {
                $trendingeventlist = $trendingeventlist->orderBy('event.Name', 'desc'); // usort($newfinal, array($this, "trendingza") );
            }
        }
        $trendingeventlist = $trendingeventlist->get();
        // dd(DB::getQueryLog());
        /*
         * dd(DB::getQueryLog());
         * DB::enableQueryLog();
         * $trendingeventlist = FavouriteEvent::groupBy('EventId')->get();
         * dd(DB::getQueryLog());
         */
        $newfinal = array();
        if (count($trendingeventlist) > 0) {
            // foreach($trendingeventlist as $trendingeventlistdata)
            // {
            // $eventlist = DB::table('event')->where('EventId', '=', $trendingeventlistdata->EventId)->get();

            $final = array();
            $subfinall = array();
            $j = 0;
            foreach ($trendingeventlist as $eventlistdata) // eventlist as
            {
                $addedby = $eventlistdata->AddedBy;
                $venuedetail = DB::table('venue')->where('VenueId', '=', $addedby)->get();
                $venuearr = array();
                if (count($venuedetail) > 0) {
                    $j = 0;
                    foreach ($venuedetail as $venuedetailarray) {
                        $venuearr[$j]['Name'] = $venuedetailarray->Name;
                        $venuearr[$j]['Phone'] = $venuedetailarray->Phone;
                        $venuearr[$j]['VenueId'] = $venuedetailarray->VenueId;
                        $j ++;
                    }
                }

                $unfavourite = FavouriteEvent::where('EventId', $eventlistdata->EventId)->where('UserId', '=', $userid)->first();
                if ($unfavourite) {
                    $favorite = '1';
                } else {
                    $favorite = '0';
                }

                $totalinterest = FavouriteEvent::where('EventId', $eventlistdata->EventId)->get()->count();

                $eventstartdate = $eventlistdata->Startdate;
                $eventenddate = $eventlistdata->Enddate;
                $neweventstartdate = date('M d, Y h:i A', strtotime($eventstartdate));
                $neweventenddate = date('M d, Y h:i A', strtotime($eventenddate));

                $eventlistarray = array();
                $eventlistarray['EventId'] = $eventlistdata->EventId;
                $eventlistarray['Name'] = $eventlistdata->Name;
                $eventlistarray['Startdate'] = $neweventstartdate; // $eventlistdata->Startdate;
                $eventlistarray['Enddate'] = $neweventenddate; // $eventlistdata->Enddate;
                $eventlistarray['description'] = $eventlistdata->Description;
                $eventlistarray['AddedDate'] = $eventlistdata->AddedDate;
                $eventlistarray['EventLogo'] = $eventlistdata->EventLogo;
                $eventlistarray['fullEventLogo'] = null;//$eventlistdata->getEventImageUrl(); // FileHelper::getEventFile("events/{$eventlistdata->EventId}/{$eventlistdata->EventLogo}");
                $eventlistarray['Address1'] = $eventlistdata->Address1;
                $eventlistarray['Address2'] = $eventlistdata->Address2;
                $eventlistarray['City'] = $eventlistdata->City;
                $eventlistarray['State'] = $eventlistdata->State;
                $eventlistarray['ZipCde'] = $eventlistdata->ZipCde;
                $eventlistarray['Phone'] = $eventlistdata->Phone;
                $eventlistarray['isFavorite'] = $favorite;
                $eventlistarray['totalinterest'] = $totalinterest;
                $eventlistarray['hosteddetail'] = $venuearr;
                array_push($final, $eventlistarray);
            }

            return json_encode(array(
                'status' => 1,
                'response' => $final
            ));
        }
        return json_encode(array(
            'status' => 0,
            'response' => 'No Product List here'
        ));
    }

    public function getupcomingevents(Request $request)
    {
        $userid = getLoggedInUserId();
        $type = $request->type;
        
        $sortby = $request->sortby;
        
        $getdata = $request->getdata;
        
        $date = new \DateTime();
        $date->modify('+30 days');
        $formatted_datetime = $date->format('Y-m-d H:i:s');
        $formatted_date = $date->format('Y-m-d');
        
        $to = date('Y-m-d');
        $cdatetime = date('Y-m-d H:i:s');
        // echo $cdatetime;die();
        DB::enableQueryLog();
        if ($sortby == '') {
            $upcoming = Event::whereBetween('Startdate', [
                $cdatetime,
                $formatted_datetime
            ])
            ->orderBy('event.Startdate', 'asc')
            ->get();
        } else {
            $upcoming = Event::whereBetween('Startdate', [
                $cdatetime,
                $formatted_datetime
            ]); // ->orderBy('Name',$sortby)->get();
            
            if ($sortby == 'nameaz') {
                $upcoming = $upcoming->orderBy('event.Name', 'asc');
            }
            if ($sortby == 'nameza') {
                $upcoming = $upcoming->orderBy('event.Name', 'desc');
            }
            $upcoming = $upcoming->get();
            // $upcoming = \DB::table('event')->where('StartDate', '>',$cdatetime)->orderBy('Name',$sortby)->get();
        }
        // dd(DB::getQueryLog());
        // dd($upcoming->toArray());
        $final = array();
        $subfinall = array();
        if (count($upcoming) > 0) {
            $j = 0;
            foreach ($upcoming as $upcomingdata) {
                $addedby = $upcomingdata->AddedBy;
                $venuedetail = DB::table('venue')->where('VenueId', '=', $addedby)->get();
                $venuearr = array();
                if (count($venuedetail) > 0) {
                    $j = 0;
                    foreach ($venuedetail as $venuedetailarray) {
                        $venuearr[$j]['Name'] = $venuedetailarray->Name;
                        $venuearr[$j]['Phone'] = $venuedetailarray->Phone;
                        $venuearr[$j]['VenueId'] = $venuedetailarray->VenueId;
                        $j ++;
                    }
                }
                
                $unfavourite = FavouriteEvent::where('EventId', $upcomingdata->EventId)->where('UserId', '=', $userid)->first();
                if ($unfavourite) {
                    $favorite = '1';
                } else {
                    $favorite = '0';
                }
                
                $totalinterest = FavouriteEvent::where('EventId', $upcomingdata->EventId)->get()->count();
                
                $eventstartdate = $upcomingdata->Startdate;
                $eventenddate = $upcomingdata->Enddate;
                $neweventstartdate = date('M d, Y h:i A', strtotime($eventstartdate));
                $neweventenddate = date('M d, Y h:i A', strtotime($eventenddate));
                
                $eventlistarray = array();
                $eventlistarray['EventId'] = $upcomingdata->EventId;
                $eventlistarray['Name'] = $upcomingdata->Name;
                $eventlistarray['Startdate'] = $neweventstartdate; // $upcomingdata->Startdate;
                $eventlistarray['Enddate'] = $neweventenddate; // $upcomingdata->Enddate;
                $eventlistarray['description'] = $upcomingdata->Description;
                $eventlistarray['AddedDate'] = $upcomingdata->AddedDate;
                $eventlistarray['EventLogo'] = $upcomingdata->EventLogo;
                $eventlistarray['fullEventLogo'] = null;//$upcomingdata->getEventImageUrl();//FileHelper::getEventFile("events/{$upcomingdata->EventId}/{$upcomingdata->EventLogo}");
                $eventlistarray['Address1'] = $upcomingdata->Address1;
                $eventlistarray['Address2'] = $upcomingdata->Address2;
                $eventlistarray['City'] = $upcomingdata->City;
                $eventlistarray['State'] = $upcomingdata->State;
                $eventlistarray['ZipCde'] = $upcomingdata->ZipCde;
                $eventlistarray['Phone'] = $upcomingdata->Phone;
                $eventlistarray['isFavorite'] = $favorite;
                $eventlistarray['totalinterest'] = $totalinterest;
                $eventlistarray['hosteddetail'] = $venuearr;
                array_push($final, $eventlistarray);
            }
            
            /*
             * if($getdata == 'web')
             * {
             * if($sortby == 'nameaz')
             * {
             * usort($final, array($this, "upcomingnameaz") );
             * }
             * if($sortby == 'nameza')
             * {
             * usort($final, array($this, "upcomingnameza") );
             * }
             * }
             */
             
             return json_encode(array(
                 'status' => 1,
                 'response' => $final
             ));
        } else {
            return json_encode(array(
                'status' => 0,
                'response' => 'No Event List here'
            ));
        }
    }
    
    public function getupcomingeventsVenue(Request $request)
    {
        $venueid = $request->venueid;
        $userid = getLoggedInUserId();
        $page = $request->page;
        $num_rec_per_page = 25;

        $date = new \DateTime();
        // $date->modify('+30 days');
        $date->modify('-5 days');
        $formatted_datetime = $date->format('Y-m-d H:i:s');
        $formatted_date = $date->format('Y-m-d');

        $to = date('Y-m-d');
        $cdatetime = date('Y-m-d H:i:s');

        $getnewlyaddedevents = Event::getNewlyAddedEvents($venueid, $formatted_datetime, $cdatetime);
        $events = $getnewlyaddedevents->paginate($num_rec_per_page);

        $final = array();
        $subfinall = array();
        if (count($events) > 0) {
            $j = 0;
            foreach ($events as $upcomingdata) {
                $addedby = $upcomingdata->AddedBy;

                $unfavourite = FavouriteEvent::where('EventId', $upcomingdata->EventId)->where('UserId', '=', $userid)->first();
                if ($unfavourite) {
                    $favorite = '1';
                } else {
                    $favorite = '0';
                }

                $totalinterest = FavouriteEvent::where('EventId', $upcomingdata->EventId)->get()->count();

                $eventstartdate = $upcomingdata->Startdate;
                $eventenddate = $upcomingdata->Enddate;
                $neweventstartdate = date('M d, Y h:i A', strtotime($eventstartdate));
                $neweventenddate = date('M d, Y h:i A', strtotime($eventenddate));

                $eventlistarray = array();
                $eventlistarray['EventId'] = $upcomingdata->EventId;
                $eventlistarray['Name'] = $upcomingdata->Name;
                $eventlistarray['Startdate'] = $neweventstartdate; // $upcomingdata->Startdate;
                $eventlistarray['Enddate'] = $neweventenddate; // $upcomingdata->Enddate;
                $eventlistarray['description'] = $upcomingdata->Description;
                $eventlistarray['AddedDate'] = $upcomingdata->AddedDate;
                $eventlistarray['EventLogo'] = $upcomingdata->EventLogo;

                $eventlistarray['fullEventLogo'] = null;//$upcomingdata->getEventImageUrl();

                $eventlistarray['Address1'] = $upcomingdata->Address1;
                $eventlistarray['Address2'] = $upcomingdata->Address2;
                $eventlistarray['City'] = $upcomingdata->City;
                $eventlistarray['State'] = $upcomingdata->State;
                $eventlistarray['ZipCde'] = $upcomingdata->ZipCde;
                $eventlistarray['Phone'] = $upcomingdata->Phone;
                $eventlistarray['isFavorite'] = $favorite;
                $eventlistarray['totalinterest'] = $totalinterest;
                $eventlistarray['venuename'] = $upcomingdata->vname;
                $eventlistarray['venueid'] = $upcomingdata->VenueId;
                $eventlistarray['venuephone'] = $upcomingdata->vphone;
                array_push($final, $eventlistarray);
            }

            return json_encode(array(
                'status' => 1,
                'response' => $final,
                "total" => $events->total(),
                "per_page" => $events->perPage(),
                "current_page" => $events->currentPage(),
                "last_page" => $events->lastPage()
            ));
        } else {
            return json_encode(array(
                'status' => 0,
                'response' => 'No Event List here'
            ));
        }
    }

    public function getupcominglocalevents(Request $request)
    {
        $userid = getLoggedInUserId();
        $type = $request->type;
        $page = $request->page;
        $paginate = 1;
        $userlat = $request->userlat;
        $userlong = $request->userlong;
        $radius = $request->radius;
        if ($radius == '')
            $radius = '500';

        $sortby = $request->sortby;

        $date = new \DateTime();
        $date->modify('+30 days');
        $formatted_datetime = $date->format('Y-m-d H:i:s');
        $formatted_date = $date->format('Y-m-d');

        $to = date('Y-m-d');
        $cdatetime = date('Y-m-d H:i:s');
        // echo $cdatetime;die();
        DB::enableQueryLog();
        if ($sortby == '') {
            // $upcoming = \DB::table('event')->whereBetween('Startdate', [$cdatetime, $formatted_datetime])->get();
            // $upcoming = \DB::table('event')->where('StartDate', '>',$cdatetime)->get();
        } else {
            // $upcoming = \DB::table('event')->whereBetween('Startdate', [$cdatetime, $formatted_datetime])->orderBy('Name',$sortby)->get();
            // $upcoming = \DB::table('event')->where('StartDate', '>',$cdatetime)->orderBy('Name',$sortby)->get();
        }

        $raw = DB::raw("  (((acos(sin((" . $userlat . "*pi()/180)) * sin((`userlat`*pi()/180))+cos((" . $userlat . "*pi()/180)) * cos((`userlat`*pi()/180)) * cos(((" . $userlong . " - `userlong`)*pi()/180))))*180/pi())*60*1.1515)  as distance");

        $upcoming = Event::select('*', $raw)->addSelect($raw)
            ->whereBetween('Startdate', [
            $cdatetime,
            $formatted_datetime
        ])
            ->orderBy('distance', 'ASC')
            ->having('distance', '<=', $radius)
            ->get();

        // dd(DB::getQueryLog());
        // dd($upcoming->toArray());
        $final = array();
        $subfinall = array();
        if (count($upcoming) > 0) {
            $j = 0;
            foreach ($upcoming as $upcomingdata) {
                $addedby = $upcomingdata->AddedBy;
                $venuedetail = DB::table('venue')->where('VenueId', '=', $addedby)->get();
                $venuearr = array();
                if (count($venuedetail) > 0) {
                    $j = 0;
                    foreach ($venuedetail as $venuedetailarray) {
                        $venuearr[$j]['Name'] = $venuedetailarray->Name;
                        $venuearr[$j]['Phone'] = $venuedetailarray->Phone;
                        $venuearr[$j]['VenueId'] = $venuedetailarray->VenueId;
                        $j ++;
                    }
                }

                $unfavourite = FavouriteEvent::where('EventId', $upcomingdata->EventId)->where('UserId', '=', $userid)->first();
                if ($unfavourite) {
                    $favorite = '1';
                } else {
                    $favorite = '0';
                }

                $totalinterest = FavouriteEvent::where('EventId', $upcomingdata->EventId)->get()->count();

                $eventstartdate = $upcomingdata->Startdate;
                $eventenddate = $upcomingdata->Enddate;
                $neweventstartdate = date('M d, Y h:i A', strtotime($eventstartdate));
                $neweventenddate = date('M d, Y h:i A', strtotime($eventenddate));

                $eventlistarray = array();
                $eventlistarray['EventId'] = $upcomingdata->EventId;
                $eventlistarray['Name'] = $upcomingdata->Name;
                $eventlistarray['Startdate'] = $neweventstartdate; // $upcomingdata->Startdate;
                $eventlistarray['Enddate'] = $neweventenddate; // $upcomingdata->Enddate;
                $eventlistarray['description'] = $upcomingdata->Description;
                $eventlistarray['AddedDate'] = $upcomingdata->AddedDate;
                $eventlistarray['EventLogo'] = $upcomingdata->EventLogo;
                $eventlistarray['fullEventLogo'] = null;//$upcomingdata->getEventImageUrl();
                ; // FileHelper::getEventFile("events/{$upcomingdata->EventId}/{$upcomingdata->EventLogo}");
                $eventlistarray['Address1'] = $upcomingdata->Address1;
                $eventlistarray['Address2'] = $upcomingdata->Address2;
                $eventlistarray['City'] = $upcomingdata->City;
                $eventlistarray['State'] = $upcomingdata->State;
                $eventlistarray['ZipCde'] = $upcomingdata->ZipCde;
                $eventlistarray['Phone'] = $upcomingdata->Phone;
                $eventlistarray['isFavorite'] = $favorite;
                $eventlistarray['totalinterest'] = $totalinterest;
                $eventlistarray['hosteddetail'] = $venuearr;
                $eventlistarray['distance'] = $upcomingdata->distance;
                array_push($final, $eventlistarray);
            }
            return json_encode(array(
                'status' => 1,
                'response' => $final
            ));
        } else {
            return json_encode(array(
                'status' => 0,
                'response' => 'No Event List here'
            ));
        }
    }

    public function getlocalevents(Request $request)
    {
        $userid = getLoggedInUserId();
        $type = $request->type;
        $sortby = $request->sortby;
        $userlat = $request->userlat;
        $userlong = $request->userlong;
        $radius = $request->radius;
        $date = new \DateTime();
        $date->modify('-5 days');
        $formatted_datetime = $date->format('Y-m-d H:i:s');
        $formatted_date = $date->format('Y-m-d');
        $to = date('Y-m-d');
        $cdatetime = date('Y-m-d H:i:s');

        $raw = DB::raw("  (((acos(sin((" . $userlat . "*pi()/180)) * sin((`userlat`*pi()/180))+cos((" . $userlat . "*pi()/180)) * cos((`userlat`*pi()/180)) * cos(((" . $userlong . " - `userlong`)*pi()/180))))*180/pi())*60*1.1515)  as distance");

        $recentlyadded = Event::select('*', $raw)->addSelect($raw)
            ->whereBetween('AddedDate', [
            $formatted_date,
            $to
        ])
            ->orderBy('distance', 'ASC')
            ->having('distance', '<=', $radius)
            ->get();

        $final = array();
        $subfinall = array();
        if (count($recentlyadded) > 0) {
            $j = 0;
            foreach ($recentlyadded as $recentlyaddeddata) {
                $addedby = $recentlyaddeddata->AddedBy;
                $venuedetail = DB::table('venue')->where('VenueId', '=', $addedby)->get();
                $venuearr = array();
                if (count($venuedetail) > 0) {
                    $j = 0;
                    foreach ($venuedetail as $venuedetailarray) {
                        $venuearr[$j]['Name'] = $venuedetailarray->Name;
                        $venuearr[$j]['Phone'] = $venuedetailarray->Phone;
                        $venuearr[$j]['VenueId'] = $venuedetailarray->VenueId;
                        $j ++;
                    }
                }

                $unfavourite = FavouriteEvent::where('EventId', $recentlyaddeddata->EventId)->where('UserId', '=', $userid)->first();
                if ($unfavourite) {
                    $favorite = '1';
                } else {
                    $favorite = '0';
                }

                $totalinterest = FavouriteEvent::where('EventId', $recentlyaddeddata->EventId)->get()->count();

                $eventstartdate = $recentlyaddeddata->Startdate;
                $eventenddate = $recentlyaddeddata->Enddate;
                $neweventstartdate = date('M d, Y h:i A', strtotime($eventstartdate));
                $neweventenddate = date('M d, Y h:i A', strtotime($eventenddate));

                $eventlistarray = array();
                $eventlistarray['EventId'] = $recentlyaddeddata->EventId;
                $eventlistarray['Name'] = $recentlyaddeddata->Name;
                $eventlistarray['Startdate'] = $neweventstartdate; // $recentlyaddeddata->Startdate;
                $eventlistarray['Enddate'] = $neweventenddate; // $recentlyaddeddata->Enddate;
                $eventlistarray['description'] = $recentlyaddeddata->Description;
                $eventlistarray['AddedDate'] = $recentlyaddeddata->AddedDate;
                $eventlistarray['EventLogo'] = $recentlyaddeddata->EventLogo;
                $eventlistarray['fullEventLogo'] = null;//$recentlyaddeddata->getEventImageUrl();
                $eventlistarray['Address1'] = $recentlyaddeddata->Address1;
                $eventlistarray['Address2'] = $recentlyaddeddata->Address2;
                $eventlistarray['City'] = $recentlyaddeddata->City;
                $eventlistarray['State'] = $recentlyaddeddata->State;
                $eventlistarray['ZipCde'] = $recentlyaddeddata->ZipCde;
                $eventlistarray['Phone'] = $recentlyaddeddata->Phone;
                $eventlistarray['isFavorite'] = $favorite;
                $eventlistarray['totalinterest'] = $totalinterest;
                $eventlistarray['hosteddetail'] = $venuearr;
                array_push($final, $eventlistarray);
            }
            return json_encode(array(
                'status' => 1,
                'response' => $final
            ));
        } else {
            return json_encode(array(
                'status' => 0,
                'response' => 'No Event List here'
            ));
        }

        $upcoming = DB::table('event')->where('StartDate', '>', $cdatetime)->get();

        // $productlist = DB::table('product')->where('ProductId', '=', $ProductId)->get();

        return json_encode(array(
            'status' => 1,
            'response' => $recentlyadded,
            'upcoming' => $upcoming
        ));
        // }
    }

    public function trendinglocaleventlist(Request $request)
    {
        $userid = getLoggedInUserId();
        $sortby = $request->sortby;

        $userlat = $request->userlat;
        $userlong = $request->userlong;
        $radius = $request->radius;

        $getdata = 'web';
        // $trendingeventlist = FavouriteEvent::groupBy('EventId')->get();

        /*
         * $raw = DB::raw(' ( 6371 * acos( cos( radians(' . $userlat . ') ) *
         * cos( radians( userlat ) ) * cos( radians( userlong ) - radians(' . $userlong . ') ) +
         * sin( radians(' . $userlat . ') ) *
         * sin( radians( userlat ) ) ) ) AS distance');
         */
        $date = new \DateTime();
        $date->modify('+30 days');
        $formatted_datetime = $date->format('Y-m-d H:i:s');
        $formatted_date = $date->format('Y-m-d');

        $to = date('Y-m-d');
        $cdatetime = date('Y-m-d H:i:s');
        DB::enableQueryLog();
        $raw = DB::raw("  (((acos(sin((" . $userlat . "*pi()/180)) * sin((favoriteevent.userlat*pi()/180))+cos((" . $userlat . "*pi()/180)) * cos((favoriteevent.userlat*pi()/180)) * cos(((" . $userlong . " - favoriteevent.userlong)*pi()/180))))*180/pi())*60*1.1515)  as distance");

        $trendingeventlist = Event::select('event.*', DB::raw("COUNT(favoriteevent.EventId) as count_row"), $raw)->addSelect($raw)
            ->Join('favoriteevent', 'favoriteevent.EventId', '=', 'event.EventId')
            ->whereBetween('Startdate', [
            $cdatetime,
            $formatted_datetime
        ])
            ->groupBy('favoriteevent.EventId')
            ->having('distance', '<=', $radius);

        if ($sortby == '') {
            $trendingeventlist = $trendingeventlist->orderBy('count_row', 'desc');
            // $trendingeventlist = $trendingeventlist->orderBy('event.Startdate', 'asc');//->get();
        }

        if ($getdata == 'web') {
            if ($sortby == 'nameaz') {
                $trendingeventlist = $trendingeventlist->orderBy('event.Name', 'asc'); // usort($newfinal, array($this, "trendingaz") );
            }
            if ($sortby == 'nameza') {
                $trendingeventlist = $trendingeventlist->orderBy('event.Name', 'desc'); // usort($newfinal, array($this, "trendingza") );
            }
        }
        $trendingeventlist = $trendingeventlist->get();

        // dd(DB::getQueryLog());

        /*
         * $trendingeventlist = DB::table('favoriteevent')->select('*', $raw)
         * ->addSelect($raw)
         * ->orderBy('distance', 'ASC')
         * ->having('distance', '<=', $radius)->get();
         */

        $newfinal = array();
        if (count($trendingeventlist) > 0) {
            /*
             * foreach($trendingeventlist as $trendingeventlistdata)
             * {
             * $eventlist = DB::table('event')->where('EventId', '=', $trendingeventlistdata->EventId)->get();
             */
            $final = array();
            $subfinall = array();
            $j = 0;
            foreach ($trendingeventlist as $eventlistdata) // $eventlist AS
            {
                $addedby = $eventlistdata->AddedBy;
                $venuedetail = DB::table('venue')->where('VenueId', '=', $addedby)->get();
                $venuearr = array();
                if (count($venuedetail) > 0) {
                    $j = 0;
                    foreach ($venuedetail as $venuedetailarray) {
                        $venuearr[$j]['Name'] = $venuedetailarray->Name;
                        $venuearr[$j]['Phone'] = $venuedetailarray->Phone;
                        $venuearr[$j]['VenueId'] = $venuedetailarray->VenueId;
                        $j ++;
                    }
                }

                $unfavourite = FavouriteEvent::where('EventId', $eventlistdata->EventId)->where('UserId', '=', $userid)->first();
                if ($unfavourite) {
                    $favorite = '1';
                } else {
                    $favorite = '0';
                }

                $totalinterest = FavouriteEvent::where('EventId', $eventlistdata->EventId)->get()->count();

                $eventstartdate = $eventlistdata->Startdate;
                $eventenddate = $eventlistdata->Enddate;
                $neweventstartdate = date('M d, Y h:i A', strtotime($eventstartdate));
                $neweventenddate = date('M d, Y h:i A', strtotime($eventenddate));

                $eventlistarray = array();
                $eventlistarray['EventId'] = $eventlistdata->EventId;
                $eventlistarray['Name'] = $eventlistdata->Name;
                $eventlistarray['Startdate'] = $neweventstartdate; // $eventlistdata->Startdate;
                $eventlistarray['Enddate'] = $neweventenddate; // $eventlistdata->Enddate;
                $eventlistarray['description'] = $eventlistdata->Description;
                $eventlistarray['AddedDate'] = $eventlistdata->AddedDate;
                $eventlistarray['EventLogo'] = $eventlistdata->EventLogo;
                $eventlistarray['fullEventLogo'] = null;//$eventlistdata->getEventImageUrl(); // FileHelper::getEventFile("events/{$eventlistdata->EventId}/{$eventlistdata->EventLogo}");
                $eventlistarray['Address1'] = $eventlistdata->Address1;
                $eventlistarray['Address2'] = $eventlistdata->Address2;
                $eventlistarray['City'] = $eventlistdata->City;
                $eventlistarray['State'] = $eventlistdata->State;
                $eventlistarray['ZipCde'] = $eventlistdata->ZipCde;
                $eventlistarray['Phone'] = $eventlistdata->Phone;
                $eventlistarray['isFavorite'] = $favorite;
                $eventlistarray['totalinterest'] = $totalinterest;
                $eventlistarray['hosteddetail'] = $venuearr;
                array_push($final, $eventlistarray);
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
}
