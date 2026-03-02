<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class VenueTax extends Model
{

    protected $table = 'venue_taxes';

    protected $primaryKey = 'id';

    protected $fillable = [
        'venue_id',
        'state',
        'dept',
        'tax_type',
        'tax_value'
    ];
    
    public static function createVenueTax($venueId)
    {
        $sql = "INSERT INTO venue_taxes (venue_id, state, dept, tax_type, tax_value) 
                    SELECT '{$venueId}', state, dept, tax_type, tax_value FROM tax_meta_data;";
        DB::statement($sql);
    }

    static public function calculateTaxAmount($venueId, $productId, $newprice)
    {
        $taxAmount = 0;
        $productDept = Product::select('maincatid')->where([
            'ProductId' => $productId
        ])->first();
        if ($productDept != null) {
            $taxSlab = self::where([
                'venue_id' => $venueId,
                'dept' => self::getDept($productDept->maincatid)
            ])->first();
            if ($taxSlab != null) {
                if ($taxSlab->tax_type == 'dollar') {
                    $taxAmount = $taxSlab->tax_value;
                } else {
                    $taxAmount = ($taxSlab->tax_value / 100) * $newprice;
                }
            }
        }
        return number_format((float) $taxAmount, 2, '.', '');
    }
}
