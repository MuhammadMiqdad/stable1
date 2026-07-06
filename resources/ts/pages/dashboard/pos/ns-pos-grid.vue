<template>
    <div id="pos-container" class="flex-auto flex flex-col h-full bg-slate-50 dark:bg-slate-900">
       
 <div id="pos-mobile" class="md:hidden flex flex-col h-[100dvh] w-full max-w-screen overflow-hidden bg-slate-50 dark:bg-slate-900 px-4">


   
    <header class="sticky top-0 z-30 flex-shrink-0 bg-slate-50/80 dark:bg-slate-900/80 backdrop-blur-lg border-b border-slate-200/60 dark:border-slate-700/60">
       
        <nav class="flex space-x-2 ">
            <button @click="switchTo('cart')"
                 class="flex-1 flex items-center justify-center cursor-pointer p-3 transition-colors duration-300"
                 :class="visibleSection === 'cart'
                    ? 'font-bold text-[#015BB0] dark:text-blue-400'
                    : 'text-slate-500 hover:text-slate-800 dark:hover:text-slate-200'">
                <i class="las la-shopping-bag text-2xl mr-2"></i>
                <span class="text-sm">{{ __('Cart') }}</span>
                <span v-if="order && order.products.length > 0" class="flex items-center justify-center text-xs font-bold rounded-full h-5 w-5 ml-2 bg-[#F7A21D] text-white">{{ order.products.length }}</span>
            </button>
            <button @click="switchTo('grid')"
                 class="flex-1 flex items-center justify-center cursor-pointer p-3 transition-colors duration-300 relative"
                 :class="visibleSection === 'grid'
                    ? 'font-bold text-[#015BB0] dark:text-blue-400'
                    : 'text-slate-500 hover:text-slate-800 dark:hover:text-slate-200'">
                <i class="las la-store-alt text-2xl mr-2"></i>
                <span class="text-sm flex-shrink-0">{{ __('Products') }}</span>
                <span v-if="visibleSection === 'grid'" class="absolute bottom-0 left-1/2 -translate-x-1/2 w-8 h-1 bg-[#015BB0] dark:bg-blue-400 rounded-full"></span>
            </button>
        </nav>


        <div v-if="visibleSection === 'grid'" class="px-4 py-5 space-y-2 ">
            <div class="relative">
                <span class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none">
                    <i class="las la-search text-black"></i>
                </span>
                <input
                    ref="searchMobile"
                    v-model="barcode"
                    @keyup.enter="submitSearch(barcode)"
                    @input="onSearchInput"
                    type="text"
                    :placeholder="__('Search by name or barcode...')"
                    class="w-full pl-12 pr-12 py-3 border-none rounded-xl text-black dark:text-white dark:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-[#015BB0] transition"
                >
                <button @click="scanBarcode" class="absolute inset-y-0 right-0 flex items-center px-4 text-slate-500 hover:text-[#015BB0] transition-colors">
                    <i class="las la-barcode text-2xl"></i>
                </button>
            </div>


            <nav class="flex space-x-2 overflow-x-auto -mb-2 pb-2">
                <button @click="filterProducts('all')"
                        :class="activeFilterCategory === 'all' ? 'bg-[#015BB0] text-white border-[#015BB0]' : 'bg-white dark:bg-slate-800 border-slate-300 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-[#015BB0] hover:text-[#015BB0] dark:hover:border-blue-400 dark:hover:text-blue-400'"
                        class="px-4 py-2 rounded-full text-sm font-medium whitespace-nowrap transition-all duration-200 border">
                    {{ __('All') }}
                </button>
                <button v-for="category in filterCategories" :key="category.id" @click="filterProducts(category)"
                    :class="activeFilterCategory === category.id ? 'bg-[#015BB0] text-white border-[#015BB0]' : 'bg-white dark:bg-slate-800 border-slate-300 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-[#015BB0] hover:text-[#015BB0] dark:hover:border-blue-400 dark:hover:text-blue-400'"
                    class="px-4 py-2 rounded-full text-sm font-medium whitespace-nowrap transition-all duration-200 border">
                   {{ category.name }}
                </button>
            </nav>
        </div>
    </header>


<main v-if="visibleSection === 'grid'" class="flex-1 overflow-y-auto relative pb-28">


    <div v-if="isLoading" class="absolute inset-0 bg-slate-50/70 dark:bg-slate-900/70 backdrop-blur-sm z-20 flex flex-col items-center justify-center">
        <div class="cubic-prism-loader"><span></span><span></span><span></span></div>
        <span class="mt-4 text-slate-700 dark:text-slate-200 text-sm font-semibold animate-pulse">{{ __('Loading Products...') }}</span>
    </div>


    <div v-if="!hasProducts && !isLoading" class="h-full w-full flex flex-col items-center justify-center text-center px-4">
        <i class="las la-box-open text-8xl text-slate-300 dark:text-slate-600 mb-4"></i>
        <h3 class="text-xl font-semibold text-slate-700 dark:text-slate-200">{{ __( 'No Products Found' ) }}</h3>
        <p class="mt-2 text-slate-500 dark:text-slate-400 text-sm">{{ __( 'Your products will appear here.' ) }}</p>
    </div>


    <div v-if="hasProducts" class="px-2 pr-5"> <div class="grid grid-cols-2 gap-3 py-2 w-full max-w-md mx-auto">
            <div v-for="product of products" :key="product.id"
                class="flex flex-col bg-white dark:bg-slate-800 rounded-xl shadow-md shadow-slate-200/50 dark:shadow-black/20 overflow-hidden transition-shadow duration-300 hover:shadow-lg">
               
                <div class="relative w-full h-36 bg-slate-100 dark:bg-slate-700 flex items-center justify-center">
                    <img v-if="product.galleries && product.galleries.filter( i => i.featured ).length > 0" :src="product.galleries.filter( i => i.featured )[0].url" class="object-cover h-full w-full" :alt="product.name"/>
                    <img v-else-if="hasNoFeatured( product )" :src="product.galleries[0].url" class="object-cover h-full w-full" :alt="product.name"/>
                    <i v-else class="las la-image text-8xl text-slate-300 dark:text-slate-500"></i>
                </div>
                <div class="p-3 flex-grow flex flex-col">
                    <div class="flex-grow">
                        <h4 class="font-semibold text-slate-800 dark:text-slate-100 leading-tight text-sm truncate">{{ product.name }}</h4>
                    <div class="mt-1">
                        <span class="text-[#015BB0] dark:text-blue-400 font-bold text-base">
                            {{
                                nsCurrency(
                                    (options.ns_pos_gross_price_used === 'yes'
                                        ? (product.unit_quantities?.[0]?.sale_price_without_tax ||
                                        product.unit_quantities?.[0]?.sale_price ||
                                        product.unit_price ||
                                        product.price || 0)
                                        : (product.unit_quantities?.[0]?.sale_price_with_tax ||
                                        product.unit_quantities?.[0]?.sale_price ||
                                        product.unit_price ||
                                        product.price || 0)
                                    )
                                )
                            }}
                        </span>
                    </div>
                    </div>
                    <div class="mt-3">
                         <button @click="addToTheCart(product)" class="w-full px-3 py-2 flex items-center justify-center bg-[#F7A21D] hover:opacity-90 text-white rounded-lg transition-all duration-200 text-xs font-bold active:scale-95">
                            <i class="las la-plus mr-1 text-base"></i>
                            <span>{{ __('Add') }}</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
</div>


        <div id="pos-desktop" class="hidden md:flex flex-auto flex-col m-2 rounded-lg overflow-hidden bg-white dark:bg-slate-800">
            <div id="grid-header" class="p-3 border-b border-slate-200 dark:border-slate-700 flex-shrink-0">
                <div class="flex items-center gap-2">
                    <div class="relative flex-auto">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3">
                            <i class="las la-search text-slate-400"></i>
                        </span>
                        <input
                            ref="search"
                            v-model="barcode"
                            @keyup.enter="submitSearch(barcode)"
                            @input="onSearchInput"
                            type="text"
                            :placeholder="__('Cari atau pindai barcode...')"
                            class="w-full pl-10 pr-4 py-2 border border-slate-300 dark:border-slate-600 rounded-lg bg-slate-50 dark:bg-slate-700 text-black dark:text-white focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent transition"
                        >
                    </div>
                    <button
                        @click="scanBarcode"
                        class="flex-shrink-0 flex items-center justify-center space-x-2 px-4 py-2 rounded-lg bg-blue-50 dark:bg-blue-500/10 hover:bg-blue-100 dark:hover:bg-blue-500/20 text-blue-600 dark:text-blue-400 font-semibold transition"
                        >
                        <i class="las la-barcode text-xl"></i>
                        <span class="hidden sm:inline">Pindai Barcode</span>
                    </button>
                </div>
            </div>
           
            <div id="category-tabs" class="p-3 border-b border-slate-200 dark:border-slate-700 flex-shrink-0">
                <nav class="flex space-x-2 overflow-x-auto -mb-2 pb-2">
                    <button @click="filterProducts('all')"
                            :class="activeFilterCategory === 'all' ? 'bg-[#015BB0] text-white' : 'bg-white text-[#015BB0] border border-[#015BB0] dark:bg-slate-700 dark:text-slate-200 dark:border-slate-600'"
                            class="px-4 py-2 rounded-full text-sm font-semibold whitespace-nowrap transition-colors duration-200">
                        All Menu
                    </button>
                    <button v-for="category in filterCategories" :key="category.id" @click="filterProducts(category)"
                        :class="activeFilterCategory === category.id ? 'bg-[#015BB0] text-white' : 'bg-white text-[#015BB0] border border-[#015BB0] dark:bg-slate-700 dark:text-slate-200 dark:border-slate-600'"
                        class="px-3 py-1.5 sm:px-4 sm:py-2 rounded-full text-sm font-semibold whitespace-nowrap transition-colors duration-200">
                       {{ category.name }}
                    </button>
                </nav>
            </div>
           
            <div id="grid-items" class="overflow-y-auto flex-auto relative">
                <div v-if="isLoading" class="absolute inset-0 bg-white/70 dark:bg-slate-800/70 z-20 flex items-center justify-center">
                    <div class="cubic-prism-loader">
                        <span></span><span></span><span></span>
                    </div>
                    <span class="ml-4 text-slate-700 dark:text-slate-200 text-sm font-semibold animate-pulse">Tunggu sebentar ya...</span>
                </div>
                <div v-if="!hasProducts && !isLoading" class="h-full w-full flex flex-col items-center justify-center p-8 text-center">
                    <i class="las la-store-alt-slash text-8xl text-slate-300 dark:text-slate-600 mb-4"></i>
                    <h3 class="text-xl font-semibold text-slate-700 dark:text-slate-200">{{ __( 'No Products Found' ) }}</h3>
                    <p class="w-full md:w-1/2 mt-2 text-slate-500 dark:text-slate-400">
                        {{ __( 'Please ensure products are available and the backend API is working correctly.' ) }}
                    </p>
                </div>
                <div v-if="hasProducts" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 2xl:grid-cols-6 gap-3 p-3">
                    <div
                        @click="addToTheCart(product)"
                        v-for="product of products"
                        :key="product.id"
                        class="group cell-item w-full bg-white dark:bg-slate-700/50 rounded-xl border border-slate-200 dark:border-slate-700 cursor-pointer overflow-hidden transition-all duration-300 hover:shadow-lg hover:-translate-y-1 flex flex-col"
                    >
                        <!-- Gambar Produk -->
                        <div class="aspect-[4/3] w-full flex items-center justify-center overflow-hidden bg-slate-100 dark:bg-slate-700">
                            <img
                                v-if="product.galleries && product.galleries.filter(i => i.featured).length > 0"
                                :src="product.galleries.filter(i => i.featured)[0].url"
                                class="object-cover h-full w-full group-hover:scale-105 transition-transform duration-300"
                                :alt="product.name"
                            />
                            <img
                                v-else-if="hasNoFeatured(product)"
                                :src="product.galleries[0].url"
                                class="object-cover h-full w-full group-hover:scale-105 transition-transform duration-300"
                                :alt="product.name"
                            />
                            <i v-else class="las la-image text-6xl text-slate-300 dark:text-slate-500"></i>
                        </div>


                        <!-- Info Produk -->
                        <div class="flex flex-row items-center justify-between mt-2 mb-1 px-2">
                          <!-- Kategori -->
                          <div class="px-2 py-1 rounded-lg text-xs font-bold text-[#015BB0] dark:text-blue-400 bg-[#015BB01A] dark:bg-blue-400/10 dark:border-blue-400/40 min-w-0 truncate">
                            {{ filterCategories.find(c => c.id === product.category_id)?.name || 'Tidak ada kategori' }}
                          </div>
                          <!-- Stok -->
                        <div
                            :class="[
                                'px-2 py-1 rounded-lg text-xs font-semibold bg-white dark:bg-slate-800 min-w-0 truncate',
                                stockColorClass(product.unit_quantities?.[0]?.quantity)
                            ]"
                            >
                            Stok: {{ product.unit_quantities?.[0]?.quantity ?? 0 }}
                        </div>


                        </div>


                        <!-- Nama Produk -->
                        <div class="px-2 text-lg font-bold text-slate-800 dark:text-slate-200 truncate">
                          {{ product.name }}
                        </div>


                        <!-- Harga Produk -->
                        <div class="px-2 pb-2 text-base font-bold text-[#015BB0] dark:text-blue-400">
                          {{
                            nsCurrency(
                              product.unit_quantities?.[0]?.sale_price_with_tax ||
                              product.unit_quantities?.[0]?.sale_price_without_tax ||
                              product.unit_quantities?.[0]?.sale_price ||
                              product.unit_price ||
                              product.price ||
                              0
                            )
                          }}
                        </div>
                      </div>
                </div>
            </div>
        </div>


    </div>
</template>
<script >
import { nsHttpClient, nsSnackBar } from '../../../bootstrap'
import switchTo from "~/libraries/pos-section-switch";
import nsPosSearchProductVue from '~/popups/ns-pos-search-product.vue';
import { __ } from '~/libraries/lang';
import { nsCurrency, nsRawCurrency } from '~/filters/currency';


export default {
    name: 'ns-pos-grid',
    data() {
        return {
            allProducts: [],
            filterCategories: [],
            activeFilterCategory: 'all',
           
            products: [],
            barcode: '',
            order: null,
            visibleSection: null,
            orderSubscription: null,
            visibleSectionSubscriber: null,
            settings: {},
            settingsSubscriber: null,
            options: false,
            optionsSubscriber: null,
            interval: null,
            searchTimeout: null,
            isLoading: false,
            recipesModuleActive: null,
            quantityPopupOpen: false, // Track quantity popup state
        }
    },
    computed: {
        hasProducts() {
            return this.products.length > 0;
        },
    },
    watch: {
        // Auto-focus when switching to grid section if Force Barcode Reader is enabled
        visibleSection(newSection, oldSection) {
            if (newSection === 'grid' && oldSection === 'cart' && this.options.ns_pos_force_autofocus) {
                this.$nextTick(() => {
                    this.focusSearchInput();
                    console.log('[Force Barcode] Auto-focused when switching to grid section');
                });
            }
        }
    },
    mounted() {
        this.initializeGrid();

        this.settingsSubscriber = POS.settings.subscribe( settings => this.settings = settings );
        this.optionsSubscriber = POS.options.subscribe( options => this.options = options );
        this.visibleSectionSubscriber = POS.visibleSection.subscribe( section => this.visibleSection = section );
        this.orderSubscription = POS.order.subscribe( order => this.order = order );
        
        // Enable force barcode reader interval
        this.interval = setInterval( () => this.checkFocus(), 500 );

        // Listen for quantity popup events
        window.addEventListener('quantityPopupOpened', this.onQuantityPopupOpened);
        window.addEventListener('quantityPopupClosed', this.onQuantityPopupClosed);
    },
    unmounted() {
        this.orderSubscription.unsubscribe();
        this.visibleSectionSubscriber.unsubscribe();
        this.settingsSubscriber.unsubscribe();
        this.optionsSubscriber.unsubscribe();
        clearInterval( this.interval );
        
        // Clear search timeout
        if (this.searchTimeout) {
            clearTimeout(this.searchTimeout);
        }

        // Remove quantity popup event listeners
        window.removeEventListener('quantityPopupOpened', this.onQuantityPopupOpened);
        window.removeEventListener('quantityPopupClosed', this.onQuantityPopupClosed);
    },
    methods: {
        __,
        nsCurrency,
        switchTo,


        stockColorClass(quantity) {
            if (quantity == null) return 'text-slate-400 bg-slate-100 border border-slate-300';
            if (quantity == 0) {
                return 'text-red-600 bg-red-100/60';
            } else if (quantity <= 10) {
                return 'text-yellow-600 bg-yellow-100/60 ';
            } else {
                return 'text-[#015BB0] bg-[#015BB01A] bg-blue-100/60';
            }  
        },


        /**
         * FUNGSI BARU: Mengambil semua produk dengan cara memanggil API per kategori
         */
        async initializeGrid() {
            this.isLoading = true;
       
            await this.$nextTick();


            try {
                // Langkah 1: Ambil daftar semua kategori
                const categoriesResponse = await nsHttpClient.get(`/api/categories/pos/`).toPromise();
                const categories = categoriesResponse.categories || categoriesResponse || [];
                this.filterCategories = categories;


                // Langkah 2: Gunakan API endpoint yang sudah diupdate dengan stock management filter
                const productRequests = categories.map(category =>
                    nsHttpClient.get(`/api/categories/pos/${category.id}`).toPromise()
                );


                // Langkah 3: Jalankan semua permintaan produk secara paralel
                const productResponses = await Promise.all(productRequests);
           
                // Langkah 4: Gabungkan semua hasil produk
                let combinedProducts = [];
                productResponses.forEach(response => {
                    const productsInCategory = response.products || [];
                    // Filter out ingredients first, then apply stock management filter
                    const nonIngredientProducts = this.filterOutIngredients(productsInCategory);
                    const filteredProducts = this.applyStockManagementFilter(nonIngredientProducts);
                    combinedProducts.push(...filteredProducts);
                });


                // Hapus duplikat
                const uniqueProducts = Array.from(new Map(combinedProducts.map(p => [p.id, p])).values());


                this.allProducts = uniqueProducts;
                this.products = this.allProducts;

                // Auto-focus search input if Force Barcode Reader is enabled
                await this.$nextTick();
                if (this.options.ns_pos_force_autofocus) {
                    this.focusSearchInput();
                    console.log('[Force Barcode] Auto-focused search input after grid initialization');
                }

            } catch (error) {
                nsSnackBar.error(__('Gagal memuat semua data produk.')).subscribe();
                console.error("POS Grid Error:", error);
            } finally {
                this.isLoading = false;
            }
        },


        /**
         * NEW: Apply stock management filter pada client side sebagai backup
         */


        applyStockManagementFilter(products) {
            // Cek apakah stock management filter aktif
            if (this.options.ns_pos_show_products_based_stock_management === true) {
                return products.filter(product => {
                    // Jika stock_management disabled, tampilkan produk (bahkan jika quantity = 0)
                    if (product.stock_management === 'disabled' || product.stock_management === 0) {
                        return true;
                    }
                   
                    // Jika stock_management enabled, hanya tampilkan jika quantity > 0
                    if (product.stock_management === 'enabled' || product.stock_management === 1) {
                        const hasPositiveQuantity = product.unit_quantities &&
                            product.unit_quantities.some(uq => uq.quantity > 0);
                        return hasPositiveQuantity;
                    }
                   
                    // Default: tampilkan produk
                    return true;
                });
            }
           
            // Jika filter tidak aktif, return semua produk
            return products;
        },


        /**
         * NEW: Filter out products that are ingredients (is_ingredient = 1 or true)
         */
        filterOutIngredients(products) {
            return products.filter(product => {
                // Hide products that are marked as ingredients
                // Check for both boolean true and string/number "1"
                const isIngredient = product.is_ingredient === true ||
                                product.is_ingredient === 1 ||
                                product.is_ingredient === "1";
               
                return !isIngredient; // Return products that are NOT ingredients
            });
        },


        /**
         * Update filterProducts method to also apply ingredient filter
         */
        filterProducts(category) {
            // Clear search when filtering by category
            if (this.barcode) {
                this.barcode = '';
            }

            // Clear search timeout
            if (this.searchTimeout) {
                clearTimeout(this.searchTimeout);
            }

            if (category === 'all') {
                this.activeFilterCategory = 'all';
                const nonIngredientProducts = this.filterOutIngredients(this.allProducts);
                this.products = this.applyStockManagementFilter(nonIngredientProducts);
            } else {
                this.activeFilterCategory = category.id;
                const categoryProducts = this.allProducts.filter(p => p.category_id === category.id);
                const nonIngredientProducts = this.filterOutIngredients(categoryProducts);
                this.products = this.applyStockManagementFilter(nonIngredientProducts);
            }
        },


        /**
         *  Stock color class
         */
        stockColorClass(quantity) {
            if (quantity == null) return 'text-slate-400 bg-slate-100 border border-slate-300';
            if (quantity == 0) {
                return 'text-red-600 bg-red-100/60';
            } else if (quantity <= 10) {
                return 'text-yellow-600 bg-yellow-100/60';
            } else {
                return 'text-[#015BB0] bg-[#015BB01A] bg-blue-100/60';
            }  
        },


        /**
         *  Check if product should be displayed based on stock management
         */
        shouldDisplayProduct(product) {
            // Jika stock management filter tidak aktif, tampilkan semua
            if (this.options.ns_pos_show_products_based_stock_management !== true) {
                return true;
            }


            // Jika stock management disabled, tampilkan
            if (product.stock_management === 'disabled' || product.stock_management === 0 ) {
                return true;
            }


            // Jika stock management enabled, cek quantity
            if (product.stock_management === 'enabled' || product.stock_management === 1) {
                return product.unit_quantities &&
                       product.unit_quantities.some(uq => uq.quantity > 0);
            }


            return true;
        },


        // ... methods lainnya tetap sama
        posToggleMerge() {
            POS.set( 'ns_pos_items_merge', ! this.settings.ns_pos_items_merge );
        },


        openSearchPopup() {
            Popup.show( nsPosSearchProductVue );
        },


        hasNoFeatured( product ) {
            return product.galleries && product.galleries.length > 0 && product.galleries.filter( i => i.featured ).length === 0;
        },


        submitSearch( value ) {
            if ( value.length > 0 ) {
                // First try to search in local products
                const localProduct = this.findProductLocally(value);
                if (localProduct) {
                    this.barcode = '';
                    POS.addToCart(localProduct);
                    return;
                }

                // If not found locally, search via API
                const url = nsHooks.applyFilters( 'ns-pos-submit-search-url', `/api/products/search/using-barcode/${ value }`, value );
                nsHttpClient.get( url )
                    .subscribe({
                        next: result => {
                            this.barcode = '';
                            POS.addToCart( result.product );
                        },
                        error: ( error ) => {
                            this.barcode = '';
                            nsSnackBar.error( error.message || __('Product not found') ).subscribe();
                        }
                    });
            }
        },

        findProductLocally(searchValue) {
            if (!searchValue) return null;
            
            const searchTerm = searchValue.toLowerCase().trim();
            
            return this.allProducts.find(product => {
                // Search by name
                if (product.name && product.name.toLowerCase().includes(searchTerm)) {
                    return true;
                }
                
                // Search by barcode
                if (product.barcode && product.barcode.toLowerCase() === searchTerm) {
                    return true;
                }
                
                // Search by SKU
                if (product.sku && product.sku.toLowerCase() === searchTerm) {
                    return true;
                }
                
                // Search in unit quantities barcodes
                if (product.unit_quantities && product.unit_quantities.length > 0) {
                    return product.unit_quantities.some(uq => 
                        uq.barcode && uq.barcode.toLowerCase() === searchTerm
                    );
                }
                
                return false;
            });
        },

        async scanBarcode() {
            try {
                // Check if browser supports camera
                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    nsSnackBar.error(__('Camera access is not supported in this browser')).subscribe();
                    return;
                }

                // Request camera permission
                const stream = await navigator.mediaDevices.getUserMedia({ 
                    video: { 
                        facingMode: 'environment' // Use back camera
                    } 
                });

                // Create barcode scanner popup
                this.showBarcodeScanner(stream);

            } catch (error) {
                console.error('Camera access error:', error);
                
                if (error.name === 'NotAllowedError') {
                    nsSnackBar.error(__('Camera access denied. Please allow camera access and try again.')).subscribe();
                } else if (error.name === 'NotFoundError') {
                    nsSnackBar.error(__('No camera found on this device.')).subscribe();
                } else {
                    nsSnackBar.error(__('Unable to access camera. Please try again.')).subscribe();
                }
            }
        },

        showBarcodeScanner(stream) {
            // Create overlay
            const overlay = document.createElement('div');
            overlay.className = 'fixed inset-0 bg-black bg-opacity-90 z-50 flex flex-col items-center justify-center';
            
            // Create video element
            const video = document.createElement('video');
            video.className = 'w-full h-full max-w-md object-cover rounded-lg';
            video.autoplay = true;
            video.playsInline = true;
            video.srcObject = stream;

            // Create controls
            const controls = document.createElement('div');
            controls.className = 'absolute bottom-4 left-0 right-0 flex justify-center gap-4 px-4';
            
            const closeBtn = document.createElement('button');
            closeBtn.className = 'px-6 py-3 bg-red-600 text-white rounded-lg font-semibold hover:bg-red-700 transition';
            closeBtn.textContent = this.__('Close');
            closeBtn.onclick = () => this.closeBarcodeScanner(overlay, stream);

            const manualBtn = document.createElement('button');
            manualBtn.className = 'px-6 py-3 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition';
            manualBtn.textContent = this.__('Manual Input');
            manualBtn.onclick = () => {
                this.closeBarcodeScanner(overlay, stream);
                this.focusSearchInput();
            };

            // Create instruction text
            const instruction = document.createElement('div');
            instruction.className = 'absolute top-4 left-0 right-0 text-center text-white px-4';
            instruction.innerHTML = `
                <h3 class="text-xl font-bold mb-2">${this.__('Scan Barcode')}</h3>
                <p class="text-sm opacity-90">${this.__('Position the barcode within the camera view')}</p>
            `;

            controls.appendChild(manualBtn);
            controls.appendChild(closeBtn);
            
            overlay.appendChild(instruction);
            overlay.appendChild(video);
            overlay.appendChild(controls);
            
            document.body.appendChild(overlay);

            // Try to use QuaggaJS if available for barcode detection
            this.initBarcodeDetection(video, overlay, stream);
        },

        async initBarcodeDetection(video, overlay, stream) {
            // Simple fallback: allow manual input after showing camera
            // In a real implementation, you would integrate with a barcode scanning library like QuaggaJS
            
            // For now, we'll just show the camera and let user input manually
            // You can integrate with libraries like:
            // - QuaggaJS
            // - ZXing-js
            // - @zxing/library
            
            console.log('Barcode detection initialized. Integrate with scanning library here.');
        },

        closeBarcodeScanner(overlay, stream) {
            // Stop camera stream
            if (stream) {
                stream.getTracks().forEach(track => track.stop());
            }
            
            // Remove overlay
            if (overlay && overlay.parentNode) {
                overlay.parentNode.removeChild(overlay);
            }
        },

        focusSearchInput() {
            this.$nextTick(() => {
                // Try mobile search input first (if visible)
                if (this.visibleSection === 'grid' && this.$refs.searchMobile) {
                    this.$refs.searchMobile.focus();
                    console.log('[Force Barcode] Focused on mobile search input');
                } 
                // Fallback to desktop search input
                else if (this.$refs.search) {
                    this.$refs.search.focus();
                    console.log('[Force Barcode] Focused on desktop search input');
                }
            });
        },

        onSearchInput(event) {
            const value = event.target.value;
            
            // Clear previous timeout
            if (this.searchTimeout) {
                clearTimeout(this.searchTimeout);
            }

            // If empty, show all products
            if (!value || value.trim() === '') {
                this.filterProducts(this.activeFilterCategory === 'all' ? 'all' : this.filterCategories.find(c => c.id === this.activeFilterCategory));
                return;
            }

            // Debounce search for 300ms
            this.searchTimeout = setTimeout(() => {
                this.performSearch(value.trim());
            }, 300);
        },

        performSearch(searchTerm) {
            if (!searchTerm) return;

            const searchTermLower = searchTerm.toLowerCase();
            
            // Filter products based on search term
            const filteredProducts = this.allProducts.filter(product => {
                // Search by name
                if (product.name && product.name.toLowerCase().includes(searchTermLower)) {
                    return true;
                }
                
                // Search by barcode
                if (product.barcode && product.barcode.toLowerCase().includes(searchTermLower)) {
                    return true;
                }
                
                // Search by SKU
                if (product.sku && product.sku.toLowerCase().includes(searchTermLower)) {
                    return true;
                }
                
                // Search in unit quantities barcodes
                if (product.unit_quantities && product.unit_quantities.length > 0) {
                    return product.unit_quantities.some(uq => 
                        (uq.barcode && uq.barcode.toLowerCase().includes(searchTermLower)) ||
                        (uq.unit && uq.unit.name && uq.unit.name.toLowerCase().includes(searchTermLower))
                    );
                }
                
                return false;
            });

            // Apply filters
            const nonIngredientProducts = this.filterOutIngredients(filteredProducts);
            this.products = this.applyStockManagementFilter(nonIngredientProducts);
        },


        checkFocus() {
            // Check if Force Barcode Reader is enabled dan tidak ada popup yang terbuka
            if ( this.options.ns_pos_force_autofocus && 
                 document.querySelectorAll( '.is-popup' ).length === 0 &&
                 !document.querySelector('.ns-box') &&
                 !this.quantityPopupOpen ) { // Don't focus when quantity popup is tracked as open
                
                // Focus on mobile search input if mobile is visible
                if (this.visibleSection === 'grid' && this.$refs.searchMobile) {
                    this.$refs.searchMobile.focus();
                }
                // Focus on desktop search input if desktop is visible  
                else if (this.$refs.search) {
                    this.$refs.search.focus();
                }
            }
        },

        onQuantityPopupOpened() {
            this.quantityPopupOpen = true;
            console.log('[Force Barcode] Quantity popup opened - pausing auto-focus');
        },

        onQuantityPopupClosed() {
            this.quantityPopupOpen = false;
            console.log('[Force Barcode] Quantity popup closed - resuming auto-focus');
            
            // Immediately focus back to search input if Force Barcode Reader is enabled
            if (this.options.ns_pos_force_autofocus && this.visibleSection === 'grid') {
                this.$nextTick(() => {
                    if (this.$refs.searchMobile) {
                        this.$refs.searchMobile.focus();
                    } else if (this.$refs.search) {
                        this.$refs.search.focus();
                    }
                });
            }
        },


// Module-aware addToTheCart: checks module status first and skips recipe validation when Recipes is disabled
async addToTheCart(product) {
    try {
        // Use cached value when available to avoid repeated network calls
        let recipesActive = this.recipesModuleActive;

        if (recipesActive === null) {
            try {
                const mod = await nsHttpClient.get('/api/modules-status/recipes').toPromise();
                recipesActive = mod && mod.status === 'success' && mod.data && mod.data.active === true;
            } catch (e) {
                // If module status check fails, don't cache a negative result to avoid permanently disabling validation
                console.warn('Could not check Recipes module status (transient), will retry later', e);
                recipesActive = false;
            }

            // Cache only when module is active; if inactive or check failed, leave cache null so we retry next time
            if (recipesActive === true) {
                this.recipesModuleActive = true;
            } else {
                this.recipesModuleActive = null;
            }
        }

        if (recipesActive) {
            // Module active: perform recipe availability check
            const response = await nsHttpClient.get(`/api/recipes/${product.id}`).toPromise();

            if (response.status === 'ok' && response.max_units !== null && response.max_units < 1) {
                nsSnackBar.error('Tidak dapat menambahkan produk, bahan baku tidak mencukupi untuk membuat 1 unit.').subscribe();
                return;
            }
        } else {
            // Module inactive or disabled: skip recipe validation
            console.debug('Recipes module inactive — skipping recipe validation for product', product.id);
        }

        POS.addToCart(product);
    } catch (error) {
        // Any unexpected error: log and proceed to add to cart to avoid blocking POS flow
        console.error('Error while checking recipes/module status:', error);
        POS.addToCart(product);
    }
}
    }


   
}
</script>
