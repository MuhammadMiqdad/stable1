<?php

/**
 * NexoPOS Controller
 *
 * @since  1.0
 **/

namespace App\Http\Controllers\Dashboard;
use Illuminate\Support\Facades\DB;
use App\Crud\CouponCrud;
use App\Crud\CouponOrderHistoryCrud;
use App\Crud\CustomerAccountCrud;
use App\Crud\CustomerCouponCrud;
use App\Crud\CustomerCouponHistoryCrud;
use App\Crud\CustomerCrud;
use App\Crud\CustomerOrderCrud;
use App\Crud\CustomerRewardCrud;
use App\Exceptions\NotFoundException;
use App\Http\Controllers\DashboardController;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\CustomerCoupon;
use App\Models\CustomerReward;
use App\Models\Order;
use App\Services\CustomerService;
use App\Services\DateService;
use App\Services\OrdersService;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use \Carbon\Carbon;

class CustomersController extends DashboardController
{
    public function __construct(
        protected CustomerService $customerService,
        protected OrdersService $ordersService,
        protected DateService $dateService
    ) {
        // ...
    }

    public function createCustomer()
    {
        return CustomerCrud::form();
    }

    /**
     * Shows the list of available customers under a CRUD
     * list
     *
     * @param void
     * @return backend vue
     */
    public function listCustomers()
    {
        return CustomerCrud::table();
    }

    /**
     * Retreive few customers ordered by
     * their recent activity
     *
     * @return Collection
     */
    public function getRecentlyActive()
    {
        return $this->customerService->getRecentlyActive( 10 );
    }

    /**
     * get list of avialable customers
     *
     * @return json response
     */
    public function get( $customer_id = null )
    {
        $customer = Customer::with( [
            'group',
            'billing',
            'shipping',
        ] )->find( $customer_id );

        if ( $customer_id !== null ) {
            if ( $customer instanceof Customer ) {
                return $customer;
            }

            throw new NotFoundException( __( 'The requested customer cannot be found.' ) );
        }

        return $this->customerService->get();
    }

    /**
     * delete a customer
     *
     * @param int customer id
     * @return json
     */
    public function delete( $id )
    {
        return $this->customerService->delete( $id );
    }

    /**
     * create a customer using the provided
     * form request
     *
     * @param Request
     * @return json
     *
     * @todo implement security validation
     */
    public function post(Request $request)
    {
        $customerData = $request->except('address');
        $addressData = $request->only('address');
    
        if ((!isset($customerData['username']) || empty($customerData['username'])) &&
            isset($customerData['email']) && !empty($customerData['email'])) {
            $customerData['username'] = $customerData['email'];
        }
        if (empty($customerData['password'])) {
            $customerData['password'] = Hash::make(Str::random(32));
        } else {
            $customerData['password'] = Hash::make($customerData['password']);
        }
    
        $customer = Customer::create($customerData);
    
        if (!empty($addressData['address'])) {
            $customer->addresses()->create([
                'name' => 'Alamat Utama',
                'address_1' => $addressData['address'],
            ]);
        }
        
        DB::table('nexopos_users_roles_relations')->insert([
            'user_id' => $customer->id,
            'role_id' => 5,
        ]);
        
        return response()->json(['success' => true, 'data' => $customer]);
    }

    /**
     * edit a customer using provided
     * form request
     *
     * @param Request form data
     * @return json
     *
     * @todo implement a request for the validation
     */
    public function put( $customer_id, Request $request )
    {
        $data = $request->only( [
            'first_name', 'last_name', 'username', 'password', 'description', 
            'gender', 'phone', 'email', 'pobox', 'group_id', 'address',
            'credit_limit_amount', 'birth_date',
        ] );

        
        if ( ( ! isset($data['username']) || empty( $data['username'] ) ) && isset($data['email']) && ! empty( $data['email'] ) ) {

            $data['username'] = $data['email'];
        }

        return $this->customerService->update( $customer_id, $data );
    }

    /**
     * Get specific customers order
     *
     * @param Customer entity
     * @return json
     */
    public function getOrders( $id )
    {
        return $this->customerService->get( $id )
            ->orders()
            ->orderBy( 'created_at', 'desc' )
            ->get()
            ->map( function ( Order $order ) {
                $order->human_status = match ( $order->payment_status ) {
                    Order::PAYMENT_HOLD => __( 'Hold' ),
                    Order::PAYMENT_PAID => __( 'Paid' ),
                    Order::PAYMENT_PARTIALLY => __( 'Partially Paid' ),
                    Order::PAYMENT_REFUNDED => __( 'Refunded' ),
                    Order::PAYMENT_UNPAID => __( 'Unpaid' ),
                    Order::PAYMENT_PARTIALLY_REFUNDED => __( 'Partially Refunded' ),
                    Order::PAYMENT_VOID => __( 'Void' ),
                    default => $order->payment_status,
                };

                $order->human_delivery_status = $this->ordersService->getDeliveryStatus( $order->delivery_status );

                return $order;
            } );
    }

    /**
     * Renders a form for editing a customer
     *
     * @return string
     */
    public function editCustomer( Customer $customer )
    {
        return CustomerCrud::form( $customer );
    }

    /**
     * get the address informations saved
     * under a specific customer id
     *
     * @param int customer id
     * @return array
     */
    public function getAddresses( $id )
    {
        return $this->customerService->getCustomerAddresses( $id );
    }

    /**
     * Deletes a customer using his email
     *
     * @param  string $email
     * @return array
     */
    public function deleteUsingEmail( $email )
    {
        return $this->customerService->deleteUsingEmail( $email );
    }

    public function listCoupons()
    {
        return CouponCrud::table();
    }

    public function createCoupon()
    {
        return View::make( 'pages.dashboard.coupons.create', [
            'title' => __( 'Create Coupon' ),
            'description' => __( 'helps you creating a coupon.' ),
            'src' => ns()->url( '/api/crud/ns.coupons/form-config' ),
            'returnUrl' => ns()->url( '/dashboard/customers/coupons' ),
            'submitMethod' => 'POST',
            'submitUrl' => ns()->url( '/api/crud/ns.coupons' ),
        ] );
    }

    public function editCoupon( Coupon $coupon )
    {
        return View::make( 'pages.dashboard.coupons.create', [
            'title' => __( 'Edit Coupon' ),
            'description' => __( 'Editing an existing coupon.' ),
            'src' => ns()->url( '/api/crud/ns.coupons/form-config/' . $coupon->id ),
            'returnUrl' => ns()->url( '/dashboard/customers/coupons' ),
            'submitMethod' => 'PUT',
            'submitUrl' => ns()->url( '/api/crud/ns.coupons/' . $coupon->id ),
        ] );
    }

    public function searchCustomer( Request $request )
    {
        $search = $request->input( 'search' );

        return $this->customerService->search( $search );
    }

    public function accountTransaction( Customer $customer, Request $request )
    {
        $validation = Validator::make( $request->all(), [
            'operation' => 'required',
            'amount' => 'required|integer',
        ] );

        if ( $validation->fails() ) {
            throw new Exception( __( 'Invalid Request.' ) );
        }

        return $this->customerService->saveTransaction(
            customer: $customer,
            operation: $request->input( 'operation' ),
            amount: $request->input( 'amount' ),
            description: $request->input( 'description' ),
            details: [
                'author' => Auth::id(),
            ]
        );
    }

    public function getGroup( Customer $customer )
    {
        return $customer->group;
    }

    public function getCustomersOrders( Customer $customer )
    {
        return CustomerOrderCrud::table( [
            'src' => ns()->url( '/api/crud/ns.customers-orders' ),
            'queryParams' => [
                'customer_id' => $customer->id,
            ],
        ] );
    }

    /**
     * Returns a crud component table that lists
     * all customer rewards
     *
     * @return string
     */
    public function getCustomersRewards( Customer $customer )
    {
        return CustomerRewardCrud::table( [
            'queryParams' => [
                'customer_id' => $customer->id,
            ],
        ] );
    }

    /**
     * Will render a formf or editing
     * a customer reward
     *
     * @return string
     */
    public function editCustomerReward( Customer $customer, CustomerReward $reward )
    {
        return CustomerRewardCrud::form( $reward, [
            'returnUrl' => ns()->route( 'ns.dashboard.customers-rewards-list', [ 'customer' => $customer->id ] ),
            'queryParams' => [
                'customer_id' => $customer->id,
            ],
        ] );
    }

    /**
     * Will render the customer coupon table
     *
     * @return string
     */
    public function getCustomersCoupons( Customer $customer )
    {
        return CustomerCouponCrud::table(
            title: sprintf( __( '%s Coupons' ), $customer->name ),
            queryParams: [
                'customer_id' => $customer->id,
            ],
        );
    }

    /**
     * Returns allt he customer coupons
     *
     * @return array
     */
    public function getCustomerCoupons( Customer $customer )
    {
        return $customer->coupons()->with( 'coupon' )->get();
    }

    /**
     * Loads specific customer coupon and return
     * as an array
     *
     * @param  string       $code
     * @return array|string
     */
    public function loadCoupons( Request $request, $code )
    {
        return $this->customerService->loadCoupon( $code, $request->input( 'customer_id' ) );
    }

    /**
     * Displays the customer account history
     *
     * @return string
     */
    public function getCustomerAccountHistory( Customer $customer )
    {
        return CustomerAccountCrud::table( [
            'queryParams' => [
                'customer_id' => $customer->id,
            ],
            'createUrl' => ns()->url( '/dashboard/customers/' . $customer->id . '/account-history/create' ),
            'description' => sprintf(
                __( 'Displays the customer account history for %s' ),
                $customer->first_name . ' ' . $customer->last_name
            ),
            'title' => sprintf(
                __( 'Account History : %s' ),
                $customer->first_name . ' ' . $customer->last_name
            ),
        ] );
    }

    /**
     * Will render a form to create a customer account history
     *
     * @return View
     */
    public function createCustomerAccountHistory( Customer $customer )
    {
        return CustomerAccountCrud::form( null, [
            'queryParams' => [
                'customer_id' => $customer->id,
            ],
            'returnUrl' => ns()->url( '/dashboard/customers/' . $customer->id . '/account-history' ),
            'submitUrl' => ns()->url( '/api/customers/' . $customer->id . '/crud/account-history' ),
            'description' => sprintf(
                __( 'Displays the customer account history for %s' ),
                $customer->name
            ),
            'title' => sprintf(
                __( 'Account History : %s' ),
                $customer->name
            ),
        ] );
    }

    public function recordAccountHistory( Customer $customer, Request $request )
    {
        return $this->customerService->saveTransaction(
            customer: $customer,
            operation: $request->input( 'general.operation' ),
            amount: $request->input( 'general.amount' ),
            description: $request->input( 'general.description' ),
            details: [
                'author' => Auth::id(),
            ]
        );
    }

    /**
     * Will render a form for editing
     * a generated coupon
     *
     * @return View
     */
    public function editGeneratedCoupon( CustomerCoupon $coupon )
    {
        return CustomerCouponCrud::form( $coupon );
    }

    /**
     * Will list all coupons generated
     * for the available customer
     *
     * @return View
     */
    public function listGeneratedCoupons()
    {
        return CustomerCouponCrud::table();
    }

    /**
     * Will return the customer rewards
     *
     * @return array<CustomerReward> $customerRewards
     */
    public function getCustomerRewards( Customer $customer )
    {
        return $customer->rewards()->paginate( 20 );
    }

    /**
     * Will return the customer account history
     *
     * @return array
     */
    public function getAccountHistory( Customer $customer )
    {
        return $customer
            ->account_history()
            ->orderBy( 'created_at', 'desc' )
            ->paginate( 20 );
    }

    public function couponHistory( Coupon $coupon )
    {
        return CouponOrderHistoryCrud::table( [
            'queryParams' => [
                'coupon_id' => $coupon->id,
            ],
        ] );
    }


    public function getCustomerDashboardData()
    {
        // Ambil semua data pelanggan
        $customers = $this->customerService->get();
    
        // Hitung data agregat untuk kartu statistik dari semua pelanggan
        $dashboardStats = [
            'pembelian' => $customers->sum('purchases_amount'),
            'terhutang' => $customers->sum('owed_amount'),
            'jumlah_dompet' => $customers->sum('account_amount'),
            'batas_kredit' => $customers->sum('credit_limit_amount'),
        ];
    
        // Kembalikan daftar pelanggan dan data statistik dalam satu response
        return response()->json([
            'customers' => $customers,
            'stats' => $dashboardStats,
        ]);
    }

    public function listCustomerCouponHistory( Customer $customer, CustomerCoupon $customerCoupon )
    {
        return CustomerCouponHistoryCrud::table(
            title: sprintf( __( '%s Coupon History' ), $customer->name ),
            queryParams: [
                'customer_id' => $customer->id,
                'customer_coupon_id' => $customerCoupon->id,
            ]
        );
    }

    public function getFormConfig($id = null)
{
    $customerCrud = new CustomerCrud();
    $customer = $id ? Customer::find($id) : null;

   
    $formConfig = $customerCrud->getForm($customer);

   
    return response()->json($formConfig);
}

public function getCouponFormStructure(Coupon $coupon = null)
{
    $couponCrud = new CouponCrud(); 
    $formStructure = $couponCrud->getForm($coupon);
    
    return response()->json($formStructure);
}

public function getSimpleCouponForm()
    {
        $formStructure = [
            'main' => [
                'name'  => 'name',
                'label' => 'Name',
                'type'  => 'text',
                'description' => 'Nama untuk kupon ini.',
            ],
            'tabs' => [
                'general' => [
                    'label' => 'General',
                    'fields' => [
                        [
                            'name' => 'code',
                            'label' => 'Coupon Code',
                            'type' => 'text',
                            'description' => 'Kode unik untuk kupon.',
                        ],
                        [
                            'name' => 'type',
                            'label' => 'Type',
                            'type' => 'select',
                            'options' => [
                                ['value' => '', 'label' => 'Pilih salah satu'],
                                ['value' => 'percentage_discount', 'label' => 'Percentage Discount'],
                                ['value' => 'flat_discount', 'label' => 'Flat Discount'],
                            ],
                            'description' => 'Pilih jenis diskon.',
                        ],
                        [
                            'name' => 'discount_value',
                            'label' => 'Discount Value',
                            'type' => 'number',
                            'description' => 'Masukkan nilai diskon.',
                        ],
                        [
                            'name' => 'minimum_cart_value',
                            'label' => 'Minimum Cart Value',
                            'type' => 'number',
                            'description' => 'Nilai minimal keranjang.',
                        ],
                        [
                            'name' => 'maximum_cart_value',
                            'label' => 'Maximum Cart Value',
                            'type' => 'number',
                            'description' => 'Nilai maksimal keranjang.',
                        ],
                        [
                            'name' => 'limit_usage',
                            'label' => 'Limit Usage',
                            'type' => 'number',
                            'description' => 'Berapa kali kupon bisa digunakan.',
                        ],
                    ],
                ],
            ],
        ];

        return response()->json($formStructure);
    }
    public function storeCoupon(Request $request)
    {
        // Validasi tetap sama
        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|unique:nexopos_coupons,code',
            'type' => 'required|string',
            'discount_value' => 'required|numeric|min:0',
            'minimum_cart_value' => 'nullable|numeric',
            'maximum_cart_value' => 'nullable|numeric',
            'limit_usage' => 'nullable|integer',
        ]);
    
        // Tambahkan data otomatis
        $validatedData['author'] = Auth::id();
        $validatedData['valid_until'] = Carbon::now()->addMonths(1); 
        
        // PERBAIKAN 1: Format datetime yang benar untuk jam
        $validatedData['valid_hours_start'] = Carbon::today()->startOfDay(); // Menjadi YYYY-MM-DD 00:00:00
        $validatedData['valid_hours_end'] = Carbon::today()->endOfDay();     // Menjadi YYYY-MM-DD 23:59:59
    
        try {
            // PERBAIKAN 2: Tidak perlu mengubah 'type' menjadi 'discount_type'
            // Kita langsung menyimpan ke kolom 'type' yang ada di database.
            // Logika if(isset(...)) dihapus karena tidak lagi diperlukan.
    
            $coupon = Coupon::create($validatedData);
            
            return response()->json([
                'status'  => 'success',
                'message' => __('Kupon berhasil dibuat.'),
                'data'    => $coupon,
            ], 201);
        } catch (Exception $e) {
            // Jika masih error, ini akan mencatat pesan error yang lebih detail
            \Log::error('Error saat menyimpan kupon: ' . $e->getMessage());
            return response()->json(['status'  => 'error', 'message' => 'Terjadi kesalahan internal: ' . $e->getMessage()], 500);
        }
    }

    public function getCoupons()
{
    return \App\Models\Coupon::latest()->get();
}
    
public function updateCoupon(Request $request, $id) 
{
  
    $coupon = Coupon::findOrFail($id);

    $validatedData = $request->validate([
        'name' => 'required|string|max:255',
        'code' => 'required|string|unique:nexopos_coupons,code,' . $coupon->id,
        'type' => 'required|string',
        'discount_value' => 'required|numeric|min:0',
    ]);

    $coupon->update($validatedData);

    return response()->json([
        'status'  => 'success',
        'message' => __('Kupon berhasil diperbarui.'),
        'data'    => $coupon,
    ]);
}
public function destroyCoupon($id)
{
    // Cari kupon secara manual, akan error 404 jika tidak ketemu
    $coupon = Coupon::findOrFail($id); 

    DB::beginTransaction();
    try {
        // Gunakan instance kupon yang sudah kita temukan
        $coupon->delete(); 
        DB::commit();

        return response()->json([
            'status'  => 'success',
            'message' => __('Kupon berhasil dihapus.'),
        ], 200);
    } catch (Exception $e) {
        DB::rollBack();
        return response()->json(['status'  => 'error', 'message' => 'Gagal menghapus kupon.'], 500);
    }
}

public function getCouponFormManual(Coupon $coupon = null)
    {
        $formStructure = [
            'main' => [
                'name'  => 'name',
                'label' => 'Nama Kupon',
                'type'  => 'text',
                'value' => $coupon->name ?? '',
                'description' => 'Berikan nama untuk kupon ini.',
            ],
            'tabs' => [
                'general' => [
                    'label' => 'General',
                    'fields' => [
                        [
                            'name' => 'code',
                            'label' => 'Kode Kupon',
                            'type' => 'text',
                            'value' => $coupon->code ?? '',
                            'description' => 'Kode unik untuk kupon.',
                        ],
                        [
                            'name' => 'type',
                            'label' => 'Tipe Diskon',
                            'type' => 'select',
                            'value' => $coupon->type ?? 'percentage_discount',
                            'options' => [
                                ['value' => 'percentage_discount', 'label' => 'Diskon Persentase'],
                                ['value' => 'flat_discount', 'label' => 'Diskon Tetap (Flat)'],
                            ],
                            'description' => 'Pilih jenis diskon.',
                        ],
                        [
                            'name' => 'discount_value',
                            'label' => 'Nilai Diskon',
                            'type' => 'number',
                            'value' => $coupon->discount_value ?? '',
                            'description' => 'Masukkan angka (contoh: 10 atau 10000).',
                        ],
                        // Menambahkan kembali field tanggal & jam untuk mode edit
                        [
                            'name' => 'valid_until',
                            'label' => 'Berlaku Hingga',
                            'type' => 'date',
                            'value' => $coupon ? Carbon::parse($coupon->valid_until)->toDateString() : '',
                            'description' => 'Tanggal kadaluarsa kupon.',
                        ],
                        [
                            'name' => 'valid_hours_start',
                            'label' => 'Jam Berlaku Mulai',
                            'type' => 'time',
                            'value' => $coupon ? Carbon::parse($coupon->valid_hours_start)->toTimeString() : '',
                            'description' => 'Jam mulai kupon berlaku setiap hari.',
                        ],
                        [
                            'name' => 'valid_hours_end',
                            'label' => 'Jam Berlaku Selesai',
                            'type' => 'time',
                            'value' => $coupon ? Carbon::parse($coupon->valid_hours_end)->toTimeString() : '',
                            'description' => 'Jam selesai kupon berlaku setiap hari.',
                        ],
                    ],
                ],
            ],
        ];

        return response()->json($formStructure);
    }



}
