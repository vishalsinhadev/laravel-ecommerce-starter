<?php
/**
 *
 * @author : Vishal Kumar Sinha <vishalsinhadev@gmail.com>
 */
namespace App\Helper;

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
                $newItem['MainCatName'] = html_entity_decode($item->MainCatName);
                $newItem['parent_id'] = $item->parent_id;
                $newItem['image'] = $item->image_file == null ? null : getBaseImageUrl("Category/$resize{$item->image_file}");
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
            $newItem['MainCatName'] = html_entity_decode($child->MainCatName);
            $newItem['MainCatId'] = $child->MainCatId;
            $newItem['parent_id'] = $child->parent_id;
            $newItem['image'] = $child->image_file == null ? null : getBaseImageUrl("Category/$resize{$child->image_file}");
            $newItem['child'] = $this->itemWithChildren($child);
            $newItem['slug'] = $child->slug;
            $newItem['productCount'] = isset($child->productCount) ? $child->productCount : 0;
            array_push($result, $newItem);
        }
        return $result;
    }
}