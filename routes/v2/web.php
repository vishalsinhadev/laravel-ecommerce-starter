<?php
use Illuminate\Http\Request;

/*
 * |--------------------------------------------------------------------------
 * | Application Routes
 * |--------------------------------------------------------------------------
 * |
 * | Here is where you can register all of the routes for an application.
 * | It is a breeze. Simply tell Lumen the URIs it should respond to
 * | and give it the Closure to call when that URI is requested.
 * |
 */
$router->get('/', function () use ($router) {
    return 'Welcome To Version 2 : ' . getAppConfig('name');
});

$router->get('/mail-chimp/test', 'MailChimpController@test');
$router->get('/mail-chimp/product-rating', 'MailChimpController@productRating');

/**
 * User Routes
 */

$router->post('/user/post-filter-preference', 'UserController@postFilterPreference');
$router->get('/user/get-filter-preference', 'UserController@getFilterPreference');

/**
 * Category Routes
 */
$router->get('/category/menu', [
    'middleware' => 'responseCacheMiddleware',
    'uses' => 'CategoryController@categoryMenu'
]);

$router->get('/category/list', [
    'uses' => 'CategoryController@list'
]);

$router->post('/category/update-image-file/{id}', [
    'uses' => 'CategoryController@updateImageFile'
]);

$router->post('/category/update-menu-image-icon/{id}', [
    'uses' => 'CategoryController@updateMenuImageIcon'
]);

/**
 * Products Routes
 */
$router->get('/product/custom-filter', 'ProductController@customFilter');
$router->get('/product/product-rating-fix', 'ProductController@productRatingFix');

$router->get('/product/get-newly-added-products', 'ProductController@getNewlyAddedProducts');
$router->get('/product/filter', 'ProductController@getProductFilterSearch');
$router->get('/product/top-rated', 'ProductController@topRated');
$router->get('/product/trending', 'ProductController@trending');
$router->get('/product/tagged-products/{id}', 'ProductController@getTaggedProduct');
$router->get('/product/get-recommend-products', 'ProductController@getRecommendProducts');
$router->get('/product/details/{id}', 'ProductController@details');
$router->get('/product/get-category-product-filter', 'ProductController@getCategoryProductFilter');
$router->get('/product/get-region', 'ProductController@getRegion');
$router->get('/product/upload-region-image', 'ProductController@uploadRegionImage');
$router->get('/product/inventory/{id}', 'ProductController@inventory');
$router->post('/product/upload-country-image', 'ProductController@uploadCountryImage');
$router->get('/product/get-country-region', 'ProductController@getCountryRegion');
$router->get('/product/get-product-search', 'ProductController@getProductSearch');
$router->get('/product/get-related-products', 'ProductController@getRelatedProducts');
$router->get('/product/get-view-uri', 'ProductController@getViewUri');
$router->get('/product/searcher', 'ProductController@Searcher');

/**
 * Venue Routes
 */
$router->get('/venue/about-social/{id}', 'VenueController@aboutSocial');
$router->get('/venue/brands', 'VenueController@brands');
$router->post('/venue/update/{id}', 'VenueController@update');
$router->get('/venue/get-stores', 'VenueController@getAvailableStores');
$router->get('/venue/about-detail/{venueId}', 'VenueController@aboutDetail');
$router->get('/venue/get-child/{id}', 'VenueController@getChild');
$router->post('/venue/upload-venue-brand-image/{venueId}', 'VenueController@uploadVenueBrandImage');
$router->post('/venue/upload-venue-brand-image-all', 'VenueController@uploadVenueBrandImageAll');
$router->get('/venue/get-domains', 'VenueController@getDomains');
$router->get('/venue/get-venue-list', 'VenueController@getVenueLists');
$router->get('/venue/get-venue-id-by-domain', 'VenueController@getVenueIdByDomain');
$router->get('/venue/near-by', 'VenueController@nearBy');
$router->get('/venue/by-review', 'VenueController@byReview');
$router->get('/venue/list', 'VenueController@list');
$router->get('/venue/country', 'VenueController@country');
$router->get('/venue/payment-type', 'VenueController@paymentType');

/**
 * VenueNearByArea Routes
 */
$router->get('/venue-near-by-area/get', 'VenueNearByAreaController@get');

/**
 * Venue Listing
 */
$router->post('/venue-listing/create', 'VenueListingController@create');
$router->post('/venue-listing/edit/{id}', 'VenueListingController@edit');
$router->get('/venue-listing/list', 'VenueListingController@list');
$router->get('/venue-listing/get/{id}', 'VenueListingController@get');

/**
 * Venue Home Page Order
 */
$router->get('/venue/venue-home-page-order/{id}', 'VenueHomePageOrderController@list');

/**
 * Cart
 */
$router->post('/cart/store', [
    'middleware' => 'auth',
    'uses' => 'CartController@store'
]);

$router->post('/cart/error-report', [
    'middleware' => 'auth',
    'uses' => 'CartController@errorReport'
]);




