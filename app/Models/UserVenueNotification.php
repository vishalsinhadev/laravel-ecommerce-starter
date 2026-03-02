<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class UserVenueNotification extends Model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'user_notification';

    protected $primaryKey = 'id';

    protected $fillable = [
        'userid',
        'venueid',
        'notification_type'
    ];

    static public function createNotification()
    {
        $date = new \DateTime();
        $date->modify('-24 hours');
        $formatteddate = $date->format('Y-m-d H:i:s');

        // DB::enableQueryLog(); //dd(DB::getQueryLog());
        $userVenueNotifications = self::select(DB::raw('DISTINCT(userid)'), 'venueid')->whereIn('notification_type', [
            'all',
            'product'
        ])->get();

        if (null !== $userVenueNotifications) {
            foreach ($userVenueNotifications as $key => $userVenueNotification) {

                $notificationqueue = NotificationQueue::getLastSentTimeUserVenue(NotificationQueue::STATUS_SENT, $userVenueNotification->userid, $userVenueNotification->venueid);

                if ($notificationqueue != null && $notificationqueue->lastsentime != null) {
                    $formatteddate = $notificationqueue->lastsentime;
                }

                $picks = VenueProduct::getVenueDataWithProducts($formatteddate, $userVenueNotification->venueid);

//                 echo "<pre>";
//                 print_r($picks);
//                 die();
                
                if (null !== $picks) {
                    foreach ($picks as $key => $venuesdata) {
                        $venuename = $venuesdata->Name;
                        $cp = $venuesdata->cp;
                        $message = $venuename . ' has added ' . $cp . ' new products.';
                        if ($cp > 0) {
                            NotificationQueue::add([
                                'message' => $message,
                                'title' => getAppConfig('name') . ' New Product update!!',
                                'type' => 'Products',
                                'modulename' => 'Products',
                                'userid' => $userVenueNotification->userid,
                                'venueid' => $userVenueNotification->venueid
                            ]);
                        }
                    }
                }
            }
        }

        $date = new \DateTime();
        $date->modify('-5 days');
        $formatted_datetime = $date->format('Y-m-d H:i:s');
        $formatted_date = $date->format('Y-m-d H:i:s');

        $to = date('Y-m-d H:i:s');
        $cdatetime = date('Y-m-d H:i:s');

        $userVenueEventNotifications = self::select(DB::raw('DISTINCT(userid)'), 'venueid')->whereIn('notification_type', [
            'all',
            'event'
        ])->get();
        if (null !== $userVenueEventNotifications) {
            foreach ($userVenueEventNotifications as $key => $userVenueEventNotification) {
                $notificationqueue = NotificationQueue::getLastSentTimeUserVenue(NotificationQueue::STATUS_SENT, $userVenueEventNotification->userid, $userVenueEventNotification->venueid);

                if ($notificationqueue != null && $notificationqueue->lastsentime != '') {
                    $formatteddate = $notificationqueue->lastsentime;
                } else {
                    $formatteddate = $formatted_date;
                }
                // echo $formatteddate .'--------';echo $to.'-------';echo $userVenueEventNotification->userid;echo '<br>';
                $picksevents = VenueProduct::getVenueDataWithEvents($formatteddate, $to, $userVenueEventNotification->venueid);

                if (null !== $picksevents) {
                    foreach ($picksevents as $key => $venuesdata) {
                        $venuename = $venuesdata->Name;
                        $cp = $venuesdata->cp;
                        $message = $venuename . ' has added ' . $cp . ' new events.';

                        if ($cp > 0) {
                            NotificationQueue::add([
                                'message' => $message,
                                'title' => getAppConfig('name') . ' New Event update!!',
                                'type' => 'Events',
                                'modulename' => 'Events',
                                'userid' => $userVenueEventNotification->userid,
                                'venueid' => $userVenueEventNotification->venueid // $venuenotifydata->userid
                            ]);
                        }
                    }
                }
            }
            // dd(DB::getQueryLog());
        }
    }

    static public function getSubscibeVenues($userid, $page, $num_rec_per_page)
    {
        $subscribevenues = UserVenueNotification::Join('venue', 'venue.VenueId', '=', 'user_notification.venueid')->where('userid', $userid)
            ->where('notification_type', '!=', 'none')
            ->paginate($num_rec_per_page);
        if (null != $subscribevenues)
            return $subscribevenues;
    }
}