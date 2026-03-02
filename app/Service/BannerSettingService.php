<?php
namespace App\Service;

use App\Models\BannerSetting;
use App\Models\Venue;

/**
 *
 * @author Sinha
 *        
 */
class BannerSettingService
{

    public function list($request)
    {
        $ids = null;
        if (($request->get('lat') != '') && ($request->get('lng') != '') && ($request->get('radius') != '')) {
            $ids = Venue::getNearestVenues($request->get('lat'), $request->get('lng'), $request->get('radius'), $request->get('sortby'));
        }
        if ($request->get('venue_id', '') != '') {
            $ids = [
                $request->get('venue_id')
            ];
        }
        $model = BannerSetting::orderBy('display_order', 'ASC');
        if ($ids != null) {
            $model = $model->whereIn('venue_id', $ids);
        }else{
            $model = $model->whereNull('venue_id');
        }
        return $model;
    }
}