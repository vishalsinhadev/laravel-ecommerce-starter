<?php
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use App\Models\VenueProduct;
use App\Models\CharMapping;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;

/**
 *
 * @author Sinha
 *        
 */
if (! function_exists('cdump')) {

    /**
     *
     * @param integer|string $msg
     */
    function cdump($msg)
    {
        echo "<pre>";
        print_r($msg);
        die();
    }
}
if (! function_exists('isAllowToShow')) {

    /**
     *
     * @return string
     */
    function isAllowToShow($needle, $haystack)
    {
        return in_array($needle, $haystack) ? 'style= display:block' : 'style= display:none';
    }
}
if (! function_exists('normalizeSearchString')) {

    /**
     *
     * @param string|integer $searchString
     * @return array
     */
    function normalizeSearchString($searchString)
    {
        // $fuzzySearch = implode("%", str_split($searchString)); // e.g. test -> t%e%s%t
        // return "%$fuzzySearch%";
        $result = preg_replace('/[^A-Za-z0-9\-]/', ' ', $searchString);
        return explode(' ', $result);
    }
}
if (! function_exists('getDateTimeByTimeZone')) {

    /**
     *
     * @param string $datetime
     * @param string $timezone
     * @return string
     */
    function getDateTimeByTimeZone($datetime, $timezone)
    {
        return Carbon::createFromFormat('Y-m-d H:i:s', $datetime, 'UTC')->setTimezone($timezone)->format('d M Y, H:i A');
    }
}
if (! function_exists('getDateTime')) {

    /**
     *
     * @param string $datetime
     * @param string $timezone
     * @return string
     */
    function getDateTime($datetime)
    {
        return Carbon::createFromFormat('Y-m-d H:i:s', $datetime, 'UTC')->format('d M Y, H:i A');
    }
}
if (! function_exists('getFormatedPrice')) {

    /**
     *
     * @param integer|float $price
     * @return string
     */
    function getFormatedPrice($price)
    {
        return number_format($price, 2);
        // number_format((float)$all_order->grand_total, 2, '.', '')
    }
}
if (! function_exists('getFormattedOrderStatus')) {

    /**
     *
     * @param string $status
     * @return string
     */
    function getFormattedOrderStatus($status)
    {
        $array = [
            'o' => 'Open',
            'a' => 'Accepted',
            'r' => 'Ready',
            'clo' => 'Close',
            'can' => 'Cancel'
        ];
        return array_key_exists($status, $array) ? $array[$status] : 'Not Defined';
    }
}
if (! function_exists('getStripeFormattedAmount')) {

    /**
     *
     * @param integer|float $amount
     * @return string
     */
    function getStripeFormattedAmount($amount)
    {
        return number_format(($amount * 100), 0, '', '');
    }
}
if (! function_exists('isBrokenImage')) {

    /**
     *
     * @param string $path
     * @return boolean
     */
    function isBrokenImage($path)
    {
        return filesize($path) > 0;
    }
}
if (! function_exists('isSearchTabActive')) {

    /**
     *
     * @param string $path
     * @return boolean
     */
    function isSearchTabActive($needle, $haystack, $onTrue = 'in active', $onFalse = 'fade')
    {
        return in_array($needle, $haystack) ? $onTrue : $onFalse;
    }
}
if (! function_exists('isActiveFilter')) {

    /**
     *
     * @param string $path
     * @return boolean
     */
    function isActiveFilter($checks, $allow)
    {
        foreach ($checks as $key => $check) {
            if (! in_array(request()->get($key, $check), $allow)) {
                return 'enable-filter';
            }
            return 'disable-filter';
        }
    }
}
if (! function_exists('isArrayNotEmpty')) {

    /**
     *
     * @param string $path
     * @return boolean
     */
    function isArrayNotEmpty($value)
    {
        return is_array($value) && (count($value) > 0);
    }
}

if (! function_exists('getCalculatedDistance')) {

    /**
     *
     * @param string $path
     * @return boolean
     */
    function getCalculatedDistance($lat1, $lon1, $lat2, $lon2, $unit = 'imperial')
    {
        if (($lat1 == $lat2) && ($lon1 == $lon2)) {
            return 0;
        } else {
            $mapkey = getAppConfig('google_api_key');
            $url = "https://maps.googleapis.com/maps/api/distancematrix/json?origins=" . $lat1 . "," . $lon1 . "&destinations=" . $lat2 . "," . $lon2 . "&key=" . $mapkey . "&mode=driving&units=imperial";

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_PROXYPORT, 3128);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
            $response = curl_exec($ch);
            curl_close($ch);
            $response_a = json_decode($response, true);
            // echo '<pre>';print_r($response_a);die();

            $dist = '';

            if (isset($response_a['status']) && $response_a['status'] == 'OK' && isset($response_a['rows'][0]['elements'][0]['status']) && $response_a['rows'][0]['elements'][0]['status'] == 'OK' && isset($response_a['rows'][0]['elements'][0]['distance']['text'])) {
                $dist = $response_a['rows'][0]['elements'][0]['distance']['text'];
                // $time = $response_a['rows'][0]['elements'][0]['duration']['text'];
                if ($dist != '') {
                    $dist = explode(' ', $dist);
                    $distanceunit = $dist[1];
                    if ($distanceunit == 'ft') {
                        $dist = $dist[0] * '0.000189394';
                    }
                    if ($distanceunit == 'mi') {
                        $dist = $dist[0];
                    }
                }
                $dist = str_replace(',', '', $dist);
                return number_format((float) $dist, 2, '.', '');
            } else {
                Log::error('Google Api Distance issue');
                Log::error($response_a);
                return $dist;
            }
        }
    }
}
if (! function_exists('getFilteredAttribute')) {

    function getFilteredAttribute($key, $defaultType = [])
    {
        $filtered = session()->get('product-filter');
        if (null != $filtered) {
            $filterAttribute = json_decode($filtered, true);
            if (isArrayNotEmpty($filterAttribute)) {
                if (array_key_exists($key, $filterAttribute)) {
                    return $filterAttribute[$key];
                }
            }
        }
        return $defaultType;
    }
}
if (! function_exists('getPaginationData')) {

    /**
     *
     * @param object $data
     * @return array
     */
    function getPaginationData($data)
    {
        $data = $data->toArray();
        unset($data['data']);
        return $data;
    }
}
if (! function_exists('customAsset')) {

    /**
     *
     * @param object $data
     * @return array
     */
    function customAsset($path)
    {
        $secure = false;
        if (parse_url(url('/'), PHP_URL_SCHEME) == 'https') {
            $secure = true;
        }
        return asset($path);
    }
}
if (! function_exists('similarWord')) {

    /**
     *
     * @param string $string
     * @param string $compareWith
     * @param string $delimeter
     * @return number
     */
    function similarWord($string, $compareWith, float &$percent = null, $delimeter = ' ')
    {
        $matchFound = 0;
        $string = explode($delimeter, $string);
        $compareWith = explode($delimeter, $compareWith);
        foreach ($string as $str) {
            if (in_array($str, $compareWith)) {
                $matchFound ++;
            }
        }
        $percent = $matchFound;
        return $matchFound;
    }
}
if (! function_exists('remoteFileExists')) {

    /**
     *
     * @param string $string
     * @param string $compareWith
     * @param string $delimeter
     * @return number
     */
    function remoteFileExists($url)
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_NOBODY, 1);
        curl_setopt($ch, CURLOPT_FAILONERROR, 1);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        if (curl_exec($ch) !== FALSE) {
            return true;
        } else {
            return false;
        }
    }
}
if (! function_exists('getIdByProductType')) {

    /**
     *
     * @param string $string
     * @param string $compareWith
     * @param string $delimeter
     * @return number
     */
    function getIdByProductType($type)
    {
        if ($type == 'b') {
            $type = [
                1,
                4,
                5,
                6
            ];
        }
        if ($type == 'w') {
            $type = [
                2
            ];
        }
        if ($type == 'l') {
            $type = [
                3
            ];
        }
        if (($type == null) || ($type == '')) {
            $type = [
                1,
                4,
                5,
                6,
                2,
                3
            ];
        }
        if (! is_array($type)) {
            $type = [
                $type
            ];
        }
        return $type;
    }
}
if (! function_exists('getProductType')) {

    /**
     *
     * @param string $string
     * @param string $compareWith
     * @param string $delimeter
     * @return number
     */
    function getProductType($id)
    {
        $type = 'b';
        if (in_array($id, [
            1,
            4,
            5,
            6
        ])) {
            $type = 'b';
        }
        if (in_array($id, [
            2
        ])) {
            $type = 'w';
        }
        if (in_array($id, [
            3
        ])) {
            $type = 'l';
        }
        return $type;
    }
}
if (! function_exists('isAvailableForParticularVenue')) {

    /**
     *
     * @param string $string
     * @param string $compareWith
     * @param string $delimeter
     * @return number
     */
    function isAvailableForParticularVenue($id)
    {
        $venueId = isset($_GET['venue_id']) ? $_GET['venue_id'] : null;
        if ($venueId != null) {
            $venueProduct = VenueProduct::where([
                'ProductId' => $id,
                'VenueId' => $venueId
            ])->exists();
            if ($venueProduct == true) {
                return true;
            } else {
                return false;
            }
        }
        return true;
    }
}
if (! function_exists('clog')) {

    /**
     *
     * @param integer|string $msg
     */
    function clog($msg)
    {
        $file = public_path() . '/data-profiling.txt';
        if (! is_file($file)) {
            file_put_contents($file, '');
        }
        $current = file_get_contents($file);
        $current .= is_array($msg) ? "\n" . json_encode($msg) : "\n$msg";
        $current .= " - " . date('Y-m-d H:i:s');
        // $temp = is_array($msg) ? "\n" . json_encode($msg) : "\n$msg";
        // echo $temp . date('Y-m-d H:i:s');
        file_put_contents($file, $current);
        return true;
    }
}
if (! function_exists('url_exists')) {

    function url_exists($url)
    {
        if (file_get_contents($url)) {
            return true;
        }
        return false;
    }
}
if (! function_exists('getCustomQuery')) {

    function getCustomQuery($builder)
    {
        // $builder = $trendingProducts;
        $addSlashes = str_replace('?', "'?'", $builder->toSql());
        $r = vsprintf(str_replace('?', '%s', $addSlashes), $builder->getBindings());
        echo "<pre>";
        print_r($r);
        die('');
    }
}

if (! function_exists('getMappedCharacters')) {

    function getMappedCharacters($str)
    {
        $chars = CharMapping::select([
            'source_char',
            'result_char'
        ])->all();
        $source = [];
        $result = [];
        foreach ($chars as $char) {
            $source[] = $char->source_char;
            $result[] = $char->result_char;
        }
        if (count($result) > 0) {
            return str_replace($source, $result, $str);
        }
        return $str;
    }
}
if (! function_exists('urlGenerator')) {

    /**
     *
     * @return \Laravel\Lumen\Routing\UrlGenerator
     */
    function urlGenerator()
    {
        return new \Laravel\Lumen\Routing\UrlGenerator(app());
    }
}

if (! function_exists('asset')) {

    /**
     *
     * @param
     *            $path
     * @param bool $secured
     *
     * @return string
     */
    function asset($path, $secured = false)
    {
        return urlGenerator()->asset($path, $secured);
    }
}
if (! function_exists('getLoggedInUserId')) {

    /**
     *
     * @param
     *            $path
     * @param bool $secured
     *
     * @return string
     */
    function getLoggedInUserId()
    {
        return (auth()->check()) ? auth()->user()->Id : null;
    }
}
if (! function_exists('generateKeywords')) {

    /**
     *
     * @param
     *            $path
     * @param bool $secured
     *
     * @return string
     */
    function generateKeywords($string)
    {
        $q = $string;
        $parts = preg_split('/\s+/', $q);
        $specialCharPattern = '/[^a-zA-Z0-9\s]/';
        $newKeywrds = [];
        foreach ($parts as $part) {
            if (preg_match($specialCharPattern, $part)) {
                $newKeywrds[] = preg_replace($specialCharPattern, '', $part);
            }
        }
        return $q . ' ' . join(' ', $newKeywrds);
    }
}
if (! function_exists('getBaseImageUrl')) {

    /**
     *
     * @param
     *            $path
     * @param bool $secured
     *
     * @return string
     */
    function getBaseImageUrl($extra = '')
    {
        $base = 'https://d36musakzcdau7.cloudfront.net';
        $env = env('APP_RUNNING');
        if (($env != 'prod')) {
            $base = 'https://ecommerce-static-store-development.ecommerce.com';
        }
        return $base . getAppConfig('s3_directory_name') . $extra;
    }
}
if (! function_exists('createFilePath')) {

    /**
     *
     * @param
     *            $path
     * @return string
     */
    function createFilePath($path)
    {
        return getAppConfig('s3_directory_name') . $path;
    }
}
if (! function_exists('getBaseUrl')) {

    /**
     *
     * @param
     *            $path
     * @param bool $secured
     *
     * @return string
     */
    function getBaseUrl()
    {
        $domain = getAppConfig('url_domain');
        if ($domain == null) {
            $domain = 'laravel-ecommerce-starter.com';
        }
        $base = 'https://' . $domain;
        $env = env('APP_RUNNING');
        if (($env != 'prod')) {
            $base = 'https://staging.' . $domain;
        }
        return $base;
    }
}

if (! function_exists('getAppConfig')) {

    /**
     *
     * @param
     *            $path
     * @param bool $secured
     *
     * @return string
     */
    function getAppConfig($key)
    {
        $appEnvName = env('APP_ENV_PRODUCT', 'vendorone');
        return config("appConfig.{$appEnvName}.{$key}");
    }
}

if (! function_exists('getAssetUrl')) {

    /**
     *
     * @param
     *            $path
     * @param bool $secured
     *
     * @return string
     */
    function getAssetUrl($key, $folder = 'EmailAssets')
    {
        $fileName = getAppConfig("asset.{$key}");
        return getBaseImageUrl("{$folder}/{$fileName}");
    }
}

if (! function_exists('array_except')) {

    /**
     *
     * @param
     *            $path
     * @param bool $secured
     *
     * @return string
     */
    function array_except($array, $keys)
    {
        return Arr::except($array, $keys);
    }
}
if (! function_exists('array_fetch')) {

    /**
     *
     * @param
     *            $path
     * @param bool $secured
     *
     * @return string
     */
    function array_fetch($array, $keys)
    {
        return Arr::only($array, $keys);
    }
}

if (! function_exists('getCountryFlag')) {

    /**
     *
     * @param
     *            $path
     * @param bool $secured
     *
     * @return string
     */
    function getCountryFlag($countryName)
    {
        $countryName = str_replace(' ', '', $countryName);
        return getBaseImageUrl("Country/{$countryName}.jpg");

        // $countryName = str_replace(' ', '', $countryName);
        // $isExist = is_file(public_path('assets\\flags\\' . $countryName . '.jpg'));
        // if ($isExist == true) {
        // return asset("assets/flags/{$countryName}.jpg");
        // }
        // return null;
        // return public_path('assets\\assets\\' . $countryName . '.jpg');
    }
}