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
    return 'Welcome ' . getAppConfig('name'); // $router->app->version();
});

$router->get('/hello', function () use ($router) {
    return 'hello world!';
});

$router->get('/config-keys', 'AuthController@configKeys');

$router->get('/view-check', function () {
    return view('welcome');
});

$router->get('/test', function (Request $request) use ($router) {
    $obj = new \stdClass();
    $obj->title = 'test';
    $obj->uri = $request->path();
    return response()->json($obj);
});

$router->post('/gallery/store', 'GalleryController@store');


$router->get('/door-dash/estimation', 'DoorDashController@estimation');
/**
 * Auth Routes
 */
$router->get('/auth/create-tax', 'AuthController@createTax');
$router->post('/auth/login', 'AuthController@login');
$router->post('/auth/logout', [
    'middleware' => 'auth',
    'uses' => 'AuthController@logout',
    'as' => 'logout'
]);
$router->post('/auth/deactivate', [
    'middleware' => 'auth',
    'uses' => 'AuthController@deactivate',
    'as' => 'logout'
]);
$router->post('/asset-file/upload', [
    'uses' => 'AssetFileController@upload',
    'as' => 'asset-file.upload'
]);
$router->post('/auth/register', 'AuthController@register');
// $router->get('/auth/get-user', 'AuthController@getUser');

$router->get('/auth/get-user', [
    'middleware' => 'auth',
    'uses' => 'AuthController@getUser',
    'as' => 'get-user'
]);

$router->get('/auth/forgot-password', 'AuthController@forgotPassword');
$router->post('/auth/recover-password/{otp}', 'AuthController@recoverPassword');
$router->post('/auth/change-password/', [
    'middleware' => 'auth',
    'uses' => 'AuthController@changePassword',
    'as' => 'change-password'
]);
$router->get('/venue/venue-home-page-order/{venueId}', 'VenueHomePageOrderController@list');
$router->get('/venue-event/list', 'VenueEventController@list');

$router->post('venue-email-subscriber/create', 'VenueEmailSubscriberController@create');
/**
 * User Routes
 */
$router->post('/user/edit', [
    'middleware' => 'auth',
    'uses' => 'UserController@edit',
    'as' => 'user-edit'
]);
$router->get('/user/recent-search', [
    // 'middleware' => 'auth',
    'uses' => 'UserController@recentSearch',
    'as' => 'recent-search'
]);

$router->post('/user/post-filter-preference', 'UserController@postFilterPreference');
$router->get('/user/get-filter-preference', 'UserController@getFilterPreference');
/**
 * Category Routes
 */
$router->get('/category/menu', [
    'middleware' => 'responseCacheMiddleware',
    'uses' => 'CategoryController@getCategoryMenu',
    'as' => 'category-menu'
]);
$router->get('/category/slug', [
    'uses' => 'CategoryController@getCategorySlug',
    'as' => 'category-slug'
]);

$router->get('/category/update-slug', [
    'uses' => 'CategoryController@updateSlug',
    'as' => 'category-update-slug'
]);

$router->get('/category/menu/v1', [
    'middleware' => 'responseCacheMiddleware',
    'uses' => 'CategoryController@getCategoryMenu',
    'as' => 'category-menu-v1'
]);
$router->get('/category/v1', [
    'middleware' => 'responseCacheMiddleware',
    'uses' => 'CategoryController@getCategoryOnly',
    'as' => 'category-only-v1'
]);

$router->get('/category/list/{id}', 'CategoryController@getCategory');
$router->get('/category/child-list/{id}', 'CategoryController@getChildsCategory');
/**
 * Venue Routes
 */
$router->get('/venue/nearby', 'VenueController@getNearBy');
$router->get('/venue/get-stores', 'VenueController@getAvailableStores');
$router->get('/venue/detail/{id}', 'VenueController@detail');
$router->get('/venue/get-country', 'VenueController@getCountry');
$router->get('/venue/by-type', 'VenueController@byType');
$router->post('/venue/enquiry', 'VenueController@enquiry');
$router->get('/venue/about/{venueId}', 'VenueController@about');
$router->get('/venue/get-slot/{id}/{type}', 'VenueController@getSlot');
$router->get('/venue/store-list', 'VenueController@getStoreLists');
$router->get('/venue/city-by-state', 'VenueController@cityByState');
$router->get('/venue/about-detail/{venueId}', 'VenueController@aboutDetail');
$router->post('/venue/share/{venueId}', 'VenueController@share');
/**
 * VenueCheckin Routes
 */
$router->post('/venue-checkin/create/{venueId}', [
    'middleware' => 'auth',
    'uses' => 'VenueCheckinController@create',
    'as' => 'venue-checkin-create'
]);

$router->get('/venue-checkin/list/{venueId}', 'VenueCheckinController@list');
$router->get('/venue-checkin/images/{venueId}', 'VenueCheckinController@images');

/**
 * Product Routes
 */
$router->get('/product/create-xml', 'ProductController@createXML');

$router->get('/product/fix-format-sku', 'ProductController@fixFormatSku');

$router->get('/product/keywords', 'ProductController@keywords');
$router->get('/product/filter', 'ProductController@getProductFilterSearch');
$router->get('/product/filter/v1', 'ProductController@getProductFilterSearch');
$router->get('/product/get-brand-product-filter/v1', 'ProductController@getBrandProductFilter');
$router->get('/product/get-category-product-filter/v1', 'ProductController@getCategoryProductFilter');
$router->get('/product/get-country-product-filter/v1', 'ProductController@getCountryProductFilter');
$router->get('/product/get-region-product-filter/v1', 'ProductController@getRegionProductFilter');
$router->get('/product/get-size-product-filter/v1', 'ProductController@getSizeProductFilter');
$router->get('/product/get-food-pairing-product-filter/v1', 'ProductController@getFoodPairingProductFilter');

$router->get('/product/tagged-products/v1/{id}', 'ProductController@getTaggedProduct');
$router->get('/product/top-rated', 'ProductController@getTopRatedProducts');
$router->get('/product/trending', 'ProductController@getTrendingProducts');
$router->get('/product/get-product-detail-for-cart/{id}', 'ProductController@getProductDetailForCart');
$router->get('/product/get-product-search/', 'ProductController@getProductSearch');
$router->get('/product/get-recommend-products', 'ProductController@getRecommendProducts');
$router->get('/product/get-recommend-product-details', 'ProductController@getRecommendProductDetails');
$router->get('/product/get-product-image', 'ProductController@getProductImages');
$router->get('/product/get-newly-added-products', 'ProductController@getNewlyAddedProducts');
$router->get('/product/get-newly-added-products/v1', 'ProductController@getNewlyAddedProducts');
$router->get('/product/set-favourite/{id}', [
    'middleware' => 'auth',
    'uses' => 'ProductController@setFavorite',
    'as' => 'set-favourite'
]);
$router->get('/product/favourite-list', [
    'middleware' => 'auth',
    'uses' => 'ProductController@favoriteList',
    'as' => 'favourite-list'
]);
$router->get('/product/kegs', 'ProductController@getKegs');
/**
 * CheckIn Routes
 */
$router->post('/checkin/store', [
    'middleware' => 'auth',
    'uses' => 'CheckinController@store',
    'as' => 'checkin-store'
]);
$router->get('/checkin/mine', [
    'middleware' => 'auth',
    'uses' => 'CheckinController@mine',
    'as' => 'checkin-store'
]);
$router->get('/checkin/by-product', [
    // 'middleware' => 'auth',
    'uses' => 'CheckinController@byProduct',
    'as' => 'by-product'
]);
$router->get('/checkin/friend', [
    'middleware' => 'auth',
    'uses' => 'CheckinController@friend',
    'as' => 'checkin-friend'
]);
$router->get('/checkin/nearby', [
    // 'middleware' => 'auth',
    'uses' => 'CheckinController@nearby',
    'as' => 'checkin-nearby'
]);
$router->get('/checkin/venue', [
    // 'middleware' => 'auth',
    'uses' => 'CheckinController@venue',
    'as' => 'checkin-venue'
]);
$router->post('/checkin/update/{id}', [
    'middleware' => 'auth',
    'uses' => 'CheckinController@update',
    'as' => 'checkin-update'
]);
$router->get('/checkin/delete', [
    'middleware' => 'auth',
    'uses' => 'CheckinController@delete',
    'as' => 'checkin-delete'
]);
$router->get('/checkin/list/{id}', [
    'uses' => 'CheckinController@list',
    'as' => 'checkin-list'
]);

$router->get('checkin/get-comments/{checkInId}', 'CheckinController@getComments');

// $router->get('/checkin/review-list', 'CheckinController@reviewList');

/**
 * Cart Routes
 */
$router->get('/cart/count', 'CartsController@getCartCount');
$router->post('/cart/store', [
    'middleware' => 'auth',
    'uses' => 'CartsController@store',
    'as' => 'cart-store'
]);
$router->get('/cart/get-carts', [
    'middleware' => 'auth',
    'uses' => 'CartsController@getCarts'
]);

$router->get('/cart/get-tax-and-service', 'CartsController@getTaskAndService');
/**
 * Orders Routes
 */
$router->get('/order/status/{id}', [
    'middleware' => 'auth',
    'uses' => 'OrderController@status',
    'as' => 'order-status'
]);
$router->get('/order/list', [
    'middleware' => 'auth',
    'uses' => 'OrderController@list',
    'as' => 'order-list'
]);
$router->get('/order/list-items/{id}', [
    'middleware' => 'auth',
    'uses' => 'OrderController@listItems',
    'as' => 'order-list-items'
]);

$router->get('/order/gift-order-list-items/{id}', [
    'middleware' => 'auth',
    'uses' => 'OrderController@giftOrderListItems',
    'as' => 'gift-order-list-items'
]);

/**
 * Banner Setting Routes
 */
$router->get('/banner-setting/list', 'BannerSettingController@list');
$router->get('/banner-setting/list-by-group-id', 'BannerSettingController@listByGroupId');

/**
 * Keg Request Routes
 */
$router->post('/keg-request/create', 'KegRequestController@create');
$router->get('/keg-request/formats', 'KegRequestController@formats');

/**
 * Cards Routes
 */
$router->get('/cards/list', 'CardsController@list');
$router->get('/cards/details/{id}', 'CardsController@details');
$router->get('/cards/history/', 'CardsController@history');

$router->get('/cards/redeem/{code}', [
    'middleware' => 'auth',
    'uses' => 'CardsController@redeem',
    'as' => 'card-redeem'
]);
$router->post('/cards/cart-store/', 'CardsController@cartStore');

$router->post('/cards/payments', [
    'middleware' => 'auth',
    'uses' => 'CardsController@cartPayments',
    'as' => 'card-card-payments'
]);

// $router->get('/cards/payments/', 'CardsController@cartPayments');
$router->post('/cards/image-upload/', 'CardsController@imageUpload');
/**
 * *Need To Migrate below APIS later
 */

$router->post('barcodesearch', 'Api\ProductController@barcodesearch');
$router->post('getflavourprofile', 'Api\UserController@getflavourprofile');
$router->post('nearbyvenue', 'Api\VenueController@nearbyvenue'); // Pending
$router->post('venuedetail', 'Api\VenueController@venuedetail');
$router->post('/updateaddress', 'Api\UserController@updateaddress');
$router->post('getinterestedevents', 'Api\EventController@getinterestedevents');
$router->post('venuenotification', 'Api\VenueController@venuenotification');
$router->post('getusernotification', 'Api\NotificationController@getusernotification');
$router->post('setnotificationread', 'Api\NotificationController@setNotificationRead');
$router->post('checkorderdetails', 'Api\OrderController@checkorderdetails');
$router->post('venueproductname', 'Api\VenueController@venueproductname');
$router->post('likedislikecheckin', 'Api\CheckinController@likedislikecheckin');
$router->post('commentcheckin', 'Api\CommentController@commentcheckin');
$router->post('commentreply', 'Api\CommentController@commentreply');
$router->post('likediscommentcheckin', 'Api\CheckinController@likediscommentcheckin');
$router->post('likedisreplycheckin', 'Api\CheckinController@likedisreplycheckin');
$router->post('editcomment', 'Api\CommentController@editcomment');
$router->post('deletecomment', 'Api\CommentController@deletecomment');
$router->post('editreply', 'Api\CommentController@editreply');
$router->post('deletereply', 'Api\CommentController@deletereply');

/**
 * Stripe Route
 */
$router->post('stripeapkpayment', [
    'middleware' => 'auth',
    'uses' => 'Api\StripeController@stripe_apk_payment',
    'as' => 'stripe-payment'
]);

/**
 * Friend Routes
 */
$router->get('/friend/list', 'FriendController@list');

$router->get('/friend/pending-request', 'FriendController@pendingRequest');
$router->get('/friend/sent-request', 'FriendController@sentRequest');
$router->get('/friend/send-request/{friendId}', 'FriendController@sendRequest');
$router->get('/friend/accept-request/{id}', 'FriendController@acceptRequest');
$router->get('/friend/reject-request/{id}', 'FriendController@rejectRequest');
$router->get('/friend/user-search', 'FriendController@userSearch');
$router->get('/friend/remove/{id}', 'FriendController@remove');
/**
 * Group Routes
 */
$router->get('/group/list', 'GroupController@list');
$router->post('/group/create', 'GroupController@create');
$router->post('/group/add-member', 'GroupController@addMember');
$router->post('/group/leave', 'GroupController@leave');
$router->post('/group/edit/{id}', 'GroupController@edit');
$router->get('/group/delete/{id}', 'GroupController@delete');
$router->post('/group/mark-admin/', 'GroupController@markAdmin');

$router->post('/hl/verify', 'HeartLandController@verify');
$router->post('/hl/authorize', 'HeartLandController@authorizeP');
$router->post('/hl/capture', 'HeartLandController@capture');
$router->post('/hl/refund', 'HeartLandController@refund');
$router->post('/hl/reverse', 'HeartLandController@reverse');
$router->post('/hl/void', 'HeartLandController@void');
$router->post('/hl/charge', 'HeartLandController@charge');


$router->post('/hltc/customer', 'HeartLandTestCasesController@customer');

$router->post('/hltc/tc1', 'HeartLandTestCasesController@tc1');
$router->post('/hltc/tc2', 'HeartLandTestCasesController@tc2');
$router->post('/hltc/tc3', 'HeartLandTestCasesController@tc3');
$router->post('/hltc/tc4', 'HeartLandTestCasesController@tc4');
$router->post('/hltc/tc5', 'HeartLandTestCasesController@tc5');
$router->post('/hltc/tc6', 'HeartLandTestCasesController@tc6');
$router->post('/hltc/tc7', 'HeartLandTestCasesController@tc7');
$router->post('/hltc/tc8', 'HeartLandTestCasesController@tc8');
$router->post('/hltc/tc9', 'HeartLandTestCasesController@tc9');
$router->post('/hltc/tc10', 'HeartLandTestCasesController@tc10');
$router->post('/hltc/tc11', 'HeartLandTestCasesController@tc11');
$router->post('/hltc/tc12', 'HeartLandTestCasesController@tc12');
$router->post('/hltc/tc13', 'HeartLandTestCasesController@tc13');

$router->post('/hltc/tc14', 'HeartLandTestCasesController@tc14');
$router->post('/hltc/tc15', 'HeartLandTestCasesController@tc15');
$router->post('/hltc/tc16', 'HeartLandTestCasesController@tc16');

$router->post('/hltc/tc34', 'HeartLandTestCasesController@tc34');
$router->post('/hltc/tc35', 'HeartLandTestCasesController@tc35');

// $router->get('/hl/authorize', 'SampleHeartLandController@actionAuthorize');

/**
 * Coupon
 */
$router->post('/coupon/validate-coupon', [
    'middleware' => 'auth',
    'uses' => 'CouponController@validateCoupon',
    'as' => 'coupon-validate'
]);

$router->post('/food/edit/{id}', [
    'uses' => 'FoodController@edit',
    'as' => 'food-edit'
]);

$router->post('/food/upload-food-icon', [
    'uses' => 'FoodController@uploadFoodIcon',
    'as' => 'food-upload-food-icon'
]);

$router->post('/country/edit/{id}', [
    'uses' => 'CountryController@edit',
    'as' => 'country-edit'
]);

$router->post('/contact-us', [
    'uses' => 'ContactController@store',
    'as' => 'contact-us'
]);

$router->get('/venue-page/get/{name}/{venueId}', 'VenuePageController@get');
$router->get('/venue-page/get-html/{name}/{venueId}', 'VenuePageController@getHtml');

$router->get('/xml-json', 'XMLParserController@xmlJson');

$router->get('venue-product-group/detail/{id}', 'VenueProductGroupController@detail');
$router->get('venue-product-group/get/{id}', 'VenueProductGroupController@get');


$router->get('venue-popup/list', 'VenuePopupController@list');



$router->group(['namespace' => '\Rap2hpoutre\LaravelLogViewer'], function () use ($router) {
    $router->get('logs', 'LogViewerController@index');
});

$router->post('/elavon/transaction-token', 'ElavonController@transactionToken');
$router->post('/elavon/get-token', 'ElavonController@getToken');
$router->post('/elavon/complete', 'ElavonController@complete');
$router->post('/elavon/void', 'ElavonController@void');
$router->post('/elavon/refund', 'ElavonController@refund');
$router->post('/elavon/update-auth', 'ElavonController@updateAmount');

$router->post('/elavon/tc1001', 'ElavonTestCasesController@tc1001');
$router->get('/elavon/tc1002', 'ElavonTestCasesController@tc1002');
$router->get('/elavon/tc1003', 'ElavonTestCasesController@tc1003');
$router->get('/elavon/tc1004', 'ElavonTestCasesController@tc1004');
$router->get('/elavon/tc1005', 'ElavonTestCasesController@tc1005');
$router->get('/elavon/tc1006', 'ElavonTestCasesController@tc1006');
$router->get('/elavon/tc1007', 'ElavonTestCasesController@tc1007');
$router->get('/elavon/tc1008', 'ElavonTestCasesController@tc1008');
$router->get('/elavon/tc1009', 'ElavonTestCasesController@tc1009');
$router->get('/elavon/tc1010', 'ElavonTestCasesController@tc1010');
$router->post('/elavon/tc1011', 'ElavonTestCasesController@tc1011');
$router->post('/elavon/complete', 'ElavonTestCasesController@complete');
$router->post('/elavon/ccdelete', 'ElavonTestCasesController@ccdelete');
$router->post('/elavon/ccsale', 'ElavonTestCasesController@ccsale');
$router->post('/elavon/refund', 'ElavonTestCasesController@refund');
