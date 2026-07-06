<?php

use App\Events\BeforeStartApiRouteEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Dashboard\OrdersController;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Dashboard\ProductsController;
use App\Http\Controllers\Dashboard\CustomersController;
use App\Http\Controllers\Dashboard\TaxesController;
/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/
Route::middleware( 'auth:sanctum' )->get( '/user', function ( Request $request ) {
    
    $user = Auth::user();

   
    if (!$user) {
        return response()->json(['message' => 'Unauthenticated.'], 401);
    }

    return response()->json([
        'id' => $user->id,
        'username' => $user->username,
    ]);
});

Route::get('dashboard/data', [DashboardController::class, 'getCards']); 
Route::get('dashboard/best-customerss', [DashboardController::class, 'getBestCustomers']);
Route::get('dashboard/best-cashierss', [DashboardController::class, 'getBestCashiers']);
Route::get('/dashboard/recent-orderss', [DashboardController::class, 'getRecentsOrders']);
Route::get('dashboard/sold-products', [DashboardController::class, 'soldproduct']);
Route::get('dashboard/top-stats', [DashboardController::class, 'getTopStats']);
Route::get( 'products/stock-view', [ ProductsController::class, 'getProductsForStockView' ] );
Route::get('dashboard/orderss', [OrdersController::class, 'getorderss']);
Route::get('customers-dashboard', [ CustomersController::class, 'getCustomerDashboardData' ]);
Route::get('products/form-config/{id?}', [ ProductsController::class, 'getFormConfig' ]);
Route::post('simple-products', [ ProductsController::class, 'saveProductFromSimpleForm' ]);
Route::put('simple-products/{product}', [ ProductsController::class, 'updateProductFromSimpleForm' ]);
Route::get('customers/form-config/{id?}', [ CustomersController::class, 'getFormConfig' ]);
Route::get('taxes/form/{tax?}', [TaxesController::class, 'getFormStructure'])->name('taxes.form-structure');
// Route::get('coupons/form/{coupon?}', [CustomersController::class, 'getCouponFormStructure']);
Route::get('coupons/form-manual/{coupon?}', [App\Http\Controllers\Dashboard\CustomersController::class, 'getCouponFormManual']);
Route::post('coupons', [CustomersController::class, 'storeCoupon']);
Route::get('coupons/form-simple', [App\Http\Controllers\Dashboard\CustomersController::class, 'getSimpleCouponForm']);
Route::get('couponsss', [CustomersController::class, 'getCoupons']);
Route::put('coupons/{coupon}', [CustomersController::class, 'updateCoupon']);     
Route::delete('coupons/{coupon}', [CustomersController::class, 'destroyCoupon']);
Route::get( 'taxess', [ TaxesController::class, 'get' ] );
Route::post('products/{id}/toggle-status', [ProductsController::class, 'updateStatus']);
Route::post('direct-update-product/{id}', [ ProductsController::class, 'updateProductDirectly' ]);
Route::get ('dashboard/openclosed', [DashboardController::class, 'getCloseOpen']);

$domain = pathinfo( env( 'APP_URL' ) ); 

/**
 * If something has to happen
 * before the web routes are saved
 * this will be performmed here.
 */
BeforeStartApiRouteEvent::dispatch();

/**
 * By default, wildcard is disabled
 * on the system. In order to enable it, the user
 * will have to follow these instructions https://my.nexopos.com/en/documentation/wildcards
 */
if ( env( 'NS_WILDCARD_ENABLED' ) ) {
    /**
     * The defined route should only be applicable
     * to the main domain.
     */
    $domainString = ( $domain[ 'filename' ] ?: 'localhost' ) . ( isset( $domain[ 'extension' ] ) ? '.' . $domain[ 'extension' ] : '' );

    Route::domain( $domainString )->group( function () {
        include dirname( __FILE__ ) . DIRECTORY_SEPARATOR . 'api-base.php';
    } );
} else {
    include dirname( __FILE__ ) . DIRECTORY_SEPARATOR . 'api-base.php';
}
