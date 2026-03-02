<?php
/**
 *
 * @author : Vishal Kumar Sinha <vishalsinhadev@gmail.com>
 */
namespace App\Helper;

class MenuTree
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
                $newItem['MainCatId'] = $item->id;
                $newItem['MainCatName'] = $item->name;
                $newItem['parent_id'] = $item->parent_id;
                $newItem['api'] = $item->api;
                $newItem['params'] = $item->params;
                $newItem['child'] = $this->itemWithChildren($item);
                $newItem['from'] = 'menu';
                $newItem['destination'] = $item->destination;
                $newItem['image_ico'] = $item->image_ico;
                array_push($result, $newItem);
            }
        }

        return $result;
    }

    private function childrenOf($item)
    {
        $result = array();
        foreach ($this->items as $i) {
            if ($i->parent_id == $item->id) {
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
            $newItem['MainCatName'] = $child->name;
            $newItem['MainCatId'] = $child->id;
            $newItem['parent_id'] = $child->parent_id;
            $newItem['api'] = $child->api;
            $newItem['params'] = $child->params;
            $newItem['child'] = $this->itemWithChildren($child);
            $newItem['from'] = 'menu';
            $newItem['destination'] = $child->destination;
            $newItem['image_ico'] = $child->image_ico;
            array_push($result, $newItem);
        }
        return $result;
    }
}