<?php
namespace App\Service;

use App\Models\Cards;

/**
 *
 * @author Sinha
 *        
 */
class CardsService
{

    public function getLists($request)
    {
        $category = $request->get('category_id', null);
        $cards = Cards::query();
        if ($category == null) {} else {
            $cards = $cards->where([
                'category_id' => $category
            ]);
        }
        return $cards->paginate();
    }

    public function get($id)
    {
        $cards = Cards::where([
            'id' => $id
        ])->first();
        return $cards;
    }
}