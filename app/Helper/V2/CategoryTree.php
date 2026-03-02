<?php
/**
 *
 * @author : Vishal Kumar Sinha <vishalsinhadev@gmail.com>
 */
namespace App\Helper\V2;

class CategoryTree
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
                $resize = '';
                if (isset($item->is_image_optimized)) {
                    if ($item->is_image_optimized == 1) {
                        $resize = 'resize/';
                    }
                }

                $newItem = array();
                $newItem['MainCatId'] = $item->MainCatId;
                $newItem['MainCatName'] = $item->MainCatName;
                $newItem['parent_id'] = $item->parent_id;
                $newItem['image'] = $item->image_file == null ? null : "$resize{$item->image_file}";
                $newItem['image_ico'] = $item->image_ico == null ? null : "$resize{$item->image_ico}";
                $newItem['bg_image'] = $item->bg_image == null ? null : "$resize{$item->bg_image}";
                $newItem['child'] = $this->itemWithChildren($item);
                $newItem['slug'] = $item->slug;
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
            $resize = '';
            if (isset($child->is_image_optimized)) {
                if ($child->is_image_optimized == 1) {
                    $resize = 'resize/';
                }
            }
            $newItem = array();
            $newItem['MainCatName'] = $child->MainCatName;
            $newItem['MainCatId'] = $child->MainCatId;
            $newItem['parent_id'] = $child->parent_id;
            $newItem['image'] = $child->image_file == null ? null : "$resize{$child->image_file}";
            $newItem['image_ico'] = $child->image_ico == null ? null : "$resize{$child->image_ico}";
            $newItem['bg_image'] = $child->bg_image == null ? null : "$resize{$child->bg_image}";
            $newItem['child'] = $this->itemWithChildren($child);
            $newItem['slug'] = $child->slug;
            $newItem['productCount'] = isset($child->productCount) ? $child->productCount : 0;
            array_push($result, $newItem);
        }
        return $result;
    }
}