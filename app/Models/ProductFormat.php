<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductFormat extends Model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'productformat';

    protected $primaryKey = 'pfID';

    protected $fillable = [
        'format',
        'productid',
        'sku',
        'is_keg'
    ];

    public function venueproduct()
    {
        return $this->belongsToMany(VenueProduct::class, 'venueproduct', 'productformatid', 'pfID');
    }

    static public function createOrUpdateFormat($VenueImport, $mappedFormat)
    {
        $format = ProductFormat::where([
            'productid' => $VenueImport->ProductId,
            'format' => $mappedFormat
        ])->first();
        if ($format == null) {
            $format = ProductFormat::create([
                'productid' => $VenueImport->ProductId,
                'format' => $mappedFormat,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ]);
        } else {
            if ($format->format != $mappedFormat) {
                $format->update([
                    'format' => $mappedFormat
                ]);
            }
        }
        return $format;
    }
}