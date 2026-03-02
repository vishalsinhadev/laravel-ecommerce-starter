<?php
/**
 *
 * @author : Vishal Kumar Sinha <vishalsinhadev@gmail.com>
 */
namespace App\Helper;

class CountryTree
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

    public function render()
    {
        return $this->createItemArray();
    }

    function getCities($state)
    {
        $cities = [];
        foreach ($this->items as $item) {
            if (($item->State == $state) && ! in_array($item->City, $cities) && ($item->City != '')) {
                $cities[] = $item->City;
            }
        }
        $sortCity = $cities;//array_column($result, 'CityData');
        array_multisort($sortCity, SORT_ASC, $cities);
        return $cities;
    }

    function getStates($country)
    {
        $states = [];
        $result = [];
        foreach ($this->items as $item) {
            if (($item->Country == $country) && ! in_array($item->State, $states) && ($item->State != '')) {
                $states[] = $item->State;
            }
        }
        $cities = [];
        foreach ($states as $state) {
            $cities[$state] = $this->getCities($state);
        }
        
        foreach ($states as $state) {
            $result[] = [
                'State' => $state,
                'CityData' => $cities[$state]
            ];
        }
        $sortState = array_column($result, 'State');
        array_multisort($sortState, SORT_ASC, $result);
        return $result;
    }

    function isAlreadyAdded($array, $key, $value)
    {
        foreach ($array as $val) {
            if (isset($val[$key]) && ($val[$key] === $value)) {
                return true;
            }
        }
        return false;
    }

    private function createItemArray()
    {
        $result = [];
        $countries = [];
        $states = [];
        foreach ($this->items as $item) {
            if (! $this->isAlreadyAdded($countries, 'country', $item->Country)) {
                $countries[] = [
                    'country' => $item->Country,
                    'image' => getCountryFlag($item->Country)
                ];
            }
        }
        foreach ($countries as $country) {
            $states[$country['country']] = $this->getStates($country['country']);
        }
        // array_multisort(array_map(function ($element) {
        // return $element;
        // }, $states[$country['country']]), SORT_ASC, $states[$country['country']]);
        
        // print_r($states[$country['country']]);
        // die();

        foreach ($countries as $country) {
            $result[] = [
                'Country' => $country['country'],
                'image' => $country['image'],
                'StateData' => $states[$country['country']]
            ];
        }

        return $result;
    }
}