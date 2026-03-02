<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{

    const FOR_ALL = 0;

    const YES_FOR_VENUE = 1;

    const NO_FOR_VENUE = 2;

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'menu';

    protected $primaryKey = 'id';

    protected $fillable = [
        'name',
        'parent_id',
        'order_id',
        'api',
        'params',
        'destination',
        'is_for_venue',
        'image_ico'
    ];

    public function childs()
    {
        return $this->hasMany(self::class, 'parent_id', 'MainCatId')->orderBy('order_by_id', 'asc');
    }

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function childrenRecursive()
    {
        return $this->children()->with('childrenRecursive');
    }
}