<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VenueProductLogs extends Model
{

    static $dataLookupReport;

    const STATE_DELETE_FROM_CBC = 1;

    const STATE_DELETE_BY_QTY = 2;

    const STATE_INSERT = 3;

    const STATE_UPDATE = 4;

    const STATE_NOT_INSERT = 5;

    const STATE_SAME_DATA = 6;

    const STATE_INVALID_DATA = 7;

    protected $table = 'venue_product_logs';

    protected $primaryKey = 'id';

    protected $fillable = [
        'product_id',
        'venue_id',
        'product_format_id',
        'price',
        'qty',
        'noWebSales',
        'limited',
        'deal',
        'venuemenuid',
        'reason',
        'state_id',
        'data_lookup_id',
        'sku',
        'brewery'
    ];

    static public function createLogs($logs = [])
    {
        $logs = array_merge($logs, [
            'data_lookup_id' => self::$dataLookupReport->id
        ]);
        return self::create($logs);
    }

    static public function handleLogs($modelVenueImport, $VenueImport, $pfID, $state, $reason)
    {
        $venueProductLog = VenueProductLogs::createLogs([
            'sku' => $modelVenueImport->SKU,
            'brewery' => $VenueImport->brewery,
            'product_id' => $VenueImport->ProductId,
            'venue_id' => $VenueImport->venue_id,
            'product_format_id' => $pfID,
            'price' => $VenueImport->price,
            'qty' => $VenueImport->qty,
            'noWebSales' => $VenueImport->noWebSales,
            'limited' => $VenueImport->limited,
            'deal' => $VenueImport->deal,
            'state_id' => $state,
            'reason' => $reason
        ]);
        $modelVenueImport->venue_product_log_id = $venueProductLog->id;
        $modelVenueImport->update([
            'venue_product_log_id'
        ]);
    }
}
