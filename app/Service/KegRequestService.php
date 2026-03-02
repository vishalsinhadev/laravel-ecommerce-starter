<?php
namespace App\Service;

use App\Models\BannerSetting;
use App\Models\Venue;
use App\Models\KegRequest;

/**
 *
 * @author Sinha
 *        
 */
class KegRequestService
{

    public function create($request)
    {
        return KegRequest::create($request->only([
            'product_id',
            'product_name',
            'keg_size',
            'name',
            'email',
            'phone_no',
            'venue_id',
            'by_date'
        ]));
    }
}