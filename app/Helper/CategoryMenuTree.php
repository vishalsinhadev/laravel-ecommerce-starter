<?php
/**
 *
 * @author : Vishal Kumar Sinha <vishalsinhadev@gmail.com>
 */
namespace App\Helper;

class CategoryMenuTree
{

    /**
     *
     * @var $items
     * @private
     */
    private $items;
    
    public $limitLevel = 0;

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
            $this->limitLevel = 0;
            if ($item->parent_id == $parentId) {
                $newItem = array();
                $newItem['MainCatId'] = $item->MainCatId;
                $newItem['MainCatName'] = $item->MainCatName;
                $newItem['parent_id'] = $item->parent_id;
                $newItem['image'] = $item->image_file;
                $newItem['from'] = 'category';
                $newItem['child'] = $this->itemWithChildren($item);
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
        $this->limitLevel = $this->limitLevel + 1;
        foreach ($children as $child) {
            $newItem = array();
            $newItem['MainCatName'] = $child->MainCatName;
            $newItem['MainCatId'] = $child->MainCatId;
            $newItem['parent_id'] = $child->parent_id;
            $newItem['image'] = $child->image_file;
            $newItem['from'] = 'category';
            $newItem['child'] = ($this->limitLevel == 1) ? [] : $this->itemWithChildren($child);
            array_push($result, $newItem);
        }
        return $result;
    }
}