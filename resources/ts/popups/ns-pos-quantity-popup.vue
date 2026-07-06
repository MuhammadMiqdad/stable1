<template>
    <div 
        class="ns-box shadow min-h-2/5-screen w-[90vw] md:w-3/5-screen lg:w-2/5-screen xl:w-2/5-screen relative mx-auto my-auto flex flex-col max-h-screen rounded-xl"
        @keydown.capture="handleGlobalKeydown"
        @keyup.capture="handleGlobalKeyup"
        tabindex="-1"
    >
        <div id="loading-overlay" v-if="isLoading" style="background:rgb(202 202 202 / 49%)" class="flex w-full h-full absolute top-0 left-0 items-center justify-center">
            <ns-spinner></ns-spinner>
        </div>
       
        <!-- Header - Fixed -->
        <div class="flex-shrink-0 flex justify-between items-center p-3 sm:p-4 border-b ns-box-header">
            <div>
                <h1 class="text-lg sm:text-xl font-bold text-slate-800 dark:text-white text-center">{{ popup.params.product.name || __('Define Quantity') }}</h1>
            </div>
        </div>


        <!-- Recipe Error Alert - Shows above all content -->
        <div v-if="recipeError" class="absolute top-0 left-0 w-full z-40 p-4">
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg shadow-md flex items-center justify-between">
                <div class="flex items-center">
                    <i class="las la-exclamation-triangle text-xl mr-2"></i>
                    <span class="font-medium">{{ recipeError }}</span>
                </div>
                <button @click="recipeError = null" class="text-red-700 hover:text-red-900">
                    <i class="las la-times"></i>
                </button>
            </div>
        </div>
            
        <!-- Content container - Scrollable -->
        <div class="flex-1 flex flex-col overflow-hidden">
            <!-- Text section - Reduced padding on mobile -->
            <div class="px-2 py-2 sm:px-2 sm:py-2 w-full">
                <p class="text-slate-600 dark:text-slate-300 break-words whitespace-normal text-xs sm:text-sm leading-relaxed">
                    Masukkan jumlah {{ popup.params.product.name || 'produk ini' }} yang ingin dipesan.
                </p>
            </div>
           
            <!-- Screen section - Compact on mobile dengan keyboard input -->
            <div class="mx-3 mb-3 sm:mx-2 sm:mb-2 space-y-2">
                <!-- Display screen yang bisa diketik keyboard -->
                <div class="relative">
                    <input
                        ref="screenInput"
                        v-model="keyboardValue"
                        @input="onKeyboardInput"
                        @keydown="handleInputKeydown"
                        @keyup.enter="defineQuantity(finalValue)"
                        @keyup.esc="closePopup()"
                        @focus="$refs.screenInput.select()"
                        @blur="isUpdatingFromKeyboard = false"
                        type="number"
                        step="any"
                        min="0"
                        :disabled="!isInitialized"
                        class="w-full px-2 py-2 sm:px-1 sm:py-1 rounded bg-blue-50 border-2 border-blue-500 text-right font-bold text-xl sm:text-sm md:text-3xl lg:text-4xl text-blue-700 dark:text-blue-300 focus:outline-none focus:ring-2 focus:ring-blue-400 dark:bg-blue-900/20 dark:border-blue-400"
                        style="background: transparent; appearance: none; -webkit-appearance: none; -moz-appearance: textfield;"
                    >
                    <!-- Hint untuk keyboard input -->
                    <div class="absolute bottom-0 right-2 text-xs text-blue-500/70 pointer-events-none">
                        ⌨️
                    </div>
                </div>
                
                <!-- Hint text -->
                <p class="text-xs text-gray-500 text-center">
                    💡 Ketik langsung di kotak biru atau gunakan numpad di bawah
                </p>
            </div>


            <!-- Numpad section - Flexible -->
            <div class="flex-1 flex flex-col min-h-0">
                <ns-numpad
                    v-if="options.ns_pos_numpad === 'default'"
                    :floating="options.ns_pos_allow_decimal_quantities"
                    @changed="updateQuantity( $event )"
                    @next="defineQuantity( $event )"
                    :value="finalValue"
                    class="flex-1"
                >
                    <template #numpad-footer>
                        <!-- Footer buttons - Compact on mobile -->
                        <div class="w-full flex flex-col sm:flex-row justify-end gap-2 sm:gap-4 mt-3 mb-3 sm:mt-6 sm:mb-6 px-3 sm:px-4 sm:pr-6">
                            <button
                                @click="closePopup()"
                                class="w-full sm:w-[180px] py-3 sm:py-4 md:py-6 rounded-full bg-gray-100 text-blue-700 font-semibold shadow hover:bg-gray-200 transition-transform duration-200 transform hover:-translate-y-1 hover:scale-105 text-xs sm:text-sm border border-gray-300"
                            >
                                {{ __('Batal') }}
                            </button>

                            <button
                                @click="defineQuantity(finalValue)"
                                class="w-full sm:w-[180px] py-3 sm:py-4 md:py-6 rounded-full bg-blue-600 text-white font-semibold shadow hover:bg-blue-700 transition-transform duration-200 transform hover:-translate-y-1 hover:scale-105 text-xs sm:text-sm border border-gray-300"
                            >
                                {{ __('OK') }}
                            </button>
                        </div>
                    </template>
                </ns-numpad>

                <ns-numpad-plus 
                    v-if="options.ns_pos_numpad === 'advanced'" 
                    @changed="updateQuantity( $event )" 
                    @next="defineQuantity( $event )" 
                    @cancel="closePopup()"
                    :value="finalValue"
                    :show-cancel="true"
                    class="flex-1"
                ></ns-numpad-plus>
            </div>
        </div>
    </div>
</template>


<style scoped>
/* Hide number input arrows */
input[type="number"]::-webkit-outer-spin-button,
input[type="number"]::-webkit-inner-spin-button {
    -webkit-appearance: none;
    margin: 0;
}

input[type="number"] {
    -moz-appearance: textfield;
    appearance: textfield;
}

@media (max-width: 640px) {
    .ns-box {
        min-height: 80vh;
        max-height: 90vh;
        width: 90vw;
        margin: 5vh auto;
    }
}

@media (max-height: 700px) {
    .ns-box {
        max-height: 95vh;
    }
}
</style>
<script>
import { nsHttpClient, nsSnackBar } from '~/bootstrap';
import { __ } from '~/libraries/lang';
import popupCloser from '~/libraries/popup-closer';
import nsNumpadVue from '~/components/ns-numpad.vue';
import nsNumpadPlusVue from '~/components/ns-numpad-plus.vue';


export default {
    name: 'ns-pos-quantity-popup',
    props: [ 'popup' ],
    components: {
        nsNumpad: nsNumpadVue,
        nsNumpadPlus: nsNumpadPlusVue
    },
    data() {
        return {
            finalValue: 1,
            displayValue: '1',
            keyboardValue: '1',
            virtualStock: null,
            options: {},
            optionsSubscription: null,
            allSelected: true,
            isLoading: false,
            recipeError: null,
            recipesModuleActive: null,
            isUpdatingFromNumpad: false,
            isUpdatingFromKeyboard: false,
            isInitialized: false,
        }
    },

    mounted() {
        this.optionsSubscription = POS.options.subscribe( options => {
            this.options = options;
        });

        // Emit event ketika quantity popup dibuka untuk menonaktifkan barcode auto-focus
        window.dispatchEvent(new CustomEvent('quantityPopupOpened', {
            detail: { disableBarcodeAutoFocus: true }
        }));
        console.log('[Quantity Popup] Opened - disabled barcode auto focus');

        /**
         * if the quantity is defined, then probably
         * we're already trying to edit an existing product
         */
        if ( this.popup.params.product.quantity ) {
            this.finalValue = this.popup.params.product.quantity;
            this.displayValue = this.popup.params.product.quantity.toString();
            this.keyboardValue = this.popup.params.product.quantity.toString();
        } else {
             // Set initial quantity to 1 if no quantity is defined for a new product
             this.finalValue = 1;
             this.displayValue = '1';
             this.keyboardValue = '1';
        }

        this.popupCloser();
        
        // Auto-focus dengan delay untuk menghindari konflik
        this.$nextTick(() => {
            setTimeout(() => {
                this.isInitialized = true;
                if (this.$refs.screenInput) {
                    this.$refs.screenInput.focus();
                    this.$refs.screenInput.select();
                    console.log('[Quantity Popup] Auto-focused screen input after initialization');
                }
            }, 150); // Tambah delay sedikit untuk memastikan barcode auto-focus sudah dinonaktifkan
        });
    },

    beforeUnmount() {
        // Re-enable barcode auto-focus ketika popup ditutup
        window.dispatchEvent(new CustomEvent('quantityPopupClosed', {
            detail: { enableBarcodeAutoFocus: true }
        }));
        console.log('[Quantity Popup] Closed - re-enabled barcode auto focus');
        
        if (this.optionsSubscription) {
            this.optionsSubscription.unsubscribe();
        }
    },

    methods: {
        __,

        popupCloser,

        closePopup() {
            // Emit event dengan detail untuk re-enable barcode auto-focus
            window.dispatchEvent(new CustomEvent('quantityPopupClosed', {
                detail: { enableBarcodeAutoFocus: true }
            }));
            console.log('[Quantity Popup] Closed via closePopup - re-enabled barcode auto focus');
            
            this.popup.params.reject( false );
            this.popup.close();
        },

        // Method ini dipanggil dari numpad (baik default maupun advanced)
        updateQuantity(quantity) {
            if (this.isUpdatingFromKeyboard) {
                console.log('[Numpad] Ignoring update from numpad - keyboard is updating');
                return;
            }

            this.isUpdatingFromNumpad = true;
            this.recipeError = null;
            this.finalValue = parseFloat(quantity);
            this.displayValue = quantity.toString();
            this.keyboardValue = quantity.toString();
            console.log('[Numpad] Updated quantity to:', quantity);
            
            this.$nextTick(() => {
                this.isUpdatingFromNumpad = false;
            });
        },

        // Method ini hanya untuk keyboard input langsung di kotak biru
        onKeyboardInput(event) {
            // Tambahkan pengecekan apakah popup sudah terinisialisasi
            if (!this.isInitialized) {
                console.log('[Keyboard] Popup not initialized yet, ignoring input');
                return;
            }

            if (this.isUpdatingFromNumpad) {
                console.log('[Keyboard] Ignoring keyboard input - numpad is updating');
                return;
            }

            // Stop event propagation untuk mencegah keyboard input masuk ke komponen lain
            event.stopPropagation();
            event.stopImmediatePropagation();

            this.isUpdatingFromKeyboard = true;
            const value = event.target.value;
            this.recipeError = null;
            
            console.log('[Keyboard] Input value:', value);
            
            if (value === '' || value === null || value === undefined) {
                this.finalValue = 0;
                this.displayValue = '0';
                this.keyboardValue = '0';
            } else {
                const parsedValue = parseFloat(value);
                if (!isNaN(parsedValue) && parsedValue >= 0) {
                    this.finalValue = parsedValue;
                    this.displayValue = value;
                    console.log('[Keyboard] Set finalValue to:', parsedValue);
                }
            }
            
            setTimeout(() => {
                this.isUpdatingFromKeyboard = false;
            }, 50);
        },


        async defineQuantity(quantity) {
            const { product, data } = this.popup.params;
            const parsedQuantity = parseFloat(quantity);

            // Clear any existing recipe error
            this.recipeError = null;

            if (parsedQuantity === 0 || isNaN(parsedQuantity)) {
                this.recipeError = 'Silakan masukkan jumlah yang valid.';
                return;
            }

            // Set loading state for recipe validation
            this.isLoading = true;

            try {
                // Determine if Recipes module is active; use cached value when available
                let recipesActive = this.recipesModuleActive;

                if (recipesActive === null) {
                    try {
                        const mod = await nsHttpClient.get('/api/modules-status/recipes').toPromise();
                        recipesActive = mod && mod.status === 'success' && mod.data && mod.data.active === true;
                    } catch (e) {
                        // If module status check fails, don't cache a negative result
                        console.warn('Could not check Recipes module status (transient), will retry later', e);
                        recipesActive = false;
                    }

                    // Cache only when module is active
                    if (recipesActive === true) {
                        this.recipesModuleActive = true;
                    } else {
                        this.recipesModuleActive = null;
                    }
                }

                if (recipesActive) {
                    // Module active: check recipe capacity
                    const response = await nsHttpClient.get(`/api/recipes/${product.$original().id}`).toPromise();

                    if (response.status === 'ok' && response.max_units !== null) {
                        // Check if requested quantity exceeds production capacity
                        if (parsedQuantity > response.max_units) {
                            this.isLoading = false;
                            this.recipeError = `Bahan baku hanya cukup untuk membuat ${response.max_units} unit.`;
                            return;
                        }
                    }
                } else {
                    // Module inactive: skip recipe validation
                    console.debug('Recipes module inactive — skipping recipe validation in quantity popup for product', product.$original().id);
                }
            } catch (error) {
                console.error("Error checking recipe capacity/module status:", error);
                // On any unexpected error, continue without blocking the user
            }

            this.isLoading = false;

            // Original stock management validation
            if (product.$original().stock_management === 'enabled' && product.$original().type === 'materialized') {
                const holdQuantity = POS.getStockUsage(product.$original().id, data.unit_quantity_id) - (product.quantity || 0);

                if (parsedQuantity > (parseFloat(data.$quantities().quantity) - holdQuantity)) {
                    this.recipeError = `Tidak dapat menambahkan produk, stok tidak mencukupi. Tersisa ${(data.$quantities().quantity - holdQuantity)} unit.`;
                    return;
                }
            }

            this.resolve({ quantity: parsedQuantity });
        },

        resolve( params ) {
            // Emit event ketika quantity popup ditutup via resolve
            window.dispatchEvent(new CustomEvent('quantityPopupClosed', {
                detail: { enableBarcodeAutoFocus: true }
            }));
            console.log('[Quantity Popup] Resolved - re-enabled barcode auto focus');
            
            this.popup.params.resolve( params );
            this.popup.close();
        },

        handleGlobalKeydown(event) {
            // Intercept semua keyboard input dan arahkan ke quantity input
            if (this.isInitialized && this.$refs.screenInput && document.activeElement !== this.$refs.screenInput) {
                // Jika bukan tombol navigasi/kontrol, focus ke input
                if (event.key.length === 1 || event.key === 'Backspace' || event.key === 'Delete') {
                    event.preventDefault();
                    event.stopPropagation();
                    this.$refs.screenInput.focus();
                    
                    // Forward the key event to the input
                    if (event.key.length === 1) {
                        this.$refs.screenInput.value = '';
                        this.keyboardValue = event.key;
                        this.onKeyboardInput({ target: { value: event.key } });
                    }
                }
            }
        },

        handleGlobalKeyup(event) {
            event.stopPropagation();
        },

        handleInputKeydown(event) {
            // Prevent event bubbling untuk input field
            event.stopPropagation();
        },
    },

    watch: {
        // Watcher yang lebih aman
        finalValue(newVal) {
            if (this.isInitialized && !this.isUpdatingFromKeyboard && !this.isUpdatingFromNumpad) {
                const newValString = newVal.toString();
                if (this.keyboardValue !== newValString) {
                    this.keyboardValue = newValString;
                }
            }
        }
    }
}
</script>