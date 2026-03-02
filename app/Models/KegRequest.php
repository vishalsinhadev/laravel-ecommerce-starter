<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class KegRequest extends Model
{

    protected $table = 'keg_requests';

    protected $primaryKey = 'id';

    protected $fillable = [
        'product_id',
        'product_name',
        'keg_size',
        'name',
        'email',
        'phone_no',
        'status',
        'venue_id',
        'by_date'
    ];
//     public function getByDateAttribute($date)
//     {
//         return Carbon::createFromFormat('Y-m-d H:i:s', $date)->format('Y-m-d H:i:s');
//     }
    public function venue()
    {
        return $this->belongsTo(Venue::class, 'venue_id', 'VenueId');
    }
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id', 'ProductId');
    }
    public function keg()
    {
        return $this->belongsTo(Format::class, 'keg_size', 'id');
    }
    
}
