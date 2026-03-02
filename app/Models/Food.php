<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Food extends Model
{

    protected $table = 'food';

    protected $fillable = [
        'title',
        'image',
        'image_ico'
    ];

    public function getFileFromS3()
    {
        if ($this->image != null) {
            return getBaseImageUrl("Food/{$this->image}");
        }
        return null;
    }
}
