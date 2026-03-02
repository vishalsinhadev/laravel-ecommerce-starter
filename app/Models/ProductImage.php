<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Helper\FileHelper;

class ProductImage extends Model
{

    //
    protected $table = 'productimages';

    protected $primaryKey = 'ProductImageId';

    protected $fillable = [
        'ImageName',
        'PId',
        'PType',
        'checkin_id'
    ];

    public function product()
    {
        return $this->hasOne(Product::class, 'ProductId', 'PId');
    }

    static public function createFile($id, $class, $image, $checkInId = null)
    {
        $file = ProductImage::where([
            'PId' => $id,
            'checkin_id' => $checkInId
        ])->first();
        if ($file == null) {
            $file = new ProductImage();
            $file->PId = $id;
            $file->checkin_id = $checkInId;
        }
        $file->PType = 'b'; // get_class($class);
        $file->ImageName = $image;
        $file->save();
    }

    public function getFileFromS3()
    {
        if ($this->ImageName == null) {
            return $this->product->getFileFromS3();
        }
        $resize = '';
        if (isset($this->is_image_optimized)){
            if($this->is_image_optimized == 1){
                $resize = 'resize/';
            }
        }
        return getBaseImageUrl("ProductImage/$resize{$this->ImageName}");
    }
    public function removeS3Images(){
        FileHelper::removeFileInS3("ProductImage/{$this->ImageName}");
    }
}
