<?php

/**
 * NexoPOS Controller
 *
 * @since  1.0
 **/

namespace App\Http\Controllers;

use App\Classes\Hook;
use App\Classes\Output;
use App\Models\Customer;
use App\Models\DashboardDay;
use App\Models\Order;
use App\Models\Role;
use App\Services\DateService;
use Carbon\Carbon;
use App\Models\OrderProduct;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\DB;


class DashboardController extends Controller
{
    public function __construct(
        protected DateService $dateService
    ) {
        // ...
    }

    public function home()
    {
        return View::make( 'pages.dashboard.home', [
            'title' => __( 'Dashboard' ),
        ] );
    }

    public function getCards($storeId = null)
{
    $todayStarts = $this->dateService->copy()->startOfDay()->toDateTimeString();
    $todayEnds = $this->dateService->copy()->endOfDay()->toDateTimeString();

    // If MultiStore is enabled and a current store is defined, read from the
    // store-scoped dashboard days table (store_{id}_nexopos_dashboard_days)
    try {
        if ($storeId && class_exists('\Modules\NsMultiStore\Models\Store')) {
            $store = \Modules\NsMultiStore\Models\Store::find($storeId);
            if ($store) {
                $report = DB::table('store_' . $store->id . '_nexopos_dashboard_days')
                    ->where('range_starts', '>=', $todayStarts)
                    ->where('range_ends', '<=', $todayEnds)
                    ->first();

                // If no data in store, fall back to global
                if (!$report) {
                    $report = DashboardDay::from($todayStarts)
                        ->to($todayEnds)
                        ->first() ?: [];
                }

                return response()->json($report);
            }
        } elseif ( function_exists('ns') && ns()->store->isMultiStore() && ns()->store->getCurrentStore() ) {
            $store = ns()->store->getCurrentStore();

            $report = DB::table('store_' . $store->id . '_nexopos_dashboard_days')
                ->where('range_starts', '>=', $todayStarts)
                ->where('range_ends', '<=', $todayEnds)
                ->first() ?: [];

            return response()->json($report);
        } elseif ( class_exists('\Modules\NsMultiStore\Models\Store') && \Modules\NsMultiStore\Models\Store::count() > 0 ) {
            // If multistore enabled but no current store set (e.g., on /dashboard), use latest store data
            $store = \Modules\NsMultiStore\Models\Store::latest('id')->first();

            $report = DB::table('store_' . $store->id . '_nexopos_dashboard_days')
                ->where('range_starts', '>=', $todayStarts)
                ->where('range_ends', '<=', $todayEnds)
                ->first();

            // If no data in store, fall back to global
            if (!$report) {
                $report = DashboardDay::from($todayStarts)
                    ->to($todayEnds)
                    ->first() ?: [];
            }

            return response()->json($report);
        }
    } catch ( \Throwable $e ) {
        // Fall back to global dashboard table if anything goes wrong
    }

    $dashboardDay = DashboardDay::from($todayStarts)
        ->to($todayEnds)
        ->first() ?: [];

    return response()->json($dashboardDay);
}


 public function getBestCustomers()
{
   
    $bestCustomers = Customer::orderBy('purchases_amount', 'desc')->limit(5)->get();

    return response()->json($bestCustomers);
}

public function getBestCashiers()
{
    $bestCashiers = Role::namespace('nexopos.store.cashier')->users()->orderBy('total_sales', 'desc')->limit(10)->get();


    return response()->json($bestCashiers);
}


    public function getRecentsOrders($storeId = null)
    {
        // If multistore enabled, use store data
        if ($storeId && class_exists('\Modules\NsMultiStore\Models\Store')) {
            $store = \Modules\NsMultiStore\Models\Store::find($storeId);
            if ($store) {
                $orders = DB::table('store_' . $store->id . '_nexopos_orders')
                    ->join('nexopos_users', 'store_' . $store->id . '_nexopos_orders.author', '=', 'nexopos_users.id')
                    ->select('store_' . $store->id . '_nexopos_orders.*', 'nexopos_users.username as user_name')
                    ->orderBy('store_' . $store->id . '_nexopos_orders.created_at', 'desc')
                    ->limit(10)
                    ->get();
                
                // If no orders in store, fall back to global
                if ($orders->isEmpty()) {
                    $orders = Order::orderBy('created_at', 'desc')->with('user')->limit(10)->get();
                }
                return response()->json($orders);
            }
        } elseif (class_exists('\Modules\NsMultiStore\Models\Store') && \Modules\NsMultiStore\Models\Store::count() > 0) {
            $store = \Modules\NsMultiStore\Models\Store::latest('id')->first();
            $orders = DB::table('store_' . $store->id . '_nexopos_orders')
                ->join('nexopos_users', 'store_' . $store->id . '_nexopos_orders.author', '=', 'nexopos_users.id')
                ->select('store_' . $store->id . '_nexopos_orders.*', 'nexopos_users.username as user_name')
                ->orderBy('store_' . $store->id . '_nexopos_orders.created_at', 'desc')
                ->limit(10)
                ->get();
            
            // If no orders in store, fall back to global
            if ($orders->isEmpty()) {
                $orders = Order::orderBy('created_at', 'desc')->with('user')->limit(10)->get();
            }
        } else {
            $orders = Order::orderBy('created_at', 'desc')->with('user')->limit(10)->get();
        }

        return response()->json($orders);
    }

    // public function getBestCashiers()
    // {
    //     return Role::namespace( 'nexopos.store.cashier' )
    //         ->users()
    //         ->orderBy( 'total_sales', 'desc' )
    //         ->limit( 10 )
    //         ->get();
    // }

    /**
     * Will create a hook that will inject
     * Output object on the footer. Useful to create
     * custom output per page.
     *
     * @param  string $name
     * @return void
     */
    public function hookOutput( $name )
    {
        Hook::addAction( 'ns-dashboard-footer', function ( Output $output ) use ( $name ) {
            Hook::action( $name, $output );
        }, 15 );
    }

    public function getWeekReports()
    {
        $weekMap = [
            0 => [
                'label' => __( 'Sunday' ),
                'value' => 'SU',
            ],
            1 => [
                'label' => __( 'Monday' ),
                'value' => 'MO',
            ],
            2 => [
                'label' => __( 'Tuesday' ),
                'value' => 'TU',
            ],
            3 => [
                'label' => __( 'Wednesday' ),
                'value' => 'WE',
            ],
            4 => [
                'label' => __( 'Thursday' ),
                'value' => 'TH',
            ],
            5 => [
                'label' => __( 'Friday' ),
                'value' => 'FR',
            ],
            6 => [
                'label' => __( 'Saturday' ),
                'value' => 'SA',
            ],
        ];

        $currentWeekStarts = $this->dateService->copy()->startOfWeek();
        $currentWeekEnds = $this->dateService->copy()->endOfWeek();
        $lastWeekStarts = $currentWeekStarts->copy()->subDay()->startOfWeek();
        $lastWeekEnds = $currentWeekStarts->copy()->subDay()->endOfWeek();

        DashboardDay::from( $currentWeekStarts->toDateTimeString() )
            ->to( $currentWeekEnds->toDateTimeString() )
            ->get()
            ->each( function ( $report ) use ( &$weekMap ) {
                if ( ! isset( $weekMap[ Carbon::parse( $report->range_starts )->dayOfWeek ][ 'current' ][ 'entries' ] ) ) {
                    $weekMap[ Carbon::parse( $report->range_starts )->dayOfWeek ][ 'current' ][ 'entries' ] = [];
                }

                $weekMap[ Carbon::parse( $report->range_starts )->dayOfWeek ][ 'current' ][ 'entries' ][] = $report;
            } );

        DashboardDay::from( $lastWeekStarts->toDateTimeString() )
            ->to( $lastWeekEnds->toDateTimeString() )
            ->get()
            ->each( function ( $report ) use ( &$weekMap ) {
                if ( ! isset( $weekMap[ Carbon::parse( $report->range_starts )->dayOfWeek ][ 'previous' ][ 'entries' ] ) ) {
                    $weekMap[ Carbon::parse( $report->range_starts )->dayOfWeek ][ 'previous' ][ 'entries' ] = [];
                }

                $weekMap[ Carbon::parse( $report->range_starts )->dayOfWeek ][ 'previous' ][ 'entries' ][] = $report;
            } );

        return [
            'range_starts' => $lastWeekStarts->toDateTimeString(),
            'range_ends' => $currentWeekEnds->toDateTimeString(),
            'result' => $weekMap,
        ];
    }

    public function soldproduct($storeId = null)
    {
        // If multistore enabled, try store data first
        if ($storeId && class_exists('\Modules\NsMultiStore\Models\Store')) {
            $store = \Modules\NsMultiStore\Models\Store::find($storeId);
            if ($store) {
                $orderProductTable = 'store_' . $store->id . '_nexopos_orders_products';
                
                $regularSoldProducts = DB::table($orderProductTable)->where('status', 'sold')
                    ->where('product_id', '!=', 0)
                    ->selectRaw('SUM(quantity) as total_sold')
                    ->first();
                
                $customSoldProducts = DB::table($orderProductTable)->where('status', 'sold')
                    ->where('product_id', 0)
                    ->selectRaw('SUM(quantity) as total_sold')
                    ->first();
                
                $totalTransactions = DB::table($orderProductTable)->where('status', 'sold')->count();
                
                $totalSales = DB::table($orderProductTable)->where('status', 'sold')
                    ->sum('total_price_with_tax');
                
                // If no data in store (totalTransactions == 0), fall back to global
                if ($totalTransactions == 0) {
                    $orderProductTable = 'nexopos_orders_products';
                    $regularSoldProducts = DB::table($orderProductTable)->where('status', 'sold')
                        ->where('product_id', '!=', 0)
                        ->selectRaw('SUM(quantity) as total_sold')
                        ->first();
                    
                    $customSoldProducts = DB::table($orderProductTable)->where('status', 'sold')
                        ->where('product_id', 0)
                        ->selectRaw('SUM(quantity) as total_sold')
                        ->first();
                    
                    $totalTransactions = DB::table($orderProductTable)->where('status', 'sold')->count();
                    
                    $totalSales = DB::table($orderProductTable)->where('status', 'sold')
                        ->sum('total_price_with_tax');
                }
            } else {
                // Fallback to global if store not found
                $orderProductTable = 'nexopos_orders_products';
                $regularSoldProducts = DB::table($orderProductTable)->where('status', 'sold')
                    ->where('product_id', '!=', 0)
                    ->selectRaw('SUM(quantity) as total_sold')
                    ->first();
                
                $customSoldProducts = DB::table($orderProductTable)->where('status', 'sold')
                    ->where('product_id', 0)
                    ->selectRaw('SUM(quantity) as total_sold')
                    ->first();
                
                $totalTransactions = DB::table($orderProductTable)->where('status', 'sold')->count();
                
                $totalSales = DB::table($orderProductTable)->where('status', 'sold')
                    ->sum('total_price_with_tax');
            }
        } elseif (class_exists('\Modules\NsMultiStore\Models\Store') && \Modules\NsMultiStore\Models\Store::count() > 0) {
            $store = \Modules\NsMultiStore\Models\Store::latest('id')->first();
            $orderProductTable = 'store_' . $store->id . '_nexopos_orders_products';
            
            $regularSoldProducts = DB::table($orderProductTable)->where('status', 'sold')
                ->where('product_id', '!=', 0)
                ->selectRaw('SUM(quantity) as total_sold')
                ->first();
            
            $customSoldProducts = DB::table($orderProductTable)->where('status', 'sold')
                ->where('product_id', 0)
                ->selectRaw('SUM(quantity) as total_sold')
                ->first();
            
            $totalTransactions = DB::table($orderProductTable)->where('status', 'sold')->count();
            
            $totalSales = DB::table($orderProductTable)->where('status', 'sold')
                ->sum('total_price_with_tax');
            
            // If no data in store (totalTransactions == 0), fall back to global
            if ($totalTransactions == 0) {
                $orderProductTable = 'nexopos_orders_products';
                $regularSoldProducts = DB::table($orderProductTable)->where('status', 'sold')
                    ->where('product_id', '!=', 0)
                    ->selectRaw('SUM(quantity) as total_sold')
                    ->first();
                
                $customSoldProducts = DB::table($orderProductTable)->where('status', 'sold')
                    ->where('product_id', 0)
                    ->selectRaw('SUM(quantity) as total_sold')
                    ->first();
                
                $totalTransactions = DB::table($orderProductTable)->where('status', 'sold')->count();
                
                $totalSales = DB::table($orderProductTable)->where('status', 'sold')
                    ->sum('total_price_with_tax');
            }
        } else {
            $orderProductTable = 'nexopos_orders_products';
            $regularSoldProducts = DB::table($orderProductTable)->where('status', 'sold')
                ->where('product_id', '!=', 0)
                ->selectRaw('SUM(quantity) as total_sold')
                ->first();
            
            $customSoldProducts = DB::table($orderProductTable)->where('status', 'sold')
                ->where('product_id', 0)
                ->selectRaw('SUM(quantity) as total_sold')
                ->first();
            
            $totalTransactions = DB::table($orderProductTable)->where('status', 'sold')->count();
            
            $totalSales = DB::table($orderProductTable)->where('status', 'sold')
                ->sum('total_price_with_tax');
        }
        
        $salesPerTransaction = $totalTransactions ? $totalSales / $totalTransactions : 0;
        
        $totalProductsSold = DB::table($orderProductTable)->where('status', 'sold')->sum('quantity');
        
        $productPerTransaction = $totalTransactions ? $totalProductsSold / $totalTransactions : 0;
        
        // Cek jika tidak ada produk yang terjual
        if (!$regularSoldProducts && !$customSoldProducts) {
            return response()->json(['message' => 'No products sold'], 404);
        }
        
        // Hitung total seluruh produk yang terjual
        $totalSold = ($regularSoldProducts->total_sold ?? 0) + ($customSoldProducts->total_sold ?? 0);
        
        // Kembalikan hasil dalam bentuk JSON
        return response()->json([
            'total_sold' => $totalSold,
            'regular_sold' => $regularSoldProducts->total_sold ?? 0,
            'custom_sold' => $customSoldProducts->total_sold ?? 0,
            'total_transactions' => $totalTransactions,
            'sales_per_transaction' => $salesPerTransaction,
            'total_products_sold' => $totalProductsSold,
            'product_per_transaction' => $productPerTransaction,
        ]);
    }
    
    
    public function getTopStats($storeId = null)
    {
        // If multistore enabled, use store data
        if ($storeId && class_exists('\Modules\NsMultiStore\Models\Store')) {
            $store = \Modules\NsMultiStore\Models\Store::find($storeId);
            if ($store) {
                $ordersTable = 'store_' . $store->id . '_nexopos_orders';
                $taxesTable = 'store_' . $store->id . '_nexopos_orders_taxes';
                $procurementsTable = 'store_' . $store->id . '_nexopos_procurements';

                // Check if store tables have data, else fallback to global
                $top_sales = DB::table($ordersTable)->max('total') ?: DB::table('nexopos_orders')->max('total');
                $top_taxes = DB::table($taxesTable)->max('tax_value') ?: DB::table('nexopos_orders_taxes')->max('tax_value');
                $top_incomes = $top_sales; // Biasanya sama dengan Top Sales
                $top_expenses = DB::table($procurementsTable)->max('value') ?: DB::table('nexopos_procurements')->max('value');
            } else {
                // Fallback to global
                $ordersTable = 'nexopos_orders';
                $taxesTable = 'nexopos_orders_taxes';
                $procurementsTable = 'nexopos_procurements';

                $top_sales = DB::table($ordersTable)->max('total');
                $top_taxes = DB::table($taxesTable)->max('tax_value');
                $top_incomes = $top_sales; // Biasanya sama dengan Top Sales
                $top_expenses = DB::table($procurementsTable)->max('value');
            }
        } elseif (class_exists('\Modules\NsMultiStore\Models\Store') && \Modules\NsMultiStore\Models\Store::count() > 0) {
            $store = \Modules\NsMultiStore\Models\Store::latest('id')->first();
            $ordersTable = 'store_' . $store->id . '_nexopos_orders';
            $taxesTable = 'store_' . $store->id . '_nexopos_orders_taxes';
            $procurementsTable = 'store_' . $store->id . '_nexopos_procurements';

            // Check if store tables have data, else fallback to global
            $top_sales = DB::table($ordersTable)->max('total') ?: DB::table('nexopos_orders')->max('total');
            $top_taxes = DB::table($taxesTable)->max('tax_value') ?: DB::table('nexopos_orders_taxes')->max('tax_value');
            $top_incomes = $top_sales; // Biasanya sama dengan Top Sales
            $top_expenses = DB::table($procurementsTable)->max('value') ?: DB::table('nexopos_procurements')->max('value');
        } else {
            $ordersTable = 'nexopos_orders';
            $taxesTable = 'nexopos_orders_taxes';
            $procurementsTable = 'nexopos_procurements';

            $top_sales = DB::table($ordersTable)->max('total');
            $top_taxes = DB::table($taxesTable)->max('tax_value');
            $top_incomes = $top_sales; // Biasanya sama dengan Top Sales
            $top_expenses = DB::table($procurementsTable)->max('value');
        }

    return response()->json([
        'top_sales' => $top_sales ?? 0,
        'top_taxes' => $top_taxes ?? 0,
        'top_incomes' => $top_incomes ?? 0,
        'top_expences' => $top_expenses ?? 0, // sesuaikan nama dengan frontend
    ]);
}


    public function getCloseOpen($storeId = null)
    {
        $todayStarts = $this->dateService->copy()->startOfDay()->toDateTimeString();
        $todayEnds = $this->dateService->copy()->endOfDay()->toDateTimeString();

        // If multistore enabled, use store data
        if ($storeId && class_exists('\Modules\NsMultiStore\Models\Store')) {
            $store = \Modules\NsMultiStore\Models\Store::find($storeId);
            if ($store) {
                $registersHistoryTable = 'store_' . $store->id . '_nexopos_registers_history';

                // Check if store table has data, else fallback to global
                $openOrders = DB::table($registersHistoryTable)->whereBetween('created_at', [$todayStarts, $todayEnds])->where('action', 'register-opening')->sum('value') ?: DB::table('nexopos_registers_history')->whereBetween('created_at', [$todayStarts, $todayEnds])->where('action', 'register-opening')->sum('value');
                $closedOrders = DB::table($registersHistoryTable)->whereBetween('created_at', [$todayStarts, $todayEnds])->where('action', 'register-closing')->sum('value') ?: DB::table('nexopos_registers_history')->whereBetween('created_at', [$todayStarts, $todayEnds])->where('action', 'register-closing')->sum('value');
            } else {
                // Fallback to global
                $registersHistoryTable = 'nexopos_registers_history';

                $openOrders = DB::table($registersHistoryTable)->whereBetween('created_at', [$todayStarts, $todayEnds])->where('action', 'register-opening')->sum('value');
                $closedOrders = DB::table($registersHistoryTable)->whereBetween('created_at', [$todayStarts, $todayEnds])->where('action', 'register-closing')->sum('value');
            }
        } elseif (class_exists('\Modules\NsMultiStore\Models\Store') && \Modules\NsMultiStore\Models\Store::count() > 0) {
            $store = \Modules\NsMultiStore\Models\Store::latest('id')->first();
            $registersHistoryTable = 'store_' . $store->id . '_nexopos_registers_history';

            // Check if store table has data, else fallback to global
            $openOrders = DB::table($registersHistoryTable)->whereBetween('created_at', [$todayStarts, $todayEnds])->where('action', 'register-opening')->sum('value') ?: DB::table('nexopos_registers_history')->whereBetween('created_at', [$todayStarts, $todayEnds])->where('action', 'register-opening')->sum('value');
            $closedOrders = DB::table($registersHistoryTable)->whereBetween('created_at', [$todayStarts, $todayEnds])->where('action', 'register-closing')->sum('value') ?: DB::table('nexopos_registers_history')->whereBetween('created_at', [$todayStarts, $todayEnds])->where('action', 'register-closing')->sum('value');
        } else {
            $registersHistoryTable = 'nexopos_registers_history';

            $openOrders = DB::table($registersHistoryTable)->whereBetween('created_at', [$todayStarts, $todayEnds])->where('action', 'register-opening')->sum('value');
            $closedOrders = DB::table($registersHistoryTable)->whereBetween('created_at', [$todayStarts, $todayEnds])->where('action', 'register-closing')->sum('value');
        }
        return response()->json([
            'open_orders' => $openOrders,
            'closed_orders' => $closedOrders,
        ]);

    }
    
}
