<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductKeyword extends Model
{

    protected $table = 'product_keywords';

    protected $primaryKey = 'id';

    protected $fillable = [
        'product_id',
        'keywords'
    ];

    static public function createOrUpdate($productId, $productName, $venueName)
    {
        $keyWords = utf8_encode(generateKeywords($productName . ' ' . $venueName));
        $isExist = ProductKeyword::where([
            'product_id' => $productId
        ])->first();
        if ($isExist == null) {

            $productKeyword = new ProductKeyword();
            $productKeyword->product_id = $productId;
            $productKeyword->keywords = html_entity_decode($keyWords);
            $productKeyword->save();
            return $productKeyword;
        }
        $newKeyword = utf8_encode($keyWords . ' ' . $isExist->keywords);
        $newKeyword = array_unique(preg_split('/\s+/', $newKeyword));
        if (is_array($newKeyword)) {
            $newKeyword = join(' ', $newKeyword);
        }
        return $isExist->update([
            'keywords' => html_entity_decode($newKeyword)
        ]);
    }
}