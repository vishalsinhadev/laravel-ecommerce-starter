<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cards extends Model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'cards';

    protected $primaryKey = 'id';

    protected $fillable = [
        'title',
        'category_id',
        'description',
        'image_file'
    ];

    public function category()
    {
        return $this->hasOne(CardCategory::class, 'id', 'category_id');
    }

    public function getFileFromS3()
    {
        if ($this->image_file == null) {
            return null;
        }
        return getBaseImageUrl("Cards/{$this->image_file}");
    }
}