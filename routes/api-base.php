<?php

use App\Http\Controllers\SetupController;
use App\Http\Controllers\DashboardController;
use App\Http\Middleware\ClearRequestCacheMiddleware;
use App\Http\Middleware\InstalledStateMiddleware;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;

Route::middleware([
    InstalledStateMiddleware::class,
    SubstituteBindings::class,
    ClearRequestCacheMiddleware::class,
])->group(function () {
    include dirname(__FILE__) . '/api/fields.php';


    Route::get('modules-status/{module}', function ($module) {
        try {
            $modulesService = app()->make(\App\Services\ModulesService::class);


            $moduleData = $modulesService->get($module);


            if (! $moduleData) {
                $all = $modulesService->get();
                if (is_array($all)) {
                    foreach ($all as $key => $m) {
                        if (strtolower($key) === strtolower($module)) {
                            $moduleData = $m;
                            break;
                        }
                        // also match by namespace field if present
                        if (isset($m['namespace']) && strtolower($m['namespace']) === strtolower($module)) {
                            $moduleData = $m;
                            break;
                        }
                    }
                }
            }

            if ($moduleData) {
                return response()->json([
                    'status' => 'success',
                    'data' => [
                        'name' => $moduleData['name'] ?? $module,
                        'alias' => $moduleData['alias'] ?? $module,
                        'active' => $moduleData['enabled'] ?? $moduleData['enabled'] ?? $moduleData['active'] ?? false,
                        'version' => $moduleData['version'] ?? null,
                    ],
                ]);
            }

            return response()->json([
                'status' => 'success',
                'data' => [
                    'name' => $module,
                    'alias' => $module,
                    'active' => false,
                    'version' => null,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unable to check module status',
                'data' => [
                    'name' => $module,
                    'alias' => $module,
                    'active' => false,
                    'version' => null,
                ],
            ], 500);
        }
    });

    Route::middleware([
        'auth:sanctum',
    ])->group(function () {
        include dirname(__FILE__) . '/api/dashboard.php';
        include dirname(__FILE__) . '/api/categories.php';
        include dirname(__FILE__) . '/api/customers.php';
        include dirname(__FILE__) . '/api/transactions.php';
        include dirname(__FILE__) . '/api/modules.php';
        include dirname(__FILE__) . '/api/medias.php';
        include dirname(__FILE__) . '/api/notifications.php';
        include dirname(__FILE__) . '/api/orders.php';
        include dirname(__FILE__) . '/api/procurements.php';
        include dirname(__FILE__) . '/api/products.php';
        include dirname(__FILE__) . '/api/providers.php';
        include dirname(__FILE__) . '/api/registers.php';
        include dirname(__FILE__) . '/api/reset.php';
        include dirname(__FILE__) . '/api/reports.php';
        include dirname(__FILE__) . '/api/settings.php';
        include dirname(__FILE__) . '/api/rewards.php';
        include dirname(__FILE__) . '/api/taxes.php';
        include dirname(__FILE__) . '/api/crud.php';
        include dirname(__FILE__) . '/api/forms.php';
        include dirname(__FILE__) . '/api/units.php';
        include dirname(__FILE__) . '/api/users.php';
    });
});

Route::prefix('store/{store_id}')->group(function () {
    Route::get('modules-status/{module}', function ($store_id, $module) {
        try {
            $modulesService = app()->make(\App\Services\ModulesService::class);
            $moduleData = $modulesService->get($module);

            if (!$moduleData) {
                $all = $modulesService->get();
                if (is_array($all)) {
                    foreach ($all as $key => $m) {
                        if (strtolower($key) === strtolower($module)) {
                            $moduleData = $m;
                            break;
                        }
                        if (isset($m['namespace']) && strtolower($m['namespace']) === strtolower($module)) {
                            $moduleData = $m;
                            break;
                        }
                    }
                }
            }

            if ($moduleData) {
                return response()->json([
                    'status' => 'success',
                    'data' => [
                        'name' => $moduleData['name'] ?? $module,
                        'alias' => $moduleData['alias'] ?? $module,
                        'active' => $moduleData['enabled'] ?? $moduleData['active'] ?? false,
                        'version' => $moduleData['version'] ?? null,
                        'store_id' => (int) $store_id,
                    ],
                ]);
            }

            return response()->json([
                'status' => 'success',
                'data' => [
                    'name' => $module,
                    'alias' => $module,
                    'active' => false,
                    'version' => null,
                    'store_id' => (int) $store_id,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unable to check module status',
                'data' => [
                    'name' => $module,
                    'alias' => $module,
                    'active' => false,
                    'version' => null,
                    'store_id' => (int) $store_id,
                ],
            ], 500);
        }
    });

    // Register store-scoped dashboard API endpoints so frontend can
    // call /api/store/{store_id}/dashboard/...
    Route::middleware([
        'auth:sanctum',
    ])->group(function () {
        Route::get('dashboard/data', [DashboardController::class, 'getCards']);
        Route::get('dashboard/openclosed', [DashboardController::class, 'getCloseOpen']);
        Route::get('dashboard/sold-products', [DashboardController::class, 'soldproduct']);
        Route::get('dashboard/top-stats', [DashboardController::class, 'getTopStats']);
        Route::get('dashboard/best-customers', [DashboardController::class, 'getBestCustomers']);
        Route::get('dashboard/recent-orders', [DashboardController::class, 'getRecentsOrders']);
    });
});

include_once dirname(__FILE__) . '/api/update.php';

Route::prefix('setup')
    ->middleware([
        ClearRequestCacheMiddleware::class,
    ])
    ->group(function () {
        Route::get('check-database', [SetupController::class, 'checkExistingCredentials']);
        Route::post('database', [SetupController::class, 'checkDatabase']);
        Route::get('database', [SetupController::class, 'checkDbConfigDefined']);
        Route::post('configuration', [SetupController::class, 'saveConfiguration']);
    });
