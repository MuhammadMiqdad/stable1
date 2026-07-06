# Draft Bab 4 - Implementasi dan Pembahasan

## 4.1 Implementasi Sistem

Pada bagian ini dijelaskan implementasi sistem yang dibangun dalam proyek magang, khususnya pada modul-modul utama yang mendukung proses bisnis aplikasi. Pembahasan difokuskan pada bagaimana setiap fitur diimplementasikan, baik dari sisi tampilan maupun logika backend yang menjalankannya. Dengan demikian, uraian ini menunjukkan keterkaitan antara antarmuka pengguna dan proses kerja sistem secara nyata.

## 4.1.1 Implementasi Modul POS

Modul POS merupakan bagian utama dari sistem penjualan karena menjadi antarmuka utama bagi pengguna untuk melakukan transaksi secara cepat dan real time. Pada sisi tampilan, modul ini diimplementasikan melalui view [resources/views/pages/dashboard/orders/pos.blade.php](resources/views/pages/dashboard/orders/pos.blade.php) yang memuat komponen Vue `ns-pos`. Tampilan ini menyediakan area transaksi yang terdiri dari daftar produk, keranjang belanja, informasi pelanggan, metode pembayaran, dan tombol aksi seperti hold order, cancel order, serta print receipt. Selain itu, halaman POS juga menampilkan loading screen saat aplikasi sedang mempersiapkan data, sehingga pengalaman pengguna menjadi lebih rapi dan profesional.

Secara fungsional, modul POS memungkinkan pengguna untuk melakukan pencarian produk, menambahkan item ke keranjang, memilih jenis order, menentukan pelanggan, dan menyelesaikan pembayaran. Fitur keyboard shortcut juga disediakan untuk mempercepat operasi, seperti pembayaran, membuat pelanggan, menyimpan order, dan membuka mode fullscreen. Hal ini menunjukkan bahwa implementasi modul POS tidak hanya fokus pada fungsi transaksi, tetapi juga pada efisiensi kerja kasir.

Dari sisi backend, implementasi modul POS dikelola oleh controller [app/Http/Controllers/Dashboard/OrdersController.php](app/Http/Controllers/Dashboard/OrdersController.php). Method `showPOS()` bertugas menyiapkan data yang dibutuhkan oleh tampilan POS, seperti opsi konfigurasi, jenis order yang aktif, tipe pembayaran, serta URL endpoint yang digunakan oleh frontend. Data tersebut diproses lalu dikirimkan ke view untuk di-render ke antarmuka pengguna.

Contoh source code backend yang digunakan untuk menampilkan halaman POS adalah sebagai berikut:

```php
public function showPOS()
{
    Hook::addAction(
        'ns-dashboard-footer',
        fn( Output $output ) => $output->addView( 'pages.dashboard.orders.footer' )
    );

    return View::make( 'pages.dashboard.orders.pos', [
        'title' => sprintf( __( 'POS' ), ns()->option->get( 'ns_store_name', 'NexoPOS' ) ),
        'orderTypes' => collect( $this->ordersService->getTypeOptions() )
            ->filter( function ( $type, $label ) {
                return in_array( $label, ns()->option->get( 'ns_pos_order_types' ) ?: [] );
            } ),
        'options' => Hook::filter( 'ns-pos-options', [
            'ns_pos_printing_document' => ns()->option->get( 'ns_pos_printing_document', 'receipt' ),
            'ns_orders_allow_partial' => ns()->option->get( 'ns_orders_allow_partial', 'no' ),
            'ns_orders_allow_unpaid' => ns()->option->get( 'ns_orders_allow_unpaid', 'no' ),
        ] ),
        'paymentTypes' => $this->paymentTypes,
    ] );
}
```

Penjelasan: kode di atas menunjukkan bahwa method `showPOS()` berfungsi sebagai penghubung antara backend dan tampilan POS. Controller mengambil konfigurasi sistem dari aplikasi, menggabungkan data seperti tipe order dan metode pembayaran, lalu mengirimkannya ke view agar halaman POS dapat ditampilkan dengan fitur yang sesuai.

Selain itu, proses transaksi POS juga diproses melalui service [app/Services/OrdersService.php](app/Services/OrdersService.php). Service ini menangani pembuatan order, validasi pembayaran, penghitungan stok, penyimpanan produk ke order, serta pencatatan pembayaran. Implementasi ini memisahkan logika bisnis dari controller sehingga controller hanya bertugas menerima request dan meneruskannya ke service yang sesuai.

Contoh source code backend untuk pembuatan order adalah sebagai berikut:

```php
public function create( $fields, ?Order $order = null )
{
    $isNew = ! $order instanceof Order;

    $customer = $this->__customerIsDefined( $fields );
    $fields['products'] = $this->__buildOrderProducts( $fields['products'] );

    extract( $this->__checkOrderPayments( $fields, $order, $customer ) );
    $this->__checkAttachedCoupons( $fields );

    if ( in_array( $paymentStatus, [ 'paid', 'partially_paid', 'unpaid' ] ) ) {
        $fields['products'] = $this->__checkProductStock( $fields['products'], $order );
    }

    $order = $this->__initOrder( $fields, $paymentStatus, $order, $payments );

    $this->__saveOrderPayments( $order, $payments, $customer );
    $this->__saveOrderProducts( $order, $fields['products'] );

    return [
        'status' => 'success',
        'message' => $isNew ? __( 'The order has been placed.' ) : __( 'The order has been updated' ),
        'data' => compact( 'order' ),
    ];
}
```

Penjelasan: kode ini menggambarkan alur pembuatan order secara lengkap. Sistem pertama-tama memeriksa pelanggan dan produk yang dibeli, lalu memastikan pembayaran dan stok sudah valid sebelum data order disimpan ke database. Tahap ini penting agar transaksi yang terjadi tidak menyalahi aturan bisnis yang berlaku.

Secara keseluruhan, modul POS dapat dikatakan telah diimplementasikan secara lengkap karena mencakup proses transaksi, validasi data, integrasi pembayaran, dan pengelolaan stok secara terintegrasi.

## 4.1.2 Implementasi Modul Orders (Order List & Payment Type)

Modul Orders berfungsi sebagai pusat pengelolaan data transaksi yang telah dibuat. Pada sisi tampilan, modul ini menyediakan daftar order yang ditampilkan melalui antarmuka CRUD, sehingga pengguna dapat melihat status order, pelanggan, total pembayaran, dan informasi lain yang terkait. Halaman order list ini diimplementasikan melalui view [resources/views/pages/dashboard/orders/list.blade.php](resources/views/pages/dashboard/orders/list.blade.php) yang memanfaatkan komponen CRUD generik sehingga tampilan menjadi konsisten dengan modul lain di dashboard.

Selain daftar order, modul ini juga menyediakan fitur pembayaran yang menampilkan transaksi pembayaran per order, termasuk pembuatan bukti pembayaran atau receipt. Fitur ini sangat penting karena memberikan bukti transaksi yang valid bagi pelanggan maupun admin. Hal ini terlihat pada template receipt yang ada di direktori [resources/views/pages/dashboard/orders/templates](resources/views/pages/dashboard/orders/templates).

Dari sisi backend, controller [app/Http/Controllers/Dashboard/OrdersController.php](app/Http/Controllers/Dashboard/OrdersController.php) menyediakan beberapa endpoint penting untuk menangani data order. Method `listOrders()` memanggil `OrderCrud::table()` untuk menampilkan daftar order secara dinamis. Sementara itu, method `getOrderPaymentReceipt()` digunakan untuk menyiapkan data pembayaran serta merender tampilan bukti pembayaran sesuai order yang dipilih.

Contoh source code backend untuk menampilkan daftar order adalah sebagai berikut:

```php
public function listOrders()
{
    Hook::addAction(
        'ns-crud-footer',
        fn( Output $output ) => $output
            ->addView( 'pages.dashboard.orders.footer' )
    );

    return OrderCrud::table();
}
```

Penjelasan: method `listOrders()` digunakan untuk menampilkan daftar pesanan melalui antarmuka CRUD. Kode ini memanggil `OrderCrud::table()` sehingga tampilan daftar order dibuat secara otomatis dan konsisten dengan modul lain di sistem.

Sedangkan untuk pembuatan receipt pembayaran, controller memuat relasi order dan mengirimkan data ke view template sebagai berikut:

```php
public function getOrderPaymentReceipt( OrderPayment $orderPayment, Request $request )
{
    $order = $orderPayment->order;
    $order->load( 'customer' );
    $order->load( 'products' );
    $order->load( 'shipping_address' );
    $order->load( 'billing_address' );
    $order->load( 'user' );

    $orderPayment->load( 'order' );

    return View::make( 'pages.dashboard.orders.templates.payment-receipt', [
        'payment' => $orderPayment,
        'order' => $order,
        'paymentTypes' => collect( $this->paymentTypes )->mapWithKeys( function ( $payment ) {
            return [ $payment['identifier'] => $payment['label'] ];
        } ),
    ] );
}
```

Penjelasan: kode ini digunakan untuk menyiapkan data pembayaran sebelum tampilan receipt dibuat. Controller mengambil data pelanggan, produk, alamat, dan pengguna yang terkait dengan order, lalu mengirimkannya ke template receipt agar bukti pembayaran bisa ditampilkan secara lengkap.

Pada sisi service, [app/Services/OrdersService.php](app/Services/OrdersService.php) menangani logika transaksi pembayaran. Pada saat order dibuat, service akan memeriksa apakah pembayaran sesuai dengan total belanja, kemudian menyimpan data pembayaran ke tabel order payment. Hal ini menunjukkan bahwa modul orders tidak hanya menampilkan data, tetapi juga menjaga integritas transaksi secara otomatis.

Contoh source code backend untuk penyimpanan pembayaran adalah sebagai berikut:

```php
$this->__checkOrderPayments( $fields, $order, $customer );
$this->__saveOrderPayments( $order, $payments, $customer );
```

Untuk memperjelas alur bisnisnya, terdapat dua method penting yang bekerja pada tahap pembayaran. Method `makeOrderSinglePayment()` berfungsi untuk memproses satu pembayaran yang dilakukan terhadap order tertentu. Method ini akan memeriksa apakah order sudah lunas, apakah register kas yang dipakai masih terbuka, serta apakah pembayaran yang dilakukan sesuai dengan aturan instalmen apabila fitur instalmen aktif. Setelah semua pemeriksaan berhasil, sistem akan menyimpan data pembayaran dan memanggil `refreshOrder()` untuk memperbarui status order berdasarkan total pembayaran yang masuk.

```php
public function makeOrderSinglePayment( $payment, Order $order )
{
    if ( $order->payment_status === Order::PAYMENT_PAID ) {
        throw new NotAllowedException( __( 'Unable to proceed as the order is already paid.' ) );
    }

    $orderPayment = $this->__saveOrderSinglePayment( $payment, $order );
    $orderPayment->order_id = $order->id;
    $orderPayment->save();

    $this->refreshOrder( $order );
}
```

Sementara itu, method `__saveOrderSinglePayment()` bertugas mengakomodasi data pembayaran menjadi objek `OrderPayment` yang siap disimpan. Method ini mengambil nilai pembayaran, mengonversi ke format numerik yang konsisten, dan menetapkan penulis/pembuat transaksi. Dengan pembagian tugas seperti ini, aturan validasi diletakkan pada lapisan service, sedangkan controller cukup memanggil method yang sesuai. Hal ini memperlihatkan bahwa arsitektur aplikasi tidak sekadar memfasilitasi tampilan, tetapi juga mengatur alur bisnis secara terukur dan aman.

Dari sisi arsitektur, pemisahan antara controller dan service membuat sistem lebih mudah dikembangkan, karena perubahan aturan bisnis terkait pembayaran tidak perlu mengubah tampilan secara langsung.

## 4.1.3 Implementasi Modul Customer (Customer List, Group, Reward, Coupon)

Modul Customer digunakan untuk mengelola data pelanggan yang terdaftar dalam sistem. Pada sisi tampilan, modul ini menampilkan daftar pelanggan yang dapat diakses melalui antarmuka CRUD. Halaman ini diimplementasikan pada view [resources/views/pages/dashboard/customers/list.blade.php](resources/views/pages/dashboard/customers/list.blade.php), sedangkan halaman pembuatan pelanggan berada pada [resources/views/pages/dashboard/customers/create.blade.php](resources/views/pages/dashboard/customers/create.blade.php). Tampilan ini memudahkan pengguna untuk melihat identitas pelanggan, alamat, grup pelanggan, serta riwayat transaksi yang terkait.

Selain fitur daftar pelanggan, sistem juga mendukung pengelolaan grup pelanggan, reward, dan coupon. Hal ini menunjukkan bahwa modul customer tidak hanya berfungsi sebagai data identitas, tetapi juga menjadi elemen penting dalam strategi pemasaran dan loyalitas pelanggan. Dengan fitur ini, admin dapat mengelompokkan pelanggan berdasarkan karakter tertentu, memberikan reward, dan menghubungkan promo tertentu pada pelanggan.

Konsep ini diwujudkan secara nyata melalui service [app/Services/CustomerService.php](app/Services/CustomerService.php). Ketika order berhasil dibayar, sistem dapat menghitung reward pelanggan melalui method `computeReward()`. Method ini memeriksa grup pelanggan, mengambil aturan reward yang terkait, lalu menambahkan poin berdasarkan total belanja. Jika jumlah poin sudah memenuhi target reward, sistem akan mengeluarkan coupon yang sudah terhubung ke reward tersebut.

```php
public function computeReward( Order $order )
{
    $order->load( 'customer.group.reward' );

    if ( ! $order->customer->group instanceof CustomerGroup ) {
        return;
    }

    $reward = $order->customer->group->reward;

    if ( $reward instanceof RewardSystem ) {
        $points = 0;
        $reward->rules->each( function ( $rule ) use ( $order, &$points ) {
            if ( $order->total >= $rule->from && $order->total <= $rule->to ) {
                $points += (float) $rule->reward;
            }
        } );

        $currentReward->points += $points;
        $currentReward->save();
    }
}
```

Selain reward, sistem juga mengatur coupon secara lebih terperinci melalui method `loadCoupon()` dan `checkCouponExistence()`. Method pertama memeriksa apakah coupon yang diminta valid untuk pelanggan tertentu, termasuk keterkaitan dengan customer-specific coupon maupun group-specific coupon. Method kedua menguji apakah coupon masih aktif, belum kadaluarsa, dan belum melewati batas pemakaian. Dengan mekanisme ini, sistem tidak hanya mengandalkan data promo secara statis, tetapi juga memastikan bahwa coupon hanya bisa digunakan sesuai aturan yang berlaku.

Secara konseptual, modul customer dalam aplikasi ini memiliki dua fungsi sekaligus: pertama, menyimpan data identitas pelanggan; kedua, mengintegrasikan pelanggan ke dalam sistem loyalitas yang menautkan data grup, poin reward, dan coupon. Karena itu, modul ini bukan sekadar modul CRUD, melainkan bagian penting dari strategi bisnis yang berorientasi pada retensi pelanggan.

Dari sisi backend, controller [app/Http/Controllers/Dashboard/CustomersController.php](app/Http/Controllers/Dashboard/CustomersController.php) menangani request untuk menampilkan, membuat, mengubah, dan menghapus data pelanggan. Method `listCustomers()` mengembalikan data pelanggan melalui CRUD, sedangkan method `post()` dan `put()` digunakan untuk menyimpan dan memperbarui data pelanggan. Controller ini juga menangani pengambilan data order pelanggan melalui method `getOrders()` dan data alamat pelanggan melalui method lain yang tersedia.

Contoh source code backend untuk pembuatan pelanggan adalah sebagai berikut:

```php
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

    return response()->json(['success' => true, 'data' => $customer]);
}
```

Penjelasan: kode ini menunjukkan proses pembuatan pelanggan dari input request. Sistem memeriksa apakah username dan password sudah tersedia, kemudian mengubah password menjadi hash sebelum disimpan ke database. Jika ada data alamat, alamat tersebut juga akan disimpan ke tabel alamat pelanggan secara otomatis.

Logika bisnis yang lebih terstruktur ditempatkan di service [app/Services/CustomerService.php](app/Services/CustomerService.php). Service ini bertanggung jawab untuk mengambil data pelanggan, mencari pelanggan, menghapus pelanggan, serta melakukan update data. Method `get()` digunakan untuk mengambil data pelanggan dari database, sedangkan `create()` dan `update()` menangani proses penyimpanan data pelanggan dengan validasi sederhana dan pengelolaan alamat.

Sebagai contoh, potongan source code berikut menunjukkan bagaimana service membuat objek pelanggan dan menyimpan data alamat secara terpisah:

```php
$customer = new Customer;

foreach ( $fields as $field => $value ) {
    if ( $field !== 'address' ) {
        $customer->$field = $value;
    }
}

$customer->author = Auth::id();
$customer->save();
```

Penjelasan: kode ini memperlihatkan bahwa service tidak langsung menyimpan semua data mentah begitu saja, melainkan menyusun objek pelanggan terlebih dahulu, lalu menetapkan author yang melakukan perubahan, dan menyimpannya ke database. Jika data alamat disertakan, proses tersebut juga dipisahkan agar struktur data lebih rapi dan mudah dikelola.

Contoh source code backend untuk update pelanggan adalah sebagai berikut:

```php
public function update( int $id, array $fields ): array
{
    $customer = Customer::find( $id );

    if ( ! $customer instanceof Customer ) {
        throw new NotFoundException( __( 'Unable to find the customer using the provided ID.' ) );
    }

    $this->precheckCustomers( $fields, $id );

    foreach ( $fields as $field => $value ) {
        if ( $field !== 'address' ) {
            $customer->$field = $value;
        }
    }

    $customer->author = Auth::id();
    $customer->update();

    return [
        'status' => 'success',
        'message' => __( 'The customer has been updated.' ),
    ];
}
```

Penjelasan: kode ini memperlihatkan proses pembaruan data pelanggan. Sistem terlebih dahulu memastikan pelanggan yang akan diubah memang ada, lalu memeriksa apakah data yang dimasukkan valid sebelum menyimpan perubahan. Hal ini penting untuk mencegah data pelanggan duplikat atau tidak konsisten.

Endpoint API yang terkait dengan modul customer didefinisikan di [routes/api/customers.php](routes/api/customers.php). Route-route tersebut mencakup operasi create, read, update, delete, pencarian pelanggan, serta pengambilan riwayat transaksi dan data coupon/reward pelanggan. Hal ini memperlihatkan bahwa modul customer telah dibangun dengan pendekatan API-first sehingga data dapat digunakan oleh berbagai antarmuka secara konsisten.

## 4.1.4 Implementasi Modul Inventory (Product, Category, Unit, Stock Adjustment)

Modul Inventory merupakan bagian penting dalam sistem karena berhubungan langsung dengan ketersediaan barang, pengelolaan stok, dan validitas data produk. Pada sisi tampilan, modul ini menyediakan halaman untuk mengelola produk, kategori, unit, dan penyesuaian stok. Form produk diimplementasikan melalui view [resources/views/pages/dashboard/products/create.blade.php](resources/views/pages/dashboard/products/create.blade.php), sedangkan halaman penyesuaian stok terdapat di [resources/views/pages/dashboard/products/stock-adjustment.blade.php](resources/views/pages/dashboard/products/stock-adjustment.blade.php). Tampilan ini memungkinkan admin untuk mengisi data produk, memilih kategori, menetapkan unit penjualan, dan melakukan perubahan stok secara manual apabila terjadi penambahan, pengurangan, kerusakan, atau kehilangan barang.

Implementasi modul inventory juga memperhatikan struktur data produk yang cukup kompleks. Produk dapat berupa produk sederhana maupun produk variatif, sehingga sistem harus mampu menangani beberapa variasi SKU, barcode, unit, dan harga. Hal ini menjadikan modul inventory sebagai salah satu modul yang paling kompleks di dalam aplikasi.

Dari sisi backend, controller [app/Http/Controllers/Dashboard/ProductsController.php](app/Http/Controllers/Dashboard/ProductsController.php) menangani request untuk menyimpan produk, memperbarui produk, menghapus produk, serta melakukan penyesuaian stok. Method `saveProduct()` digunakan untuk menyimpan data produk dari form input, sedangkan `createAdjustment()` digunakan untuk mengolah perubahan stok berdasarkan aksi seperti add, delete, set, defective, dan lost.

Contoh source code backend untuk penyesuaian stok adalah sebagai berikut:

```php
public function createAdjustment( Request $request )
{
    ns()->restrict( [ 'nexopos.make.products-adjustments' ] );

    $results = [];

    foreach ( $request->input( 'products' ) as $product ) {
        $results[] = $this->productService->stockAdjustment( $product['adjust_action'], [
            'unit_price' => $product['adjust_unit']['sale_price'],
            'unit_id' => $product['adjust_unit']['unit_id'],
            'product_id' => $product['id'],
            'quantity' => $product['adjust_quantity'],
            'description' => $product['adjust_reason'] ?? '',
        ] );
    }

    return [
        'status' => 'success',
        'message' => __( 'The stock has been adjustment successfully.' ),
        'data' => $results,
    ];
}
```

Penjelasan: kode ini digunakan untuk memproses penyesuaian stok secara massal. Controller mengambil daftar produk yang diubah dari request, lalu memanggil service `stockAdjustment()` untuk masing-masing produk. Hasil dari proses ini kemudian dikembalikan dalam bentuk response yang menandakan apakah penyesuaian stok berhasil atau tidak.

Logika bisnis utama untuk inventaris ditempatkan di service [app/Services/ProductService.php](app/Services/ProductService.php). Service ini menangani pembuatan produk sederhana maupun produk variatif, perhitungan unit quantity, dan pengelolaan perubahan stok. Method `createSimpleProduct()` dan `createVariableProduct()` digunakan untuk menyimpan produk sesuai jenisnya, sedangkan `stockAdjustment()` dipakai untuk melakukan perubahan stok dan mencatat riwayat perubahan.

Contoh source code backend untuk pembuatan produk sederhana adalah sebagai berikut:

```php
public function createSimpleProduct( $data )
{
    if ( empty( $data['barcode'] ) ) {
        $data['barcode'] = $this->barcodeService->generateRandomBarcode( $data['barcode_type'] );
    }

    if ( empty( $data['sku'] ) ) {
        $category = ProductCategory::find( $data['category_id'] );
        $data['sku'] = Str::slug( $category->name ) . '--' . Str::slug( $data['name'] ) . '--' . Str::random( 5 );
    }

    $product = new Product;
    $product->author = Auth::id();
    $product->save();

    $this->__computeUnitQuantities( $fields, $product );

    return [
        'status' => 'success',
        'message' => __( 'The product has been created.' ),
    ];
}
```

Penjelasan: kode ini memproses pembuatan produk sederhana. Sistem akan otomatis menghasilkan barcode dan SKU jika data tersebut belum diisi, lalu menyimpan produk ke database dan menghitung kuantitas per satuan. Langkah ini penting agar setiap produk memiliki identitas yang unik dan dapat dikelola dengan benar dalam sistem inventaris.

Untuk pengelolaan kategori dan unit, sistem menggunakan service [app/Services/ProductCategoryService.php](app/Services/ProductCategoryService.php) dan [app/Services/UnitService.php](app/Services/UnitService.php). ProductCategoryService bertugas mengatur data kategori produk, sedangkan UnitService mengatur group unit dan satuan konversi. Dengan pemisahan ini, proses pencatatan stok dapat tetap akurat meskipun produk memiliki berbagai satuan yang saling terhubung.

Konsep ini juga terlihat jelas dalam modul bulk product yang dibangun melalui [modules/TestingProduk/Http/Controllers/TestingProdukController.php](modules/TestingProduk/Http/Controllers/TestingProdukController.php). Saat file CSV diimpor, sistem tidak hanya menyimpan nama produk, tetapi juga menghubungkan produk dengan kategori, unit group, unit dasar, dan unit konversi. Proses validasinya pun cukup ketat, karena sistem mengecek apakah kolom wajib sudah tersedia, apakah nilai unit berupa angka, apakah tax type sesuai opsi yang diperbolehkan, serta apakah kategori dan unit yang diminta sudah ada atau perlu dibuat otomatis. Bagian berikut menunjukkan beberapa aturan validasi yang diterapkan selama proses impor:

```php
if ( empty( $data[0] ) ) {
    $errors[] = 'Nama produk wajib diisi';
}

if ( !empty( $data[1] ) && !is_numeric( $data[1] ) ) {
    $errors[] = 'Unit price harus berupa angka';
}

if ( !in_array( $taxType, [ 'inclusive', 'exclusive' ] ) ) {
    $errors[] = 'Tax type harus inclusive atau exclusive';
}
```

Selain itu, sistem juga mengotomatisasi pembuatan entitas pendukung apabila data terkait belum ada. Misalnya, jika kategori di CSV belum terdapat di database, sistem akan membuat kategori baru; jika unit group atau unit belum ada, sistem akan membuatnya dengan nilai konversi tertentu. Bentuk penanganan ini sangat membantu karena impor data massal tidak harus selalu diawali dengan data master yang lengkap. Setelah data lolos validasi, sistem akan menghasilkan barcode dan SKU secara otomatis bila kolom tersebut kosong, lalu menyimpan produk sekaligus riwayat stok awal ke tabel `ProductHistory`.

Secara umum, implementasi modul inventory telah dibangun secara terstruktur dan matang karena mencakup proses input produk, pengelolaan kategori, penetapan unit, serta penyesuaian stok yang aman dan terdokumentasi dengan baik.

## 4.1.5 Implementasi Modul Bulk Product (Import/Export CSV)

Modul Bulk Product merupakan fitur khusus yang dibangun dalam module TestingProduk untuk membantu pengelolaan data produk secara massal. Pada sisi tampilan, modul ini menyediakan halaman utama untuk bulk product, halaman upload CSV, serta beberapa tombol aksi seperti download template, history import, dan bantuan panduan penggunaan. Tampilan utama modul ini dapat dilihat pada [modules/TestingProduk/Resources/Views/world.blade.php](modules/TestingProduk/Resources/Views/world.blade.php), sedangkan form upload CSV berada pada [modules/TestingProduk/Resources/Views/import-csv.blade.php](modules/TestingProduk/Resources/Views/import-csv.blade.php). Halaman ini dirancang agar pengguna dapat mengimpor banyak produk sekaligus tanpa harus memasukkan data satu per satu.

Implementasi backend modul ini terdapat pada controller [modules/TestingProduk/Http/Controllers/TestingProdukController.php](modules/TestingProduk/Http/Controllers/TestingProdukController.php). Controller ini menangani beberapa proses penting, mulai dari menampilkan halaman bulk product, membuat template CSV, memproses file CSV yang diupload, hingga menyimpan riwayat import. Route yang menghubungkan halaman dan aksi tersebut didefinisikan pada [modules/TestingProduk/Routes/web.php](modules/TestingProduk/Routes/web.php).

Salah satu fitur utama pada modul ini adalah kemampuan mengunduh template CSV yang sudah disediakan sistem. Template ini dibuat secara dinamis menggunakan method `downloadTemplate()`. Di dalam method tersebut, sistem mengatur header file CSV, menambahkan informasi toko, dan menulis baris header beserta contoh data produk. Source code yang digunakan adalah sebagai berikut:

```php
public function downloadTemplate()
{
    $headers = [
        'Content-Type' => 'text/csv; charset=UTF-8',
        'Content-Disposition' => 'attachment; filename="template_produk_import.csv"',
    ];

    $callback = function () {
        $file = fopen('php://output', 'w');
        $headerRow = [
            'name',
            'unit_price',
            'tax_type',
            'tax_group_name',
            'tax_value',
            'status',
            'stock_management',
            'category_name',
            'unit_group_name',
            'unit_name',
        ];

        fputcsv($file, $headerRow, ';', '"');
        fclose($file);
    };

    return response()->stream($callback, 200, $headers);
}
```

Penjelasan: kode di atas menunjukkan bahwa sistem tidak hanya menyediakan form upload, tetapi juga menyiapkan template CSV yang siap dipakai oleh pengguna. Dengan adanya template ini, pengguna dapat mengisi data produk di Excel atau aplikasi spreadsheet lain lalu mengunggahnya kembali ke sistem. Hal ini membuat proses input data menjadi lebih cepat, konsisten, dan mengurangi risiko kesalahan pengetikan.

Selain fitur download template, modul ini juga memiliki proses impor data yang lebih kompleks melalui method `importCsv()`. Pada method ini, sistem melakukan beberapa tahapan, yaitu validasi file, perbaikan format CSV dari Excel, deteksi delimiter, pengecekan data, serta pembuatan entitas seperti kategori, unit group, unit, dan tax group secara otomatis jika belum tersedia. Source code bagian proses import yang penting dapat dilihat pada berikut:

```php
public function importCsv(Request $request)
{
    $request->validate([
        'csv_file' => 'required|mimes:csv,txt|max:10240',
    ]);

    $file = $request->file('csv_file');
    $fixedFilePath = $this->fixExcelCsvFormat($file->getRealPath());
    $delimiter = $this->detectDelimiter($fixedFilePath);

    if (($handle = fopen($fixedFilePath, 'r')) !== false) {
        // proses pembacaan baris CSV, validasi data, dan penyimpanan produk
    }

    return redirect()->back()->with('success', 'Import berhasil diproses');
}
```

Penjelasan: kode di atas menunjukkan bahwa proses import tidak dilakukan secara sederhana. Sistem terlebih dahulu memperbaiki format file yang sering dihasilkan oleh Excel, lalu menentukan pemisah kolom yang tepat, setelah itu memproses setiap baris data. Hal ini penting karena data CSV yang dihasilkan dari aplikasi spreadsheet sering memiliki perbedaan format dan karakter, sehingga sistem perlu melakukan normalisasi sebelum data dimasukkan ke database. Dengan mekanisme ini, modul bulk product menjadi lebih robust dan siap digunakan untuk skenario impor data dalam jumlah besar.

Secara keseluruhan, implementasi modul Bulk Product pada proyek ini menunjukkan bahwa fitur impor dan ekspor CSV tidak hanya sekadar mengunggah file, tetapi juga mencakup proses validasi, koreksi format, pembuatan data pendukung, serta penyimpanan riwayat import. Keunggulan utama dari modul ini adalah kemampuannya untuk mengelola data produk massal secara efisien, cepat, dan terkontrol.

## 4.1.6 Implementasi Modul Taxes

Modul Taxes digunakan untuk mengelola pajak yang diterapkan pada produk maupun transaksi. Pada sisi tampilan, modul ini menyediakan antarmuka untuk mengelola daftar pajak dan kelompok pajak, sehingga admin dapat mengatur berapa besar tarif pajak yang berlaku untuk barang tertentu. Tampilan ini biasanya disajikan dalam bentuk daftar CRUD yang memudahkan pengguna untuk menambah, mengubah, atau menghapus data pajak secara terstruktur.

Dari sisi backend, controller [app/Http/Controllers/Dashboard/TaxesController.php](app/Http/Controllers/Dashboard/TaxesController.php) bertanggung jawab atas proses create, read, update, dan delete data pajak. Method `post()` digunakan untuk menyimpan data pajak baru setelah divalidasi, sedangkan method `put()` digunakan untuk memperbarui data yang sudah ada. Controller ini juga memanggil service [app/Services/TaxService.php](app/Services/TaxService.php) untuk menangani logika bisnis yang terkait dengan struktur pajak dan tax group.

Contoh source code backend untuk pembuatan pajak adalah sebagai berikut:

```php
public function post( Request $request )
{
    $validatedData = $request->validate( [
        'name' => 'required|string|max:255|unique:nexopos_taxes,name',
        'rate' => 'required|numeric|min:0',
        'description' => 'nullable|string',
        'tax_group_id' => 'required|integer|exists:nexopos_taxes_groups,id',
    ] );

    $tax = $this->taxService->create( $validatedData );

    return response()->json( [
        'status' => 'success',
        'message' => __( 'Pajak berhasil dibuat.' ),
        'data' => $tax,
    ], 201 );
}
```

Penjelasan: kode ini menunjukkan bahwa sistem melakukan validasi input sebelum data pajak disimpan. Validasi yang ketat penting agar tidak ada data pajak yang duplikat atau tidak sesuai format. Setelah data lolos validasi, service akan menyimpan entitas pajak ke database.

Di sisi service, [app/Services/TaxService.php](app/Services/TaxService.php) menangani pembuatan dan pembaruan pajak. Service ini juga memeriksa hubungan antar pajak, misalnya apakah tax parent yang digunakan valid dan apakah struktur pajak yang dibentuk masih sesuai aturan. Dengan pendekatan ini, modul pajak dapat dikelola secara aman dan konsisten.

Sebagai contoh, potongan source code berikut menunjukkan bagaimana service membuat objek tax dan menyimpannya ke database:

```php
$tax = new Tax;

foreach ( $fields as $field => $value ) {
    $tax->$field = $value;
}

$tax->author = Auth::id();
$tax->save();
```

Penjelasan: kode ini memperlihatkan bahwa service menggunakan pendekatan objek untuk membangun data pajak secara dinamis. Setiap field diambil dari input dan dimasukkan ke model tax sebelum disimpan, sehingga logika pembuatan data tetap fleksibel dan mudah dikembangkan.

## 4.1.7 Implementasi Modul User (My Profile, User List, Create User)

Modul User bertugas mengelola akun pengguna yang terdaftar dalam sistem. Pada sisi tampilan, modul ini menyediakan halaman profil pengguna, daftar pengguna, serta form pembuatan akun baru. Halaman profil pengguna diimplementasikan melalui view [resources/views/pages/dashboard/users/profile.blade.php](resources/views/pages/dashboard/users/profile.blade.php), sedangkan halaman manajemen hak akses pengguna ditampilkan melalui [resources/views/pages/dashboard/users/permission-manager.blade.php](resources/views/pages/dashboard/users/permission-manager.blade.php). Tampilan ini memudahkan pengguna untuk mengelola data diri dan admin untuk mengatur hak akses setiap akun.

Dari sisi backend, controller [app/Http/Controllers/Dashboard/UsersController.php](app/Http/Controllers/Dashboard/UsersController.php) mengatur route untuk menampilkan daftar user, halaman pembuatan user, halaman profil, serta manajemen permission. Method `listUsers()` dipakai untuk menampilkan daftar user, `createUser()` untuk membuka form pembuatan user, dan `getProfile()` untuk menampilkan halaman profil pengguna.

Contoh source code backend untuk pembuatan akun pengguna adalah sebagai berikut:

```php
public function setUser( $attributes, $user = null )
{
    $validation_required = ns()->option->get( 'ns_registration_validated', 'yes' ) === 'yes' ? true : false;
    $registration_role = ns()->option->get( 'ns_registration_role', false );

    $user = new User;
    $user->username = $attributes[ 'username' ];
    $user->email = $attributes[ 'email' ];
    $user->password = Hash::make( $attributes[ 'password' ] );
    $user->save();

    $this->setUserRole( $user, $attributes[ 'roles' ] ?? ns()->option->get( 'ns_registration_role' ) );

    return [
        'status' => 'success',
        'message' => __( 'Your Account has been successfully created.' ),
    ];
}
```

Penjelasan: kode ini menunjukkan bahwa pembuatan user dilakukan melalui service [app/Services/UsersService.php](app/Services/UsersService.php). Sistem akan membuat akun baru, mengenkripsi password menggunakan `Hash::make()`, lalu mengaitkannya dengan role tertentu. Hal ini penting agar setiap akun memiliki identitas yang aman dan hak akses yang sesuai.

Pada service tersebut, proses pembuatan akun juga menggunakan potongan kode berikut untuk mengatur data user sebelum disimpan:

```php
$user->username = $attributes['username'];
$user->email = $attributes['email'];
$user->password = Hash::make( $attributes['password'] );
$user->save();

$this->setUserRole( $user, $attributes['roles'] ?? ns()->option->get( 'ns_registration_role' ) );
```

Penjelasan: kode ini memperlihatkan bahwa akun pengguna tidak hanya dibuat secara sederhana, tetapi juga langsung dikaitkan dengan role tertentu. Hal ini penting karena setiap user dalam sistem tidak hanya membutuhkan identitas, tetapi juga hak akses yang sesuai dengan perannya.

## 4.1.8 Implementasi Modul Roles

Modul Roles digunakan untuk mengatur hak akses setiap pengguna dalam sistem. Pada sisi tampilan, modul ini menyediakan halaman permission manager yang memungkinkan admin mengatur izin untuk setiap role. Tampilan ini dirancang agar administrator dapat melihat role yang ada dan mengatur apakah role tersebut boleh mengakses fitur tertentu atau tidak. Dengan struktur ini, sistem memiliki kontrol akses yang lebih aman dan teratur.

Dari sisi backend, controller [app/Http/Controllers/Dashboard/UsersController.php](app/Http/Controllers/Dashboard/UsersController.php) menyediakan method `updateRole()` untuk menyimpan perubahan hak akses. Method ini menerima daftar permission yang dipilih, lalu memanggil method `addPermissions()` dan `removePermissions()` yang ada pada model [app/Models/Role.php](app/Models/Role.php). Dengan pendekatan ini, perubahan hak akses dapat diterapkan secara terprogram dan konsisten.

Contoh source code backend untuk pembaruan role adalah sebagai berikut:

```php
public function updateRole( Request $request )
{
    ns()->restrict( [ 'update.roles' ] );

    $roles = $request->all();

    foreach ( $roles as $roleNamespace => $permissions ) {
        $role = Role::namespace( $roleNamespace );

        if ( $role instanceof Role ) {
            $removedPermissions = collect( $permissions )->filter( fn( $permission ) => ! $permission );
            $grantedPermissions = collect( $permissions )->filter( fn( $permission ) => $permission );

            $role->removePermissions( $removedPermissions->keys() );
            $role->addPermissions( $grantedPermissions->keys() );
        }
    }

    return [
        'status' => 'success',
        'message' => __( 'The permissions has been updated.' ),
    ];
}
```

Penjelasan: kode ini menunjukkan bahwa perubahan izin dilakukan dengan membandingkan permission yang aktif dan yang tidak aktif. Sistem akan menghapus permission lama dan menambahkan permission baru sesuai hasil pengaturan administrator. Dengan cara ini, hak akses setiap role dapat diperbarui dengan cepat dan aman.

Pada bagian backend yang mengatur hak akses, model [app/Models/Role.php](app/Models/Role.php) juga menggunakan logika untuk menyimpan relasi antara role dan permission. Potongan kode berikut menunjukkan proses pembuatan relasi tersebut:

```php
$rolePermission = new RolePermission;
$rolePermission->permission_id = $permission->id;
$rolePermission->role_id = $role->id;
$rolePermission->save();
```

Penjelasan: kode ini memperlihatkan bahwa izin bukan hanya disimpan dalam bentuk daftar, tetapi diwujudkan sebagai relasi data antar tabel. Dengan pendekatan ini, sistem bisa mengontrol akses pengguna secara terstruktur dan lebih mudah dipelihara.

## 4.1.9 Implementasi Modul Report

Modul Report berfungsi untuk menyediakan informasi visual dan data komprehensif mengenai aktivitas penjualan, stok, laba, dan transaksi secara umum. Pada sisi tampilan, modul ini memuat beberapa halaman laporan seperti sales report, stock report, profit report, dan annual report. Tampilan laporan ini disusun agar pengguna bisa melihat ringkasan performa usaha dalam bentuk data yang mudah dipahami.

Dari sisi backend, controller [app/Http/Controllers/Dashboard/ReportsController.php](app/Http/Controllers/Dashboard/ReportsController.php) menyediakan berbagai method untuk menyiapkan data laporan berdasarkan rentang waktu tertentu. Misalnya, method `getSaleReport()` dan `getSoldStockReport()` digunakan untuk mengambil data penjualan dan stok yang terjual berdasarkan tanggal yang dipilih. Data tersebut kemudian diproses dan dikirimkan ke view agar tampil dalam bentuk laporan yang sesuai.

Contoh source code backend untuk mengambil laporan penjualan adalah sebagai berikut:

```php
public function getSaleReport( Request $request )
{
    return $this->reportService
        ->getSaleReport(
            $request->input( 'startDate' ),
            $request->input( 'endDate' ),
            $request->input( 'type' ),
            $request->input( 'user_id' ),
            $request->input( 'categories_id' ),
        );
}
```

Penjelasan: kode ini menunjukkan bahwa data laporan diambil berdasarkan parameter tanggal, tipe laporan, user, dan kategori. Parameter tersebut memungkinkan sistem menghasilkan laporan yang lebih spesifik sesuai kebutuhan pengguna. Hal ini memperlihatkan bahwa modul report tidak hanya menampilkan data, tetapi juga memberi fleksibilitas pencarian dan analisis.

Di sisi service, [app/Services/ReportService.php](app/Services/ReportService.php) bertanggung jawab untuk menghitung data laporan secara lebih kompleks. Service ini mengolah informasi penjualan, pajak, pendapatan, dan stok untuk menghasilkan ringkasan yang dapat ditampilkan di dashboard maupun halaman laporan. Dengan pemisahan ini, logika perhitungan laporan menjadi lebih terstruktur dan mudah dikelola.

Sebagai contoh, potongan source code berikut menunjukkan bagaimana service menghitung nilai laporan bulanan dari data harian:

```php
$dashboardMonth->month_paid_orders = $entries->sum( 'day_paid_orders' );
$dashboardMonth->month_income = $entries->sum( 'day_income' );
$dashboardMonth->month_taxes = $entries->sum( 'day_taxes' );
$dashboardMonth->save();
```

Penjelasan: kode ini menunjukkan bahwa laporan tidak dibuat dari satu data saja, melainkan dari agregasi beberapa data harian. Proses ini penting karena pengguna dapat melihat perbandingan performa usaha dalam jangka waktu yang lebih luas, misalnya per bulan atau per periode tertentu.

Selain laporan penjualan secara umum, aplikasi ini juga menyediakan beberapa jenis laporan yang lebih spesifik untuk mendukung kebutuhan analisis data bisnis. Secara implementatif, modul report dikembangkan dengan pendekatan arsitektur controller-service, di mana controller berfungsi sebagai penerima request pengguna, sedangkan proses perhitungan dan pengolahan data dilakukan pada layer service. Pendekatan ini membuat logika bisnis laporan menjadi lebih terstruktur, mudah dipelihara, dan lebih fleksibel untuk dikembangkan sesuai kebutuhan sistem.

Sebagai bagian dari implementasi tersebut, method `getAnnualReport()` pada controller [app/Http/Controllers/Dashboard/ReportsController.php](app/Http/Controllers/Dashboard/ReportsController.php) digunakan untuk menerima input tahun dari pengguna dan meneruskannya ke service report. Fungsi ini berperan sebagai pintu masuk utama untuk mengambil data laporan tahunan berdasarkan periode yang dipilih.

```php
public function getAnnualReport( Request $request )
{
    return $this->reportService->getYearReportFor( $request->input( 'year' ) );
}
```

Kode di atas menunjukkan bahwa controller tidak melakukan perhitungan data secara mandiri, melainkan hanya memproses request dari pengguna dan mengalihkan proses tersebut ke method `getYearReportFor()`. Dengan pola ini, tanggung jawab controller terbatas pada penerimaan input dan pengiriman data, sementara logika bisnis tetap terletak pada layer service.

Di sisi service, method `getYearReportFor()` melakukan pengolahan data laporan per bulan dalam satu tahun. Metode ini menentukan batas awal dan akhir tahun, kemudian secara berulang membangun ringkasan bulanan menggunakan model `DashboardMonth`. Apabila data bulanan belum tersedia, sistem akan menghitungnya terlebih dahulu melalui method bantu `computeDashboardMonth()`.

```php
public function getYearReportFor( int $year )
{
    $date = $this->dateService->now();
    $date->year = $year >= 2019 && $year <= 2099 ? $year : 2020;
    $startOfYear = $date->startOfYear()->copy();
    $endOfYear = $date->endOfYear()->copy();

    $reports = [];

    do {
        $currentMonth = $startOfYear->copy();
        $monthReport = DashboardMonth::from( $currentMonth->startOfMonth()->toDateTimeString() )
            ->to( $currentMonth->endOfMonth()->toDateTimeString() )
            ->first();

        if ( ! $monthReport instanceof DashboardMonth ) {
            $monthReport = $this->computeDashboardMonth( $currentMonth );
        }

        $reports[ (int) $currentMonth->format( 'm' ) ] = $monthReport;
        $startOfYear->addMonth();
    } while ( ! $startOfYear->isSameMonth( $endOfYear->copy()->addMonth() ) );

    return $reports;
}
```

Potongan kode tersebut memperlihatkan bahwa laporan tahunan dibangun secara bertahap, bukan melalui satu proses query yang besar. Setiap bulan diproses secara terpisah sehingga sistem dapat menghasilkan ringkasan yang lebih terukur, lebih mudah dipantau, dan lebih mudah dipelihara dalam jangka panjang.

Selain itu, modul report juga menyediakan laporan yang dikelompokkan berdasarkan metode pembayaran. Pada controller, method `getPaymentTypes()` memanggil `getPaymentTypesReport()` dari service orders. Fungsi ini digunakan untuk memisahkan data penjualan menurut jenis pembayaran yang diterima selama periode tertentu.

```php
public function getPaymentTypes( Request $request )
{
    return $this->ordersService->getPaymentTypesReport(
        $request->input( 'startDate' ),
        $request->input( 'endDate' ),
    );
}
```

Implementasi ini menunjukkan bahwa sistem tidak hanya mengumpulkan data transaksi secara umum, tetapi juga mampu mengelompokkan transaksi berdasarkan kategori pembayaran. Hal ini penting untuk mendukung analisis mengenai preferensi pelanggan terhadap setiap metode pembayaran yang tersedia.

Modul ini juga mendukung laporan stok yang terjual. Fungsi `getSoldStockReport()` pada controller mengolah data order yang telah dibayar dan mengelompokkan produk berdasarkan identitas produk serta unit yang digunakan. Hasil pengolahan tersebut kemudian diringkas menjadi informasi yang mencakup nama produk, nama unit, kuantitas, total harga, dan nilai pajak.

```php
public function getSoldStockReport( Request $request )
{
    $orders = $this->ordersService
        ->getSoldStock(
            startDate: $request->input( 'startDate' ),
            endDate: $request->input( 'endDate' ),
            categories: $request->input( 'categories' ),
            units: $request->input( 'units' )
        );

    return collect( $orders )->mapToGroups( function ( $product ) {
        return [
            $product->product_id . '-' . $product->unit_id => $product,
        ];
    } )->map( function ( $groups ) {
        return [
            'name' => $groups->first()->name,
            'unit_name' => $groups->first()->unit_name,
            'mode' => $groups->first()->mode,
            'unit_price' => $groups->sum( 'unit_price' ),
            'quantity' => $groups->sum( 'quantity' ),
            'total_price' => $groups->sum( 'total_price' ),
            'tax_value' => $groups->sum( 'tax_value' ),
        ];
    } )->values();
}
```

Penjelasan kode tersebut menunjukkan bahwa laporan stok terjual tidak hanya menampilkan jumlah barang yang keluar dari sistem, tetapi juga mengelompokkan data berdasarkan produk dan satuan untuk mempermudah analisis inventaris serta evaluasi kinerja penjualan.

Selain itu, modul report juga menyediakan fitur customer statement melalui method `getCustomerStatement()`. Fitur ini menyajikan informasi mengenai rekening pelanggan, total pembelian, jumlah utang, saldo akun, serta daftar order dan transaksi wallet yang terjadi dalam rentang waktu tertentu. Implementasi tersebut memungkinkan sistem menyajikan gambaran yang lebih komprehensif mengenai aktivitas pelanggan, khususnya dari sisi piutang dan saldo akun.

```php
public function getCustomerStatement( Customer $customer, Request $request )
{
    return $this->reportService->getCustomerStatement(
        customer: $customer,
        rangeStarts: $request->input( 'rangeStarts' ),
        rangeEnds: $request->input( 'rangeEnds' )
    );
}
```

Di sisi service, fungsi `getCustomerStatement()` mengolah data tersebut berdasarkan model pelanggan, order, dan riwayat akun pelanggan. Kode yang digunakan antara lain:

```php
public function getCustomerStatement( Customer $customer, $rangeStarts = null, $rangeEnds = null )
{
    $rangeStarts = Carbon::parse( $rangeStarts )->toDateTimeString();
    $rangeEnds = Carbon::parse( $rangeEnds )->toDateTimeString();

    return [
        'purchases_amount' => $customer->purchases_amount,
        'owed_amount' => $customer->owed_amount,
        'account_amount' => $customer->account_amount,
        'total_orders' => $customer->orders()->count(),
        'credit_limit_amount' => $customer->credit_limit_amount,
        'orders' => Order::where( 'customer_id', $customer->id )
            ->paymentStatusIn( [ Order::PAYMENT_PAID, Order::PAYMENT_UNPAID, Order::PAYMENT_REFUNDED, Order::PAYMENT_PARTIALLY ] )
            ->where( 'created_at', '>=', $rangeStarts )
            ->where( 'created_at', '<=', $rangeEnds )
            ->get(),
        'wallet_transactions' => CustomerAccountHistory::where( 'customer_id', $customer->id )
            ->where( 'created_at', '>=', $rangeStarts )
            ->where( 'created_at', '<=', $rangeEnds )
            ->get(),
    ];
}
```

Kode ini menunjukkan bahwa modul customer statement tidak hanya menampilkan daftar transaksi, melainkan menggabungkan berbagai sumber data pelanggan menjadi satu ringkasan yang penting untuk analisis piutang, saldo, dan riwayat pembelian. Dengan demikian, modul report pada aplikasi ini tidak hanya berfungsi sebagai penyimpan data transaksi, tetapi juga sebagai alat pengolahan informasi yang mendukung pengambilan keputusan bisnis.

## 4.1.10 Implementasi Modul Settings

Modul Settings berfungsi sebagai pusat konfigurasi sistem. Pada sisi tampilan, modul ini menyediakan form pengaturan yang dapat digunakan oleh admin untuk mengatur berbagai fitur aplikasi, mulai dari opsi POS, konfigurasi pajak, hingga preferensi sistem lainnya. Tampilan ini disusun dalam bentuk halaman settings yang terstruktur berdasarkan kategori atau tab, sehingga memudahkan pengguna dalam mengatur parameter aplikasi.

Dari sisi backend, controller [app/Http/Controllers/Dashboard/SettingsController.php](app/Http/Controllers/Dashboard/SettingsController.php) menangani proses pembukaan form settings dan penyimpanan perubahan. Method `handleDefaultSettings()` digunakan untuk menampilkan form berdasarkan identifier tertentu, sedangkan `saveSettingsForm()` digunakan untuk menyimpan perubahan konfigurasi ke sistem.

Contoh source code backend untuk menyimpan pengaturan adalah sebagai berikut:

```php
public function saveSettingsForm( SettingsRequest $request, $identifier )
{
    ns()->restrict( [ 'manage.options' ] );

    $resource = Hook::filter( 'ns.settings', false, $identifier );

    if ( ! $resource instanceof SettingsPage ) {
        throw new Exception( sprintf(
            __( '%s is not an instance of "%s".' ),
            $identifier,
            SettingsPage::class
        ) );
    }

    return $resource->saveForm( $request );
}
```

Penjelasan: kode ini memperlihatkan bahwa perubahan setting tidak langsung disimpan secara sembarangan. Sistem terlebih dahulu memastikan bahwa identifier yang dipanggil memang valid dan merujuk ke kelas settings yang benar, lalu memanggil method `saveForm()` untuk menyimpan data konfigurasi. Langkah ini penting agar perubahan setting tidak merusak struktur aplikasi maupun menimbulkan error.

Di sisi service, [app/Services/SettingsPage.php](app/Services/SettingsPage.php) bertanggung jawab untuk menangani pembuatan form settings, validasi input, dan penyimpanan nilai ke options sistem. Dengan model seperti ini, aplikasi dapat menambahkan halaman konfigurasi baru secara modular, sehingga pengembangan sistem menjadi lebih fleksibel dan terukur.

Sebagai contoh, potongan source code berikut menunjukkan bagaimana data dari form pengaturan disimpan ke sistem:

```php
$inputs = Hook::filter( SettingsPage::method( 'saveForm' ), $this->getPlainData( $request ) );

foreach ( $inputs as $key => $value ) {
    $options->set( $key, $value );
}
```

Penjelasan: kode ini memperlihatkan bahwa penyimpanan setting dilakukan secara terstruktur melalui service yang memfilter input, lalu menyimpan setiap nilai ke opsi sistem. Dengan cara ini, konfigurasi aplikasi dapat diperbarui tanpa mengubah struktur utama aplikasi.

## 4.2 Pengujian Website

Pada subbab ini dilakukan pengujian black box terhadap aplikasi berdasarkan peran pengguna yang berbeda. Pengujian ini berfokus pada hasil yang terlihat dari sisi pengguna, tanpa melihat implementasi internal, sehingga dapat menilai apakah sistem sudah berjalan sesuai kebutuhan fungsional yang diharapkan.

### 4.2.1 Black Box Testing POV akun sebagai kasir

Pengujian pada akun kasir difokuskan pada alur transaksi harian yang paling sering digunakan di POS. Tujuan pengujian ini adalah memastikan kasir dapat menjalankan proses penjualan secara cepat, benar, dan aman.

| No | Skenario Uji | Langkah Uji | Hasil yang Diharapkan |
|---|---|---|---|
| 1 | Akses halaman POS | Login menggunakan akun kasir, lalu buka halaman POS | Sistem menampilkan halaman transaksi dengan daftar produk, keranjang, pilihan pelanggan, dan metode pembayaran |
| 2 | Menambahkan produk ke transaksi | Cari produk, pilih produk, lalu klik tambah ke keranjang | Produk muncul di keranjang dengan jumlah dan total harga yang sesuai |
| 3 | Memilih pelanggan | Pilih pelanggan sebelum melakukan pembayaran | Data pelanggan tampil pada transaksi dan dapat digunakan untuk proses pembayaran maupun pencatatan order |
| 4 | Menyimpan order sementara | Lakukan transaksi, lalu pilih opsi hold order | Order berhasil disimpan sementara dan dapat dipanggil kembali untuk dilanjutkan |
| 5 | Melakukan pembayaran | Masukkan total pembayaran, pilih metode pembayaran, lalu simpan transaksi | Sistem memproses pembayaran, mengubah status order, dan menampilkan bukti pembayaran atau receipt |
| 6 | Melihat riwayat order | Buka menu order list setelah transaksi selesai | Order yang baru dibuat tampil pada daftar order sesuai data transaksi yang dilakukan |

Secara umum, pengujian dari sisi kasir menunjukkan bahwa fitur utama aplikasi seperti pencarian produk, penambahan item ke keranjang, proses pembayaran, dan penyimpanan order telah berjalan sesuai kebutuhan operasional toko.

### 4.2.2 Black Box Testing POV akun sebagai administrator

Pengujian pada akun administrator difokuskan pada kemampuan mengelola sistem secara menyeluruh, termasuk data produk, pelanggan, laporan, pengguna, dan konfigurasi aplikasi. Pengujian ini penting karena administrator memiliki akses yang lebih luas dibanding kasir.

| No | Skenario Uji | Langkah Uji | Hasil yang Diharapkan |
|---|---|---|---|
| 1 | Akses dashboard admin | Login menggunakan akun administrator | Sistem menampilkan dashboard utama dengan akses ke modul POS, produk, pelanggan, laporan, user, role, dan settings |
| 2 | Mengelola produk | Masuk ke modul inventory, lalu tambah atau edit produk | Produk berhasil dibuat atau diperbarui dan tampil pada sistem dengan data yang sesuai |
| 3 | Mengimpor produk secara massal | Gunakan fitur bulk product dan unggah file CSV | Produk berhasil diimpor, data tervalidasi, dan sistem menampilkan hasil import yang jelas |
| 4 | Melihat laporan penjualan | Buka modul report dan pilih periode tertentu | Sistem menampilkan laporan penjualan, stok terjual, laporan tahunan, maupun laporan berdasarkan metode pembayaran |
| 5 | Mengelola pengguna dan hak akses | Masuk ke modul user dan role, lalu ubah permission | Perubahan hak akses tersimpan dengan benar dan memengaruhi akses pengguna sesuai perannya |
| 6 | Mengubah konfigurasi sistem | Akses modul settings lalu ubah beberapa opsi aplikasi | Pengaturan tersimpan dan diterapkan pada aplikasi tanpa menimbulkan error |

Berdasarkan hasil pengujian black box tersebut, dapat disimpulkan bahwa aplikasi ini telah memenuhi kebutuhan fungsional dasar baik dari sisi operasional kasir maupun pengelolaan administratif. Hal ini menunjukkan bahwa sistem tidak hanya mampu menjalankan transaksi, tetapi juga mendukung proses manajemen bisnis secara lebih luas.

### Catatan penyesuaian untuk bagian 3.3

Untuk bagian 3.3 pada laporan magang, disarankan agar isi dan gambar lebih dikaitkan langsung dengan struktur proyek yang sebenarnya. Bagian tersebut sebaiknya tidak hanya menjelaskan tampilan aplikasi secara umum, tetapi juga menunjukkan keterkaitan antara antarmuka pengguna dengan komponen utama proyek, seperti controller pada folder [app/Http/Controllers](app/Http/Controllers), service pada [app/Services](app/Services), model pada [app/Models](app/Models), tampilan pada [resources/views](resources/views), modul khusus pada [modules/TestingProduk](modules/TestingProduk), serta route pada [routes](routes). Dengan begitu, pembahasan menjadi lebih kuat karena menunjukkan bahwa gambar yang disajikan memang merepresentasikan bagian nyata dari sistem yang dibangun.

Secara praktis, gambar yang disarankan untuk bagian 3.3 adalah gambar halaman POS, halaman bulk product import, halaman report, dan diagram atau capture struktur folder inti proyek. Jika gambar tersebut dipasangkan dengan penjelasan singkat mengenai fungsi masing-masing bagian, maka pembaca akan lebih mudah memahami hubungan antara kebutuhan bisnis, tampilan aplikasi, dan implementasi teknis di baliknya.
