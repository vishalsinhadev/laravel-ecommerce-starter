<?php
/**
 * @author Sinha
 */
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NotificationQueue;
use App\Models\Venue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{

    public function getusernotification(Request $request)
    {
        $userid = getLoggedInUserId();
        $page = $request->page;
        $num_rec_per_page = 25;

        $getnotifications = NotificationQueue::getUserNotificationList($userid, NotificationQueue::STATUS_SENT);
        $getnotifications = $getnotifications->paginate($num_rec_per_page);
        $final = array();

        $unreadnotifications = NotificationQueue::where('userid', '=', $userid)->where('readnotification', '=', '0')
            ->where('status', '=', NotificationQueue::STATUS_SENT)
            ->count();

        $newfinal = array();
        if ($getnotifications->total() > 0) {
            foreach ($getnotifications as $getnotification) {
                $rec = array();
                $rec['Name'] = $getnotification->Name;
                $rec['VenueLogo'] = $getnotification->VenueLogo;
                $rec['created_at'] = $getnotification->created_at;
                $rec['id'] = $getnotification->id;
                $rec['message'] = $getnotification->message;
                $rec['modulename'] = $getnotification->modulename;
                $rec['notificationdate'] = $getnotification->notificationdate;
                $rec['readnotification'] = $getnotification->readnotification;
                $rec['status'] = $getnotification->status;
                $rec['title'] = $getnotification->title;
                $rec['venueid'] = $getnotification->venueid;
                $venuedata = Venue::where('VenueId', '=', $getnotification->venueid)->first();
                $rec['fullVenueLogo'] = ($venuedata != null) ? $venuedata->getFileFromS3() : '';
                array_push($newfinal, $rec);
            }

            return json_encode(array(
                'status' => 1,
                // 'newresponse' => $newfinal,
                'response' => $newfinal, // $getnotifications->items(),
                "total" => $getnotifications->total(),
                "per_page" => $getnotifications->perPage(),
                "current_page" => $getnotifications->currentPage(),
                "last_page" => $getnotifications->lastPage(),
                "countunread" => $unreadnotifications
            ));
        } else {
            return json_encode(array(
                'status' => 0,
                'response' => 'No Notification List here'
            ));
        }
    }

    public function setNotificationRead(Request $request)
    {
        $userid = getLoggedInUserId();
        $notificationid = $request->notificationid;

        if ($userid == null) {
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

        $notificaionexist = NotificationQueue::where('id', '=', $notificationid)->first();

        if ($notificaionexist == null) {
            return json_encode(array(
                'status' => 0,
                'response' => 'Notification not exist.'
            ));
        }

        try {
            $read = '1';
            $notificaionexist->update([
                'readnotification' => $read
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
}