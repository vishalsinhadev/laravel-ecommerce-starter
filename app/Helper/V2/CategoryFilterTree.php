<?php
/**
 *
 * @author : Vishal Kumar Sinha <vishalsinhadev@gmail.com>
 */
namespace App\Helper\V2;

class CategoryFilterTree
{

    /**
     *
     * @var $items
     * @private
     */
    private $items;

    public function setupItems($items)
    {
        $this->items = $items;
    }

    public function render($parentId = 0)
    {
        return $this->createItemArray($parentId);
    }

    private function createItemArray($parentId)
    {
        $result = array();

        foreach ($this->items as $item) {
            if ($item->parent_id == $parentId) {
                $newItem = array();
                $newItem['MainCatId'] = $item->MainCatId;
                // $newItem['parent_id'] = $item->parent_id;
                $newItem['child'] = $this->itemWithChildren($item);
                $newItem['productCount'] = isset($item->productCount) ? $item->productCount : 0;
                array_push($result, $newItem);
            }
        }

        return $result;
    }

    private function childrenOf($item)
    {
        $result = array();
        foreach ($this->items as $i) {
            if ($i->parent_id == $item->MainCatId) {
                $result[] = $i;
            }
        }
        return $result;
    }

    private function itemWithChildren($item)
    {
        $result = array();
        $children = $this->childrenOf($item);
        foreach ($children as $child) {
            $newItem = array();
            $newItem['MainCatId'] = $child->MainCatId;
            // $newItem['parent_id'] = $child->parent_id;
            $newItem['child'] = $this->itemWithChildren($child);
            $newItem['productCount'] = isset($child->productCount) ? $child->productCount : 0;
            array_push($result, $newItem);
        }
        return $result;
    }
}