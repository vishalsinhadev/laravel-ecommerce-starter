<?php
namespace App\Models;

use App\Http\Traits\SearchableTrait;
use Illuminate\Database\Eloquent\Model;

class GalleryCategory extends Model
{

    const STATE_PENDING = 0;

    const STATE_ACCEPT = 1;

    const STATE_REJECT = 2;

    use SearchableTrait;

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'gallery_categories';

    protected $primaryKey = 'id';

    protected $fillable = [
        'title',
        'sort_by_order',
        'state_id',
        'created_by'
    ];

    protected $searchable = [
        /**
         * Columns and their priority in search results.
         * Columns with higher values are more important.
         * Columns with equal values have equal importance.
         *
         * @var array
         */
        'columns' => [
            'title' => 10
        ]
    ];
}