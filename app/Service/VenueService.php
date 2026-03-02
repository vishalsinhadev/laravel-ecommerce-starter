<?php
namespace App\Service;

use App\Models\Venue;
use Illuminate\Support\Facades\DB;
use App\Models\VenueHour;

/**
 *
 * @author Sinha
 *        
 */
class VenueService
{

    public function getBaseFilterQuery($request)
    {
        $venueQuery = Venue::where('venuetype', '<>', 'Package Store')->join('venue_checkin as vr', 'vr.venue_id', '=', 'venue.VenueId', 'left outer');

        if ($request->has('q')) {
            $search = $request->get('q');
            if ($search != '') {
                $venueQuery = $venueQuery->search($search);
            }
        }
        if ($request->get('search-type', null) == 'Locally') {

            $lat = $request->get('lat');
            $lng = $request->get('lng');
            $radius = $request->get('radius');
            $VenueIds = Venue::getNearestVenues($lat, $lng, $radius)->toArray();
            $venueQuery->whereIn('venue.VenueId', $VenueIds);
        }
        if ($request->has('country') && isArrayNotEmpty($request->get('country', []))) {
            $venueQuery->whereIn('Country', $request->get('country'));
        }
        if ($request->has('state') && isArrayNotEmpty($request->get('state', []))) {
            $venueQuery->whereIn('venue.State', $request->get('state'));
        }
        if ($request->has('city') && isArrayNotEmpty($request->get('city', []))) {
            $venueQuery->whereIn('venue.City', $request->get('city'));
        }
        if ($request->has('sortby')) {
            $sortBy = $request->get('sortby');
            switch ($sortBy) {
                case 'nameaz':
                    $venueQuery->orderBy('Name', 'ASC');
                    break;
                case 'nameza':
                    $venueQuery->orderBy('Name', 'DESC');
                    break;
            }
        }

        return $venueQuery;
    }

    public function getNearByVenue($request)
    {
        $ids = [];
        if (($request->get('userlat') != '') && ($request->get('userlong') != '') && ($request->get('radius') != '')) {
            $ids = Venue::getNearestVenues($request->get('userlat'), $request->get('userlong'), $request->get('radius'), $request->get('sortby'), 'venue_id_integer');
        }
        // var_dump($ids);
        // die();
        $baseQuery = Venue::query();
        // if ($ids != null && is_array($ids)) {

        // }
        if ($request->get('search') != '') {
            $baseQuery = $baseQuery->search($request->get('search'))
                ->where([
                'is_active' => Venue::IS_ACTIVE_YES
            ]);
        } else {
            $ids = is_object($ids) ? $ids->toArray() : [];
            $baseQuery = $baseQuery->whereIn('venue_id_integer', $ids);
            $ids_ordered = implode(',', $ids);
            $baseQuery = $baseQuery->orderByRaw("FIELD(venue.venue_id_integer, $ids_ordered)");
        }
        return $baseQuery;
    }

    public function getAvailableStores($request)
    {
        $baseQuery = Venue::with([
            'venueRating'
        ])->select([
            'venue.Name',
            'venue.Phone',
            'venue.Address1',
            'venue.Address2',
            'venue.City',
            'venue.State',
            'venue.Country',
            'venue.Zip',
            'venue.VenueId',
            'venue.venue_id_integer',
            'venue.VenueLogo',
            'venue_checkin.rating'
        ])
            ->Join('venue_checkin', 'venue.VenueId', '=', 'venue_checkin.venue_id', 'left outer')
        /* ->join('venueproduct as vp', 'vp.VenueId', '=', 'venue.VenueId'); */
        
        ->whereIn('venue.VenueId', function ($query) {
            $query->select('VenueId')
                ->distinct('VenueId')
                ->from('venueproduct');
        })
            ->where([
            'is_active' => Venue::IS_ACTIVE_YES,
            'is_verified' => Venue::IS_VERIFIED_YES
        ]);
        if ($request->get('q', '') != '') {
            $baseQuery = $baseQuery->search($request->get('q', ''));
        }

        if ($request->get('country', '') != '') {
            $baseQuery = $baseQuery->where([
                'Country' => $request->get('country', '')
            ]);
        }
        if ($request->get('state', '') != '') {
            $baseQuery = $baseQuery->where([
                'State' => $request->get('state', '')
            ]);
        }
        if ($request->get('city', '') != '') {
            $baseQuery = $baseQuery->where([
                'City' => $request->get('city', '')
            ]);
        }

        $sortBy = $request->get('sortby');
        if ($request->get('sortby', '') != '') {

            switch ($sortBy) {
                case 'nameaz':
                    $baseQuery->orderBy('Name', 'ASC');
                    break;
                case 'nameza':
                    $baseQuery->orderBy('Name', 'DESC');
                    break;
                case 'ratehighlow':
                    $baseQuery->orderBy('venue_checkin.rating', 'DESC');
                    break;
                case 'ratelowhigh':
                    $baseQuery->orderBy('venue_checkin.rating', 'ASC');
                    break;
            }
        }
        if (($request->get('userlat') != '') && ($request->get('userlong') != '') && ($request->get('radius') != '')) {
            // $ids = Venue::getNearestVenues($request->get('userlat'), $request->get('userlong'), $request->get('radius'), $request->get('sortby'));

            $order = 'ASC';
            if ($sortBy == 'distancehigh') {
                $order = 'DESC';
            }
            $lat = $request->get('userlat');
            $lng = $request->get('userlong');
            $distance = $request->get('radius');
            $ids = Venue::select(DB::raw(" venue_id_integer , (((acos(sin((" . $lat . "*pi()/180)) * sin((`latitude`*pi()/180))+cos((" . $lat . "*pi()/180)) * cos((`latitude`*pi()/180)) * cos(((" . $lng . " - `longitude`)*pi()/180))))*180/pi())*60*1.1515)  as distance"))->having('distance', '<=', "$distance")
                ->orderBy('distance', $order)
                ->pluck('venue_id_integer')
                ->toArray();

            $baseQuery = $baseQuery->whereIn('venue_id_integer', $ids);
            $ids_ordered = implode(',', $ids);
            $baseQuery = $baseQuery->orderByRaw("FIELD(venue.venue_id_integer, $ids_ordered)");
        }
        // if (isset($ids) && $ids != null && is_array($ids)) {

        // }

        return $baseQuery;
    }

    public function getVenueSlot($id, $type)
    {
        return VenueHour::where([
            'venueid' => $id,
            'venuetimings' => $type
        ]);
    }

    public function getStoreNearMe($request)
    {
        $store = $request->get('store', '');
        if ($store == 1) {
            $venues = DB::table('venue')/* ->distinct('Country') */
            ->select([
                'Country',
                'State'
            ])
                ->selectRaw('count(State) As totalStates')
                ->whereNotNull('Country')
                ->where([
                'venuetype' => 'Package Store'
            ])
                ->groupBy('Country')
                ->orderBy('totalStates', 'DESC')
                ->get();

            // $venue = Venue::where([
            // 'venuetype' => 'Package Store'
            // ]);
        } else {
            $venues = DB::table('venue')/* ->distinct('Country') */
            ->select([
                'Country',
                'State'
            ])
                ->selectRaw('count(State) As totalStates')
                ->whereNotNull('Country')
                ->where('venuetype', '!=', 'Package Store')
                ->groupBy('Country')
                ->orderBy('totalStates', 'DESC')
                ->get();
        }

        $data = [];
        foreach ($venues as $venue) {
            $data[] = [
                'country' => $venue->Country,
                'state' => Venue::getStateList($venue->Country, $store)
            ];
        }
        return $data;
    }

    public function getStoreLists($request)
    {
        $store = $request->get('store', '');
        if ($store == 1) {
            $venue = Venue::where([
                'venuetype' => 'Package Store'
            ]);
        } else {
            $venue = Venue::where('venuetype', '!=', 'Package Store');
        }

        $lat = $request->get('userlat', '');
        $lng = $request->get('userlng', '');
        $distance = $request->get('radius', 50);
        $ids = null;
        if (($lat != '') && ($lng != '') && ($distance != '')) {
            $order = 'ASC';
            // if ($sortBy == 'distancehigh') {
            // $order = 'DESC';
            // }
            $ids = Venue::select(DB::raw(" venue_id_integer , (((acos(sin((" . $lat . "*pi()/180)) * sin((`latitude`*pi()/180))+cos((" . $lat . "*pi()/180)) * cos((`latitude`*pi()/180)) * cos(((" . $lng . " - `longitude`)*pi()/180))))*180/pi())*60*1.1515)  as distance"))->having('distance', '<=', "$distance")
                ->orderBy('distance', $order)
                ->pluck('venue_id_integer')
                ->toArray();
        }
        if (isset($ids) && $ids != null && is_array($ids)) {
            $venue = $venue->whereIn('venue_id_integer', $ids);
            $ids_ordered = implode(',', $ids);
            $venue = $venue->orderByRaw("FIELD(venue.venue_id_integer, $ids_ordered)");
        }
        $city = $request->get('city', '');
        if ($city != '') {
            $venue = $venue->where([
                'City' => $city
            ]);
        }
        $state = $request->get('state', '');
        if ($state != '') {
            $venue = $venue->where([
                'State' => $state
            ]);
        }
        $country = $request->get('country', '');
        if ($country != '') {
            $venue = $venue->where([
                'Country' => $country
            ]);
        }
        return $venue;
    }

    public function getCityByState($request)
    {
        $country = $request->get('country', '');
        $state = $request->get('state', '');
        if (($country != '') && ($state != '')) {
            $venues = DB::table('venue')->select([
                'City'
            ])
                ->whereNotNull('City')
                ->where('Country', $country)
                ->where('State', $state)
                ->groupBy('City')
                ->orderBy('City', 'ASC')
                ->get();

            $data = [];
            foreach ($venues as $venue) {
                $data['city'][] = $venue->City;
            }
        } else {
            $venues = DB::table('venue')->select([
                'State',
                'City'
            ])
                ->distinct('State')
                ->
            // ->selectRaw('count(DISTINCT City) As totalCity')
            whereNotNull('City')
                ->where('Country', $country)
                ->groupBy('State')
                ->orderBy('State', 'ASC')
                ->
            // ->orderBy('totalCity', 'DESC')
            get();

            $data = [];
            foreach ($venues as $venue) {
                if ($venue->State != null) {
                    $data[] = [
                        'state' => $venue->State,
                        'cityCount' => $venue->totalCity,
                        'city' => Venue::getCityList($venue->State)
                    ];
                }
            }
        }

        return $data;
    }
}