<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Helper\FileHelper;

class Event extends Model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'event';

    protected $primaryKey = 'EventId';

    static public function getNewlyAddedEvents($venueid, $cdatetime, $formatted_datetime)
    {
        $events = Event::select('event.Name', 'event.EventId', 'Startdate', 'Enddate', 'event.Description', 'AddedDate', 'EventLogo', 'event.Address1', 'event.Address2', 'event.City', 'event.State', 'event.ZipCde', 'event.Phone','event.Phone','event.Phone','event.Phone', 'AddedBy', 'venue.Name as vname', 'VenueId', 'venue.Phone as vphone' )
        ->Join('venue', 'venue.VenueId', '=', 'event.AddedBy', 'left outer')
        ->whereBetween('event.AddedDate', [
            $cdatetime,
            $formatted_datetime
        ])
        ->where('event.AddedBy', '=', $venueid)
        ->orderBy('event.Startdate', 'asc');

        return $events;
    }

    public function getEventImageUrl()
    {
        return FileHelper::getFile("events/{$this->EventId}/{$this->EventLogo}", "/events.jpg");
    }

}