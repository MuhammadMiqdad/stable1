<template>
    <!-- Tambahkan ref di cart component -->
    <div id="pos-cart" ref="cartComponent" class="flex-auto flex flex-col font-sans bg-white dark:bg-slate-800 p-2 sm:p-3 md:p-4 rounded-2xl h-full w-full min-w-0 shadow-lg md:shadow-none overflow-hidden border-0">
        
        <header class="flex justify-between items-center mb-3 sm:mb-4 flex-shrink-0">
            <div class="flex items-center lg:hidden min-w-0">
                <button @click="switchTo('grid')" class="p-1 -ml-2 mr-2 rounded-full text-gray-600 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-700 flex-shrink-0"><i class="las la-arrow-left text-lg"></i></button>
                <h1 class="text-base sm:text-lg font-bold text-gray-800 dark:text-slate-100 truncate">Pesanan</h1>
            </div>
            <h1 class="hidden lg:block text-lg xl:text-xl font-bold text-gray-800 dark:text-slate-100">Pesanan</h1>
            
            <button 
                @click="voidOrder" 
                :class="[ products.length > 0 ? 'bg-red-500 hover:bg-red-600 text-white' : 'bg-gray-200 dark:bg-slate-700 text-gray-400 dark:text-slate-500 cursor-not-allowed' ]" 
                :disabled="products.length === 0" 
                class="px-2 sm:px-3 py-1 sm:py-1.5 text-xs font-semibold rounded-lg transition-colors flex-shrink-0"
            >
                <i class="las la-sync"></i> <span class="hidden sm:inline">Atur Ulang</span>
            </button>
        </header>

        <div v-if="!products || products.length === 0" class="flex-grow flex flex-col items-center justify-center text-center text-gray-400 dark:text-slate-500 h-full min-h-[200px]">
            <img src="/images/illustration.svg" alt="Empty Cart" class="w-24 sm:w-32 h-24 sm:h-32 opacity-70 mb-4">
            <h2 class="text-lg sm:text-xl font-bold text-slate-700 dark:text-slate-200 mt-2">Belum Ada Pesanan</h2>
            <p class="text-slate-500 dark:text-slate-400 text-sm mt-1 max-w-xs">Tambahkan produk ke keranjang.</p>
        </div>
        
        <div v-else class="flex flex-col flex-grow min-h-0 overflow-hidden">
            <div class="flex-shrink-0">
                <div class="mb-3 sm:mb-4">
                    <div v-if="order.customer" @click="selectCustomer()" class="flex items-center justify-between cursor-pointer p-1.5 rounded-md bg-slate-50 dark:bg-slate-700/50 hover:bg-slate-100 dark:hover:bg-slate-700 border dark:border-slate-600">
                        <span class="text-sm font-semibold text-gray-800 dark:text-slate-100 truncate">{{ customerName }}</span>
                        <i class="las la-pen text-xs text-gray-500 dark:text-slate-400 flex-shrink-0"></i>
                    </div>
                    <div v-else @click="selectCustomer()" class="flex items-center justify-center border border-dashed border-slate-300 dark:border-slate-600 text-slate-500 dark:text-slate-400 text-xs font-semibold px-2 py-1.5 rounded-md cursor-pointer transition-all hover:border-indigo-500 hover:text-indigo-600 dark:hover:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-900/20">
                        <i class="las la-user-plus mr-1 text-xs"></i>Pilih Pelanggan
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 sm:gap-3 mb-3 sm:mb-4">
                    <button @click="openOrderType()" ref="orderTypeButton" class="w-full p-2 flex items-center justify-between rounded-xl bg-slate-50 dark:bg-slate-700/50 hover:bg-slate-100 dark:hover:bg-slate-700 border dark:border-slate-600 text-left text-xs transition-colors">
                        <div class="min-w-0 flex-1">
                            <!-- <p class="text-gray-500 dark:text-slate-400 text-xs">Tipe Order</p> -->
                            <p class="font-semibold text-gray-800 dark:text-slate-100 text-sm truncate">{{ selectedTypeLabel }}</p>
                        </div>
                        <i class="las la-angle-down text-gray-500 dark:text-slate-400 flex-shrink-0"></i>
                    </button>

                    <button @click="selectTabel()" class="w-full p-2 flex items-center justify-between rounded-xl bg-slate-50 dark:bg-slate-700/50 hover:bg-slate-100 dark:hover:bg-slate-700 border dark:border-slate-600 text-left text-xs transition-colors">
                        <div class="min-w-0 flex-1">
                            <!-- <p class="text-gray-500 dark:text-slate-400 text-xs">Meja</p> -->
                            <p class="font-semibold text-gray-800 dark:text-slate-100 text-sm truncate">{{ selectedTableLabel }}</p>
                        </div>
                        <i class="las la-angle-down text-gray-500 dark:text-slate-400 flex-shrink-0"></i>
                    </button>
                </div>
            </div>

            <div class="border-b border-t border-slate-200 dark:border-slate-700 py-3 flex-grow sm:flex-grow-0 md:flex-grow-0 xl:flex-grow   overflow-y-auto min-h-[2rem] max-h-[40vh] sm:max-h-[30vh] md:max-h-[23vh] xl:max-h-[30vh]">
                <h3 class="text-base font-bold text-gray-600 dark:text-slate-300 mb-3 px-1 md:px-0">Produk</h3>
                <div class="space-y-3 pr-2">
                    <div v-for="(product, index) in products" :key="product.id + '-' + index" class="flex items-center justify-between">
                        <div class="flex-grow min-w-0 pr-2">
                            <p class="font-semibold text-sm text-gray-800 dark:text-slate-100 truncate">{{ product.name }}</p>
                            <div @click="openProductNote(product, index)" class="cursor-pointer">
                                <p v-if="product.note" class="text-xs text-gray-600 dark:text-slate-300 truncate"><i class="las la-sticky-note"></i> Catatan: {{ product.note }}</p>
                                <p v-else class="text-xs text-gray-400 dark:text-slate-500 italic"><i class="las la-plus"></i> Tambah catatan...</p>
                            </div>
                            <div @click="selectServiceProvider(product, index)" class="cursor-pointer mt-1.5">
                                <p v-if="product.service_by && product.service_by.length > 0" class="text-xs text-indigo-600 dark:text-indigo-400 font-semibold truncate flex items-center">
                                    <i class="las la-user-check mr-1"></i> 
                                    Dilayani oleh: {{ product.service_by.map(s => s.name).join(', ') }}
                                </p>
                                <p v-else class="text-xs text-blue-500 dark:text-blue-400 italic hover:underline flex items-center">
                                    <i class="las la-user-plus mr-1"></i> Pilih Staff Pelayan...
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center space-x-1.5 flex-shrink-0 mx-2">
                            <button @click="removeUsingIndex(index)" class="text-gray-400 hover:text-red-500 p-0.5 rounded-full hover:bg-red-50 dark:hover:bg-red-900/50 flex-shrink-0"><i class="las la-trash text-lg"></i></button>
                            <button @click="decrementQuantity(product, index)" :disabled="product.quantity <= 1" class="w-6 h-6 flex items-center justify-center rounded-md bg-gray-200 dark:bg-slate-600 text-gray-800 dark:text-slate-100 font-bold hover:bg-gray-300 dark:hover:bg-slate-500 transition disabled:opacity-50"><i class="las la-minus"></i></button>
                            <span @click="openQuantityPopup(product, index)" class="text-sm font-semibold text-gray-700 dark:text-slate-200 w-6 text-center cursor-pointer hover:bg-blue-100 dark:hover:bg-blue-900/50 rounded px-1 py-0.5 transition-colors">{{ product.quantity }}</span>
                            <button @click="incrementQuantity(product, index)" class="w-6 h-6 flex items-center justify-center rounded-md bg-gray-200 dark:bg-slate-600 text-gray-800 dark:text-slate-100 font-bold hover:bg-gray-300 dark:hover:bg-slate-500 transition"><i class="las la-plus"></i></button>
                        </div>

                        <p @click="openPricePopup(product, index)" class="font-semibold text-gray-800 dark:text-slate-100 text-sm flex-shrink-0 w-20 text-right cursor-pointer hover:bg-blue-100 dark:hover:bg-blue-900/50 rounded px-1 py-0.5 transition-colors">{{ nsCurrency(product.total_price) }}</p>
                    </div>
                </div>
            </div>
            
            <div class="pt-3 sm:pt-4 flex-shrink-0">
                <div class="mb-2 sm:mb-3">
                    <button @click="openAdvancedSettingsPopup()" :disabled="!products || products.length === 0" class="w-full flex justify-center items-center rounded-md py-1.5 sm:py-2 px-2 sm:px-3 text-xs font-medium transition-colors bg-slate-50 dark:bg-slate-700/50 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-600 hover:bg-slate-100 dark:hover:bg-slate-600 disabled:bg-gray-100 dark:disabled:bg-slate-700/30 disabled:text-gray-400 dark:disabled:text-slate-500 disabled:cursor-not-allowed">
                        <i class="las la-cogs mr-1 text-xs flex-shrink-0"></i>
                        <span class="truncate">Diskon & Kupon</span>
                    </button>
                </div>
                <div class="space-y-1 sm:space-y-1.5 text-xs sm:text-sm mb-2 sm:mb-3">
                    <div class="flex justify-between text-gray-600 dark:text-slate-300"><span>Sub Total</span><span class="font-medium text-gray-800 dark:text-slate-100">{{ nsCurrency(order.subtotal) }}</span></div>
                    <div class="flex justify-between text-gray-600 dark:text-slate-300"><span>Pajak %</span><span class="font-medium text-gray-800 dark:text-slate-100">{{ nsCurrency(order.tax_value) }}</span></div>
                    <div class="flex justify-between text-red-500 dark:text-red-400"><span>Diskon</span><span class="font-medium">-{{ nsCurrency(order.discount) }}</span></div>
                </div>
                <div class="border-t border-gray-200 dark:border-slate-700 pt-2 flex justify-between items-center mb-2 sm:mb-3">
                    <span class="text-sm sm:text-base font-bold text-gray-900 dark:text-slate-50">Total</span>
                    <span class="text-lg sm:text-xl font-bold text-indigo-600 dark:text-indigo-400">{{ nsCurrency(order.total) }}</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2" id="cart-bottom-buttons">
                    <component 
                        ref="holdButton"
                        v-if="cartButtons.nsPosHoldButton" 
                        :is="cartButtons.nsPosHoldButton" 
                        :order="order" 
                        :settings="settings" 
                        :disabled="!products || products.length === 0" 
                        class="w-full"
                    ></component>
                    <component 
                        ref="payButton"
                        v-if="cartButtons.nsPosPayButton" 
                        :is="cartButtons.nsPosPayButton" 
                        :order="order" 
                        :settings="settings" 
                        :disabled="!products || products.length === 0" 
                        class="w-full"
                    ></component>
                </div>
            </div>
        </div>

    </div>
</template>
<script lang="ts">
 import { nsHooks, nsSnackBar } from '~/bootstrap';
 import { Popup } from '~/libraries/popup';
 import { nsCurrency } from '~/filters/currency';
 import { __ } from '~/libraries/lang';
 import switchTo from "~/libraries/pos-section-switch";
 import axios from 'axios'; // <-- 1. IMPORT AXIOS
 
 import nsPosPayButton from '~/pages/dashboard/pos/cart-buttons/ns-pos-pay-button.vue';
 import nsPosHoldButton from '~/pages/dashboard/pos/cart-buttons/ns-pos-hold-button.vue';
 import nsPosDiscountButton from '~/pages/dashboard/pos/cart-buttons/ns-pos-discount-button.vue';
 
 import PosConfirmPopup from '~/popups/ns-pos-confirm-popup.vue';
 import nsPosCustomerPopupVue from '~/popups/ns-pos-customer-select-popup.vue';
 import nsPosOrderTypePopupVue from '~/popups/ns-pos-order-type-popup.vue';
 import nsPosNotePopupVue from '~/popups/ns-pos-note-popup.vue';
 import nsPosCouponsLoadPopupVue from '~/popups/ns-pos-coupons-load-popup.vue';
 import nsPosDiscountPopupVue from '~/popups/ns-pos-discount-popup.vue';
 import nsPosQuantityPopupVue from '~/popups/ns-pos-quantity-popup.vue';
 import nsNumpadPopup from '~/popups/ns-numpad-popup.vue';
 import Swal from 'sweetalert2';
 import { ref, markRaw, Ref } from 'vue';
 import { Order } from '~/interfaces/order';
 
 declare const POS: any;
 interface AndroidPrinterInterface {
     sendToPrinter(data: string): void;
 }
 declare global {
     interface Window {
         AndroidPrinter?: AndroidPrinterInterface;
         axios: any; // Deklarasi axios jika sudah ada global
     }
 }
 
 export default {
     name: 'ns-pos-cart',
     components: {
         nsPosPayButton,
         nsPosHoldButton,
         nsPosDiscountButton,
     },
     data() {
         return {
             cartButtons: {},
             defaultCartButtons: {
                 nsPosPayButton: markRaw(nsPosPayButton),
                 nsPosHoldButton: markRaw(nsPosHoldButton),
                 nsPosDiscountButton: markRaw(nsPosDiscountButton),
             },
             settings: {},
             options: {},
             products: [],
             visibleSection: null,
             visibleSectionSubscriber: null,
             orderSubscribe: null,
             productSubscribe: null,
             cartButtonsSubscriber: null,
             settingsSubscribe: null,
             optionsSubscriber: null,
             // jangan pakai ref() atau anotasi Ref di options API data
             order: {} as Order,
             originalPrintProcess: null as Function | null,
         };
     },
     computed: {
         selectedTypeLabel() {
             return (this.order && (this.order as any).type) ? (this.order as any).type.label : 'Pilih Tipe Order';
         },
         selectedTableLabel() {
             return (this.order && (this.order as any).table) ? (this.order as any).table.name : 'Pilih Meja';
         },
         customerName() {
             if (!this.order.customer) {
                 return 'N/A';
             }
             const firstName = this.order.customer.first_name || '';
             const lastName = this.order.customer.last_name || '';
             const fullName = `${firstName} ${lastName}`.trim();
             return fullName || this.order.customer.username;
         },
     },
     mounted() {
        this.orderSubscribe = POS.order.subscribe(order => this.order = ref(order));
        this.productSubscribe = POS.products.subscribe(products => this.products = ref(products));
        this.visibleSectionSubscriber = POS.visibleSection.subscribe(section => this.visibleSection = ref(section));
        this.cartButtonsSubscriber = POS.cartButtons.subscribe(cartButtons => this.cartButtons = cartButtons);
        this.settingsSubscribe = POS.settings.subscribe(settings => this.settings = ref(settings));
        this.optionsSubscriber = POS.options.subscribe(options => this.options = options);
 
        nsHooks.addAction('ns-before-cart-reset', 'ns-pos-cart-buttons', () => {
            POS.cartButtons.next(this.defaultCartButtons);
        });

        nsHooks.addFilter('ns-before-order-creation', 'ns-add-service-by-to-order', (payload) => {
            const currentOrder = POS.order.getValue();
            if (currentOrder && currentOrder.service_by && currentOrder.service_by.length > 0) {
                payload.service_by = currentOrder.service_by;
            }
            return payload;
        });
 
        if (POS && POS.print && POS.print.process) {
            this.originalPrintProcess = POS.print.process;

            POS.print.process = (reference_id: string, documentType: string, mode = 'aloud') => {
                if (documentType === 'sale') {
                    this.$emit('show-print-popup', { 
                        order: this.order, 
                        referenceId: reference_id 
                    });
                } else {
                    if (this.originalPrintProcess) {
                        return this.originalPrintProcess.apply(POS.print, [reference_id, documentType, mode]);
                    }
                }
            };
        } else {
            console.error('Gagal melakukan override fungsi cetak: POS.print.process tidak ditemukan.');
        }

        // Ini adalah praktik yang baik jika axios dikonfigurasi secara global (seperti di Laravel)
        // untuk secara otomatis mengirim header CSRF.
        // window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
     },
     unmounted() {
        this.visibleSectionSubscriber.unsubscribe();
        this.orderSubscribe.unsubscribe();
        this.productSubscribe.unsubscribe();
        this.cartButtonsSubscriber.unsubscribe();
        this.settingsSubscribe.unsubscribe();
        this.optionsSubscriber.unsubscribe();
        nsHooks.removeFilter('ns-before-order-creation', 'ns-add-service-by-to-order'); 
        if (this.originalPrintProcess) {
            POS.print.process = this.originalPrintProcess;
        }
     },
     methods: {
        __,
        nsCurrency,
        switchTo,

        _updateOrderServiceBy() {
            const allProducts = POS.products.getValue();
            const uniqueStaffMap = new Map();

            allProducts.forEach(product => {
                if (product.service_by && Array.isArray(product.service_by)) {
                    product.service_by.forEach(staff => {
                        uniqueStaffMap.set(staff.id, staff);
                    });
                }
            });

            const aggregatedStaff = Array.from(uniqueStaffMap.values());
            const currentOrder = POS.order.getValue();
            const updatedOrder = { ...currentOrder, service_by: aggregatedStaff };
            POS.order.next(updatedOrder);
        },
 
        summarizeCoupons() {
             if ( !this.order.coupons || this.order.coupons.length === 0 ) return 0;
             const coupons = this.order.coupons.map( coupon => coupon.value );
             return coupons.reduce( ( before, after ) => before + after, 0 );
        },
 
        async selectCoupon() {
             try {
                 await new Promise( ( resolve, reject ) => {
                     Popup.show( nsPosCouponsLoadPopupVue, { resolve, reject, order: this.order });
                 })
                 nsSnackBar.success( __( 'Daftar kupon telah diperbarui.' ) ).subscribe();
             } catch( exception ) {
                 if (exception) console.error(exception);
             }
        },
         
        async openDiscountSettings() {
             try {
                 await new Promise((resolve, reject) => {
                     Popup.show(nsPosDiscountPopupVue, {
                         reference: this.order,
                         type: 'cart',
                         resolve, reject,
                         onSubmit: (response) => {
                             POS.updateCart(this.order, response);
                         }
                     });
                 });
                 nsSnackBar.success(__('Diskon keranjang berhasil diperbarui.')).subscribe();
             } catch (exception) {
                 if (exception) {
                     nsSnackBar.error(__('Gagal memperbarui diskon.')).subscribe();
                 }
             }
        },
 
        async openAdvancedSettingsPopup() {
             const { value: action } = await Swal.fire({
                 title: 'Opsi Lanjutan',
                 input: 'radio',
                 inputOptions: { 'discount': 'Gunakan Diskon', 'coupon': 'Gunakan Kupon' },
                 inputValidator: (value) => !value && 'Anda perlu memilih salah satu opsi!',
                 showCancelButton: true,
                 confirmButtonText: 'Lanjutkan <i class="las la-arrow-right"></i>',
                 cancelButtonText: 'Batal',
             });
 
             if (action === 'discount') this.openDiscountSettings();
             else if (action === 'coupon') this.selectCoupon();
        },
 
        voidOrder() {
            Swal.fire({
                title: __( 'Anda Yakin?'),
                text: __( "Anda akan mereset seluruh pesanan di keranjang!"),
                icon: 'warning', showCancelButton: true,
                confirmButtonColor: '#DC2626', cancelButtonColor: '#64748b',
                confirmButtonText: __( 'Ya, Reset Pesanan!'),
                cancelButtonText: __( 'Batal')
            }).then((result) => {
                if (result.isConfirmed) {
                    POS.reset();
                    Swal.fire({
                        title: __( 'Berhasil!'), text: __( 'Pesanan telah berhasil direset.'),
                        icon: 'success', timer: 1500, showConfirmButton: false
                    });
                }
            })
        },
 
        removeUsingIndex( index ) {
            Popup.show( PosConfirmPopup, {
                title: __( 'Konfirmasi Tindakan' ), message: __( 'Apakah Anda yakin ingin menghapus produk ini?' ),
                onAction: ( action ) => {
                    if ( action ) {
                        POS.removeProductUsingIndex( index );
                        this._updateOrderServiceBy();
                        nsSnackBar.success(__( 'Produk telah dihapus.' )).subscribe();
                    }
                }
            });
        },
 
        incrementQuantity(product, index) {
            POS.updateProduct(product, { quantity: product.quantity + 1 }, index);
        },
 
        decrementQuantity(product, index) {
            if (product.quantity > 1) {
                POS.updateProduct(product, { quantity: product.quantity - 1 }, index);
            }
        },

        async openQuantityPopup(product, index) {
            try {
                const response = await new Promise((resolve, reject) => {
                    Popup.show(nsPosQuantityPopupVue, {
                        resolve,
                        reject,
                        product: product,
                        data: {
                            $quantities: () => ({
                                quantity: product.quantity || 1
                            }),
                            unit_quantity_id: product.unit_quantity_id
                        }
                    });
                });

                if (response && response.quantity) {
                    const newQuantity = parseFloat(response.quantity);
                    if (newQuantity > 0 && newQuantity !== product.quantity) {
                        POS.updateProduct(product, { quantity: newQuantity }, index);
                        nsSnackBar.success(__('Jumlah produk berhasil diperbarui.')).subscribe();
                    }
                }
            } catch (exception) {
                // User cancelled or error occurred
                if (exception !== false) {
                    console.error('Error opening quantity popup:', exception);
                    nsSnackBar.error(__('Gagal memperbarui jumlah produk.')).subscribe();
                }
            }
        },

        async openPricePopup(product, index) {
            try {
                const response = await new Promise((resolve, reject) => {
                    Popup.show(nsNumpadPopup, {
                        resolve,
                        reject,
                        value: product.unit_price || product.price || 0
                    });
                });

                if (response) {
                    const newPrice = parseFloat(response);
                    if (newPrice > 0 && newPrice !== product.unit_price) {
                        // Set mode to custom and update unit_price
                        POS.updateProduct(product, { 
                            unit_price: newPrice, 
                            mode: 'custom' 
                        }, index);
                        nsSnackBar.success(__('Harga produk berhasil diperbarui.')).subscribe();
                    }
                }
            } catch (exception) {
                // User cancelled or error occurred
                if (exception !== false) {
                    console.error('Error opening price popup:', exception);
                    nsSnackBar.error(__('Gagal memperbarui harga produk.')).subscribe();
                }
            }
        },
 
        async selectCustomer() {
             Popup.show( nsPosCustomerPopupVue );
        },
        openOrderType() {
             Popup.show( nsPosOrderTypePopupVue );
        },
        selectTabel() {
             this.$emit('show-table-selector');
        },
 
        async openProductNote(product, index) {
             try {
                 const response = await new Promise((resolve, reject) => {
                     Popup.show(nsPosNotePopupVue, { 
                         resolve, reject, note: product.note || '', title: `Catatan untuk ${product.name}`
                     });
                 });
                 POS.updateProduct(product, { note: response.note }, index);
                 nsSnackBar.success('Catatan produk diperbarui.').subscribe();
             } catch (exception) {
                 if (exception !== false) {
                     nsSnackBar.error(exception.message || 'Gagal menambahkan catatan.').subscribe();
                 }
             }
        },

        async selectServiceProvider(product, index) {
            const productId = product.product_id || product.id;
            console.log('selectServiceProvider: product =', product, 'productId =', productId);

            let staffList = [];
            // Ambil staff yang sudah dipilih sebelumnya
            const selectedStaffIds = Array.isArray(product.service_by) ? product.service_by.map(s => s.id) : [];

            try {
                console.log('selectServiceProvider: productId =', productId);

                // Ambil applicable rules untuk produk ini
                let applicable = [];
                try {
                    const appResp = await axios.get(`/api/commissions/applicable/${productId}`);
                    applicable = appResp.data?.data || appResp.data || [];
                    console.debug('applicable commissions:', applicable);
                } catch (e) {
                    console.warn('Gagal mengambil applicable commissions', e);
                    applicable = [];
                }

                // jika tidak ada aturan applicable, hentikan
                if (!applicable || applicable.length === 0) {
                    nsSnackBar.info('Produk ini tidak memiliki aturan komisi (kategori/aturan tidak sesuai).').subscribe();
                    return;
                }

                const applicableIds = Array.isArray(applicable)
                    ? applicable.map(a => a.commission_id || a.id || (a.commission && a.commission.id)).filter(Boolean)
                    : [];

                // ambil staff dari endpoint khusus (jika tersedia) atau fallback
                let commissionStaff = [];
                try {
                    const resp = await axios.get(`/api/commissions/staff-for-product/${productId}`);
                    commissionStaff = resp.data?.data || [];
                } catch (e) {
                    console.warn('staff-for-product endpoint failed, falling back to generic staff list', e);
                    commissionStaff = [];
                }

                let allStaff = [];
                try {
                    const response = await axios.get('/api/users/get-staff');
                    allStaff = response.data?.data || [];
                } catch (e) {
                    console.warn('generic staff endpoint failed', e);
                    allStaff = [];
                }

                const sourceStaff = (commissionStaff && commissionStaff.length > 0) ? commissionStaff : allStaff;

                // helper: normalisasi roles -> array string
                const normalizeRoles = (r) => {
                    if (!r) return [];
                    if (!Array.isArray(r)) r = String(r).split(',').map(x => x.trim());
                    return r.map(x => {
                        if (typeof x === 'object' && x !== null) return String(x.id ?? x.name ?? x.slug ?? '').toLowerCase();
                        return String(x).toLowerCase();
                    }).filter(Boolean);
                };

                const roleMatch = (allowed, staffRoles) => {
                    const a = normalizeRoles(allowed);
                    if (!a.length) return true;
                    const s = normalizeRoles(staffRoles);
                    if (!s.length) return false;
                    return a.some(x => s.includes(x));
                };

                // helper: pilih komisi terbaik untuk staff & produk
                const chooseCommission = (commissions = [], prod, staff) => {
                    if (!commissions || commissions.length === 0) return null;
                    const prodCat = prod.category_id || prod.category?.id || prod.category || null;

                    // prefer commission yang eksplisit terkait kategori produk
                    const byCategory = commissions.find(c => {
                        const cats = c.category_id ? [c.category_id] : (c.categories || c.product_categories || []);
                        if (!cats) return false;
                        const arr = Array.isArray(cats) ? cats : String(cats).split(',').map(x=>x.trim());
                        return prodCat && arr.map(x=>String(x)).includes(String(prodCat));
                    });
                    if (byCategory) return byCategory;

                    // prefer commission yang allowed_roles cocok dengan staff
                    const byRole = commissions.find(c => {
                        const allowed = c.allowed_roles || c.roles || c.role_ids || c.role || [];
                        return roleMatch(allowed, staff.roles || staff.role || []);
                    });
                    if (byRole) return byRole;

                    // fallback: pilih value terbesar (lebih menguntungkan)
                    const numeric = commissions.map(c => ({c, v: Number(c.value || c.amount || 0)})).sort((a,b)=>b.v-a.v);
                    return numeric.length ? numeric[0].c : commissions[0];
                };

                // filter dan pilih komisi per staff hanya yang applicable
                staffList = sourceStaff.map(s => {
                    const rawComms = s.commissions || [];
                    const filtered = rawComms.filter(comm => {
                        const commId = comm.id || comm.commission_id || comm.commission?.id;
                        if (!commId) return false;
                        // harus termasuk di applicableIds
                        if (applicableIds && applicableIds.length > 0 && !applicableIds.includes(commId)) return false;
                        // cek role match jika rule punya allowed_roles
                        const allowed = comm.allowed_roles || comm.roles || comm.role_ids || comm.role || [];
                        if (allowed && Array.isArray(allowed) && allowed.length > 0) {
                            if (!roleMatch(allowed, s.roles || s.role)) return false;
                        }
                        return true;
                    });

                    const chosen = chooseCommission(filtered, product, s);
                    return { ...s, commissions: filtered, _auto_selected_commission: chosen ? (chosen.id || chosen.commission_id || chosen.commission?.id) : null };
                }).filter(s => s.commissions && s.commissions.length > 0);

                if (!staffList || staffList.length === 0) {
                    nsSnackBar.info('Tidak ada staf yang cocok dengan aturan komisi produk ini.').subscribe();
                    return;
                }

                // buat HTML menampilkan preview + komisi yg otomatis terpilih jelas
                    const staffCheckboxHTML = staffList.map(staff => {
                        const roleText = staff.roles && staff.roles.length > 0 ? ` (${staff.roles.join(', ')})` : '';
                        const hasCommission = staff.commissions && staff.commissions.length > 0;
                        const autoId = staff._auto_selected_commission;
                        let commissionPreview = '';
                        if (hasCommission) {
                            commissionPreview = staff.commissions.map(comm => {
                                const isAuto = (comm.id || comm.commission_id || comm.commission?.id) === autoId;
                                const label = `${comm.name || comm.title || 'Komisi'}`;
                                return `<div class="text-xs ${isAuto ? 'text-green-700 font-semibold' : 'text-green-600'} mt-1">
                                            ${isAuto ? ' ' : '• '} ${label}
                                        </div>`;
                            }).join('');
                        }
                        // Cek apakah staff ini sudah dipilih sebelumnya
                        const checked = selectedStaffIds.includes(staff.id) ? 'checked' : '';
                        return `
                        <div class="staff-item p-4 border-b border-gray-200 last:border-b-0 ${hasCommission ? 'bg-green-50' : ''}">
                            <div class="flex items-start">
                                <input type="checkbox" class="staff-checkbox form-checkbox h-5 w-5 text-indigo-600 mt-1" id="staff_${staff.id}" value="${staff.id}" ${checked} />
                                <div class="ml-3 flex-1">
                                    <label for="staff_${staff.id}" class="text-lg font-semibold text-gray-700 cursor-pointer">${staff.name}${roleText}</label>
                                    ${commissionPreview}
                                </div>
                                ${hasCommission ? '<span class="ml-2 px-2 py-1 text-xs bg-green-100 text-green-800 rounded-full">Komisi</span>' : ''}
                            </div>
                        </div>
                        `;
                    }).join('');

                const { value: selectedStaffIdsResult } = await Swal.fire({
                    title: `Pilih Staff untuk ${product.name}`,
                    html: `
                        <div style="max-height:400px;overflow:auto;">
                            <div class="mb-4 p-3 bg-blue-50 rounded-lg">
                                <p class="text-sm text-blue-800"><strong>Petunjuk:</strong> Komisi akan dipilih otomatis berdasarkan kategori produk & role. Perhatikan label "Terpilih otomatis".</p>
                            </div>
                            ${staffCheckboxHTML}
                        </div>
                    `,
                    focusConfirm: false,
                    preConfirm: () => {
                        const checkedBoxes = Swal.getPopup().querySelectorAll('input[type="checkbox"]:checked');
                        const values = Array.from(checkedBoxes).map(cb => (cb as HTMLInputElement).value);
                        if (values.length === 0) {
                            Swal.showValidationMessage('Anda harus memilih minimal satu staf!');
                            return false;
                        }
                        return values.map(id => parseInt(id));
                    },
                    showCancelButton: true,
                    cancelButtonText: 'Batal',
                    confirmButtonText: 'Pilih & Simpan',
                    width: '600px'
                });

                if (selectedStaffIdsResult && selectedStaffIdsResult.length > 0) {
                    const selectedStaff = staffList.filter(staff => selectedStaffIdsResult.includes(staff.id));
                    POS.updateProduct(product, { service_by: selectedStaff }, index);
                    this._updateOrderServiceBy();
                    nsSnackBar.success(`Staff untuk "${product.name}" telah diatur.`).subscribe();

                    // Kirim ke backend; backend akan menghitung berdasarkan selected rules
                    this.calculateAndPostCommission(selectedStaff, product);
                }

            } catch (error) {
                console.error(error);
                const message = error.response?.data?.message || error.message || __('Terjadi kesalahan saat memproses data staff.');
                nsSnackBar.error(message).subscribe();
            }
        },

        // highlight-start
        async calculateAndPostCommission(staffList, product) {
                // Hapus komisi lama untuk produk dan order ini, kecuali staff yang masih dipilih
                try {
                    await axios.delete('/api/nexopos-orders-commissions', {
                        data: {
                            order_id: orderId,
                            product_id: product.product_id || product.id,
                            exclude_user_ids: staffList.map(s => s.id)
                        },
                        withCredentials: true
                    });
                } catch (error) {
                    console.warn('Gagal menghapus komisi lama:', error);
                }
            console.log('calculateAndPostCommission called with staffList:', staffList, 'product:', product);

            try {
                const productId = product.product_id || product.id;
                console.log('Using productId:', productId);

                if (!productId) {
                    console.error('Product ID is missing or invalid:', product);
                    nsSnackBar.error('Product ID tidak valid. Tidak dapat menghitung komisi.').subscribe();
                    return;
                }

                const payload = {
                    product_id: productId,
                    unit_price: product.unit_price || product.price || (product.total_price / product.quantity) || 0,
                    quantity: product.quantity || 1,
                    staff_ids: staffList.map(s => s.id),
                };

                console.log('Payload to /api/commissions/calculate:', payload);

                const calcResp = await axios.post('/api/commissions/calculate', payload, { withCredentials: true });
                const results = calcResp.data.data || [];
                console.log('Calculated results:', results);

                // Pastikan setiap staff yang dipilih dapat data komisi
                const currentOrder = POS.order.getValue();
                let orderId = currentOrder?.id || null;
                if (!orderId) {
                    orderId = Math.floor(Math.random() * 200) + 1;
                }

                // Buat map hasil komisi dari backend
                const resultMap = new Map();
                results.forEach(r => {
                    resultMap.set(r.user_id, r.commissions);
                });

                await Promise.all(staffList.map(async staff => {
                    const commissions = resultMap.get(staff.id) || [];
                    if (commissions.length === 0) {
                        // Jika tidak ada komisi, tetap buat data komisi 0
                        const commissionData = {
                            name: `${product.name} - Komisi`,
                            value: 0,
                            user_id: staff.id,
                            order_id: orderId,
                            author: staff.id,
                            commission_id: null,
                            created_at: new Date().toISOString(),
                            updated_at: new Date().toISOString(),
                        };
                        try {
                            await axios.post('/api/nexopos-orders-commissions', commissionData, { withCredentials: true });
                        } catch (postErr) {
                            console.error('Gagal menyimpan komisi:', postErr);
                        }
                    } else {
                        await Promise.all(commissions.map(async commission => {
                            const commissionData = {
                                name: `${product.name} - ${commission.name}`,
                                value: commission.amount,
                                user_id: staff.id,
                                order_id: orderId,
                                author: staff.id,
                                commission_id: commission.id,
                                created_at: new Date().toISOString(),
                                updated_at: new Date().toISOString(),
                            };
                            try {
                                await axios.post('/api/nexopos-orders-commissions', commissionData, { withCredentials: true });
                            } catch (postErr) {
                                console.error('Gagal menyimpan komisi:', postErr);
                            }
                        }));
                    }
                }));

            } catch (error) {
                console.error('Gagal menghitung komisi:', error);
                const message = error.response?.data?.message || error.message || 'Gagal menghitung komisi.';
                nsSnackBar.error(message).subscribe();
            }
        },
        // highlight-end

        calculateCommissionValue(product) {
            const commissionPercentage = 5; 
            const commissionValue = (product.total_price * commissionPercentage) / 100;
            return commissionValue;
        },

        // Tambahkan method baru jika belum ada
        holdOrder() {
            try {
                // Cek apakah POS punya method holdOrder
                if (typeof POS !== 'undefined' && POS && typeof POS.holdOrder === 'function') {
                    POS.holdOrder(); // Jika ada, gunakan ini
                    nsSnackBar.success('Order di-hold.').subscribe();
                } else {
                    // Fallback: Simpan order ke localStorage sebagai draft
                    const currentOrder = POS.order.getValue();
                    if (currentOrder && currentOrder.products && currentOrder.products.length > 0) {
                        const draftKey = `pos_draft_${Date.now()}`;
                        localStorage.setItem(draftKey, JSON.stringify(currentOrder));
                        nsSnackBar.success('Order disimpan sebagai draft.').subscribe();
                        
                        // Opsional: Reset cart setelah hold
                        POS.reset();
                    } else {
                        nsSnackBar.info('Tidak ada order untuk di-hold.').subscribe();
                    }
                }
            } catch (error) {
                console.error('Error holding order:', error);
                nsSnackBar.error('Gagal hold order.').subscribe();
            }
        },

        openShipping() {
            // Implementasi open shipping popup
            // Misalnya, gunakan Popup.show untuk shipping popup
            nsSnackBar.info('Shipping popup belum diimplementasikan.').subscribe();
        },

        openNote() {
            // Jika belum ada, tambahkan global note
            nsSnackBar.info('Global note belum diimplementasikan.').subscribe();
        },

        // New: try to trigger hold button action with multiple fallbacks + improved DOM click
        async triggerHold() {
            try {
                const btnComp: any = (this.$refs && (this.$refs as any).holdButton) ? (this.$refs as any).holdButton : null;
                console.log('triggerHold: btnComp', btnComp);

                if (!btnComp) {
                    console.warn('triggerHold: holdButton ref not found, fallback to holdOrder');
                    return this.holdOrder();
                }

                // 0) attempt root $el click + dispatch synthetic event
                const rootEl = btnComp.$el;
                if (rootEl) {
                    try {
                        console.log('triggerHold: trying root $el.click() / dispatchEvent');
                        if (typeof rootEl.click === 'function') rootEl.click();
                        rootEl.dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true }));
                        // Also try pointerdown/up sequence
                        rootEl.dispatchEvent(new PointerEvent('pointerdown', { bubbles: true }));
                        rootEl.dispatchEvent(new PointerEvent('pointerup', { bubbles: true }));
                        // give child a moment
                        await new Promise(r => setTimeout(r, 50));
                    } catch (e) {
                        console.warn('triggerHold: root click/dispatch failed', e);
                    }

                    // 0b) try to find an actual button inside the component and click it
                    try {
                        const innerBtn = rootEl.querySelector && (rootEl.querySelector('button, [role="button"], .btn') || rootEl.querySelector('[data-action="hold"]'));
                        if (innerBtn) {
                            console.log('triggerHold: clicking inner button element');
                            if (!innerBtn.disabled) {
                                if (typeof innerBtn.click === 'function') innerBtn.click();
                                innerBtn.dispatchEvent(new MouseEvent('click', { bubbles: true }));
                                await new Promise(r => setTimeout(r, 50));
                                // if action happened, return
                                return;
                            } else {
                                console.log('triggerHold: inner button is disabled');
                            }
                        }
                    } catch (e) {
                        console.warn('triggerHold: inner button click failed', e);
                    }
                }

                // 1) try common named methods on the proxy
                const tryNames = ['trigger', 'triggerHold', 'handleClick', 'onClick', 'click', 'hold', 'holdOrder'];
                for (const name of tryNames) {
                    if (typeof btnComp[name] === 'function') {
                        console.log(`triggerHold: calling btnComp.${name}()`);
                        try { await btnComp[name](); return; } catch (e) { console.warn(`triggerHold: btnComp.${name}() failed`, e); }
                    }
                }

                // 2) try exposed methods (Vue 3)
                const internal = (btnComp && btnComp.$ && btnComp.$.exposed) ? btnComp.$.exposed : (btnComp?.$?.exposed || null);
                if (internal) {
                    console.log('triggerHold: exposed methods', Object.keys(internal));
                    for (const key of Object.keys(internal)) {
                        if (/hold|trigger|click/i.test(key) && typeof internal[key] === 'function') {
                            console.log(`triggerHold: calling exposed.${key}()`);
                            try { await internal[key](); return; } catch (e) { console.warn(`triggerHold: exposed.${key}() failed`, e); }
                        }
                    }
                }

                // 3) emit events that child might listen for
                try {
                    console.log('triggerHold: emitting click/hold events');
                    if (typeof btnComp.$emit === 'function') {
                        btnComp.$emit('click');
                        btnComp.$emit('hold');
                        btnComp.$emit('trigger');
                        await new Promise(r => setTimeout(r, 50));
                    }
                } catch (e) { console.warn('triggerHold: $emit failed', e); }

                // 4) final fallback: call cart component's holdOrder
                console.warn('triggerHold: falling back to cart.holdOrder()');
                if (typeof (this as any).holdOrder === 'function') {
                    (this as any).holdOrder();
                    return;
                }

                nsSnackBar.info('Tidak dapat memicu Hold Order.').subscribe();
            } catch (err) {
                console.error('triggerHold error', err);
                nsSnackBar.error('Gagal menjalankan Hold.').subscribe();
            }
        },

        // New: try to trigger pay button action with multiple fallbacks + improved DOM click
        async triggerPay() {
            try {
                const btnComp: any = (this.$refs && (this.$refs as any).payButton) ? (this.$refs as any).payButton : null;
                console.log('triggerPay: btnComp', btnComp);

                if (!btnComp) {
                    console.warn('triggerPay: payButton ref not found, trying fallback methods');
                } else {
                    // attempt root $el click + dispatch synthetic events
                    const rootEl = btnComp.$el;
                    if (rootEl) {
                        try {
                            console.log('triggerPay: trying root $el.click() / dispatchEvent');
                            if (typeof rootEl.click === 'function') rootEl.click();
                            rootEl.dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true }));
                            rootEl.dispatchEvent(new PointerEvent('pointerdown', { bubbles: true }));
                            rootEl.dispatchEvent(new PointerEvent('pointerup', { bubbles: true }));
                            await new Promise(r => setTimeout(r, 50));
                        } catch (e) {
                            console.warn('triggerPay: root click/dispatch failed', e);
                        }

                        // try to find an actual inner button and click it
                        try {
                            const innerBtn = rootEl.querySelector && (rootEl.querySelector('button, [role="button"], .btn') || rootEl.querySelector('[data-action="pay"], [data-action="proceed"]'));
                            if (innerBtn) {
                                console.log('triggerPay: clicking inner button element');
                                if (!innerBtn.disabled) {
                                    if (typeof innerBtn.click === 'function') innerBtn.click();
                                    innerBtn.dispatchEvent(new MouseEvent('click', { bubbles: true }));
                                    await new Promise(r => setTimeout(r, 50));
                                    return;
                                } else {
                                    console.log('triggerPay: inner button is disabled');
                                }
                            }
                        } catch (e) {
                            console.warn('triggerPay: inner button click failed', e);
                        }
                    }

                    // try common named methods on the proxy
                    const tryNames = ['trigger', 'triggerPay', 'proceed', 'proceedPayment', 'pay', 'payOrder', 'handleClick', 'onClick', 'click'];
                    for (const name of tryNames) {
                        if (typeof btnComp[name] === 'function') {
                            console.log(`triggerPay: calling btnComp.${name}()`);
                            try { await btnComp[name](); return; } catch (e) { console.warn(`triggerPay: btnComp.${name}() failed`, e); }
                        }
                    }

                    // try exposed methods (Vue 3)
                    const internal = (btnComp && btnComp.$ && btnComp.$.exposed) ? btnComp.$.exposed : (btnComp?.$?.exposed || null);
                    if (internal) {
                        console.log('triggerPay: exposed methods', Object.keys(internal));
                        for (const key of Object.keys(internal)) {
                            if (/pay|proceed|trigger|click/i.test(key) && typeof internal[key] === 'function') {
                                console.log(`triggerPay: calling exposed.${key}()`);
                                try { await internal[key](); return; } catch (e) { console.warn(`triggerPay: exposed.${key}() failed`, e); }
                            }
                        }
                    }

                    // emit events that child might listen for
                    try {
                        console.log('triggerPay: emitting click/proceed events');
                        if (typeof btnComp.$emit === 'function') {
                            btnComp.$emit('click');
                            btnComp.$emit('proceed');
                            btnComp.$emit('pay');
                            await new Promise(r => setTimeout(r, 50));
                        }
                    } catch (e) { console.warn('triggerPay: $emit failed', e); }
                }
            } catch (err) {
                console.error('triggerPay error', err);
                nsSnackBar.error('Gagal menjalankan Pay.').subscribe();
            }
        },

        // New: try to trigger order type button (open selector) with fallbacks
        async triggerOrderType() {
            try {
                const refEl: any = (this.$refs && (this.$refs as any).orderTypeButton) ? (this.$refs as any).orderTypeButton : null;
                console.log('triggerOrderType: refEl', refEl);

                if (refEl) {
                    try {
                        // native click
                        if (typeof refEl.click === 'function') {
                            refEl.click();
                        }
                        refEl.dispatchEvent && refEl.dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true }));
                        // small delay to let UI react
                        await new Promise(r => setTimeout(r, 50));
                        return;
                    } catch (e) {
                        console.warn('triggerOrderType: direct click failed', e);
                    }
                }

                // fallback: call openOrderType method
                if (typeof (this as any).openOrderType === 'function') {
                    (this as any).openOrderType();
                    return;
                }

                nsSnackBar.info('Tidak dapat membuka Order Type.').subscribe();
            } catch (err) {
                console.error('triggerOrderType error', err);
                nsSnackBar.error('Gagal membuka Order Type.').subscribe();
            }
        },
    }
 }
</script>

<style scoped>
/* Enhanced responsiveness for tablets and mobile devices */
@media (max-width: 640px) {
    #pos-cart {
        height: 100vh !important;
        max-height: 100vh !important;
        padding: 0.5rem !important;
        overflow: hidden;
        border-radius: 0 !important;
        background-color: white !important;
        box-shadow: none !important;
        border: none !important;
    }
    
    /* Force white background on dark mode in mobile */
    .dark #pos-cart {
        background-color: rgb(30 41 59) !important; /* slate-800 */
    }
}

/* Tablet portrait optimizations */
@media (min-width: 640px) and (max-width: 1024px) {
    #pos-cart {
        max-width: none !important;
        width: 100% !important;
        min-height: 100vh;
        overflow: auto;
        background-color: white !important;
        box-shadow: none !important;
        border: none !important;
    }
    
    /* Force proper background on dark mode for tablets */
    .dark #pos-cart {
        background-color: rgb(30 41 59) !important; /* slate-800 */
    }
    
    .flex-auto {
        flex: 1 1 auto !important;
        min-width: 0 !important;
    }
    
    /* Ensure button text doesn't wrap on tablets */
    button span {
        white-space: nowrap;
    }
}

/* Large tablet landscape adjustments */
@media (min-width: 1024px) and (max-width: 1280px) {
    #pos-cart {
        max-width: 100% !important;
        width: 100% !important;
        background-color: white !important;
    }
    
    /* Force proper background on dark mode for large tablets */
    .dark #pos-cart {
        background-color: rgb(30 41 59) !important; /* slate-800 */
    }
}

/* Flutter WebView specific fixes */
@media screen and (max-device-width: 1024px) {
    #pos-cart {
        background-color: white !important;
        box-shadow: none !important;
        border: none !important;
    }
    
    .dark #pos-cart {
        background-color: rgb(30 41 59) !important; /* slate-800 */
    }
    
    /* Remove any gray overlays or backgrounds */
    * {
        background-color: inherit !important;
    }
    
    /* Ensure container has solid background */
    .flex-auto, .flex-col, .overflow-hidden {
        background-color: transparent !important;
    }
}

/* Prevent horizontal overflow */
.truncate {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

/* Ensure proper scrolling behavior */
.overflow-y-auto {
    overscroll-behavior: contain;
    -webkit-overflow-scrolling: touch;
}

/* Commission Selection Styles */
.commission-selection-popup .swal2-html-container {
    padding: 1rem !important;
}

.staff-item {
    transition: all 0.2s ease;
}

.staff-item:hover {
    background-color: rgba(59, 130, 246, 0.05) !important;
}

.commission-options {
    margin-top: 0.5rem;
}

.commission-options input[type="radio"] {
    margin-right: 0.5rem;
}

.commission-options label {
    cursor: pointer;
    font-weight: 500;
}
</style>