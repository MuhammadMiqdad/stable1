<script>
import popupCloser from '~/libraries/popup-closer';
import nsPosCashRegistersActionPopupVue from './ns-pos-cash-registers-action-popup.vue';
import nsPosCashRegistersHistoryVue from './ns-pos-cash-registers-history-popup.vue';
import popupResolver from '~/libraries/popup-resolver';
import { __ } from '~/libraries/lang';
import { nsCurrency } from '~/filters/currency';
import { nsSnackBar } from '~/bootstrap';

export default {
    props: [ 'popup' ],
    mounted() {
        this.settingsSubscriber     =   POS.settings.subscribe( settings => {
            this.settings   =   settings;
        });

        this.popupCloser();

        this.loadRegisterSummary();
    },
    beforeDestroy() {
        this.settingsSubscriber.unsubscribe();
    },
    data() {
        return {
            settings: null,
            settingsSubscriber: null,
            register: {}
        }
    },
    methods: {
        __,
        nsCurrency,
        popupResolver,
        popupCloser,

        loadRegisterSummary() {
            if ( this.settings.register === undefined ) {
                setTimeout( () => {
                    this.popup.close();
                }, 500 );
                
                return nsSnackBar.error( __( 'The register is not yet loaded.' ) ).subscribe();
            }

            nsHttpClient.get( `/api/cash-registers/${this.settings.register.id}` )
                .subscribe( result => {
                    this.register   =   result;
                })
        },

        closePopup() {
            this.popupResolver({
                status: 'error',
                button: 'close_popup'
            });
        },

async closeCashRegister( register ) {
    try {
        const response  =   await new Promise( ( resolve, reject ) => {
            Popup.show( nsPosCashRegistersActionPopupVue, {
                title: __( 'Close Register' ),
                action: 'close',
                identifier: 'ns.cash-registers-closing',
                register,
                resolve, 
                reject
            })
        });

        /**
         * if the register has been successfully
         * closed, we need to delete the registe reference
         */
        POS.unset( 'register' );
        
        // Tampilkan Z-Report setelah register berhasil ditutup
        if (response.status === 'success') {
    console.log('✅ Close register response:', response);
}

try {
    // Sama seperti tombol Print Z-Report
    POS.print.process(
        register.id,
        'z-report',
        { closingBalance: response.closingBalance || response.amount || 0 }
    );
    console.log('🖨 Print triggered');
} catch (e) {
    console.error('❌ Print failed:', e);
}

        
        this.popupResolver({
            button: 'close_register',
            ...response
        });
    } catch( exception ) {
        throw exception;
    }
},

        async cashIn( register ) {
            try {
                const response  =   await new Promise( ( resolve, reject ) => {
                    Popup.show( nsPosCashRegistersActionPopupVue, {
                        title: __( 'Cash In' ),
                        action: 'register-cash-in',
                        register,
                        identifier: 'ns.cash-registers-cashing',
                        resolve, 
                        reject
                    })
                });

                /**
                 * if the register has been successfully
                 * closed, we need to delete the registe reference
                 */
                this.popupResolver({
                    button: 'close_register',
                    ...response
                });
            } catch( exception ) {
                console.log({exception});
            }
        },

        async cashOut( register ) {
            try {
                const response  =   await new Promise( ( resolve, reject ) => {
                    Popup.show( nsPosCashRegistersActionPopupVue, {
                        title: __( 'Cash Out' ),
                        action: 'register-cash-out',
                        register,
                        identifier: 'ns.cash-registers-cashout',
                        resolve, 
                        reject
                    })
                });

                /**
                 * if the register has been successfully
                 * closed, we need to delete the registe reference
                 */
                this.popupResolver({
                    button: 'close_register',
                    ...response
                });
            } catch( exception ) {
                throw exception;
            }
        },

        async historyPopup( register ) {
            try {
                const response  =   await new Promise( ( resolve, reject ) => {
                    Popup.show( nsPosCashRegistersHistoryVue, { resolve, reject, register });
                });
            } catch( exception ) {
                throw exception;
            }
        }
    }
}
</script>
<template>
    <div class="max-w-lg w-full bg-white dark:bg-slate-800 rounded-2xl shadow-2xl overflow-hidden flex flex-col">
        
        <div class="p-6 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between flex-shrink-0">
            <h3 class="text-xl font-bold text-slate-800 dark:text-slate-100">{{ __( 'Opsi Register' ) }}</h3>
            <ns-close-button @click="closePopup()"></ns-close-button>
        </div>

        <div v-if="register.total_sale_amount === undefined || register.balance === undefined" class="flex-grow flex items-center justify-center py-24">
            <ns-spinner border="4" size="20"></ns-spinner>
        </div>
        
        <div v-else class="flex-grow flex flex-col">
            
            <div class="grid grid-cols-2 divide-x divide-slate-200 dark:divide-slate-700 bg-slate-50 dark:bg-slate-900/50 flex-shrink-0">
                <div class="p-6 text-center">
                    <span class="text-sm text-slate-500 dark:text-slate-400">{{ __( 'Total Penjualan' ) }}</span>
                    <p class="text-xl lg:text-3xl  font-bold text-slate-800 dark:text-slate-100">{{ nsCurrency( register.total_sale_amount ) }}</p>
                </div>
                <div class="p-6 text-center">
                    <span class="text-sm text-slate-500 dark:text-slate-400">{{ __( 'Saldo Saat Ini' ) }}</span>
                    <p class="text-xl lg:text-3xl font-bold text-green-600 dark:text-green-500">{{ nsCurrency( register.balance ) }}</p>
                </div>
            </div>

            <div class="p-5 space-y-3 overflow-y-auto">
                <div @click="closeCashRegister( register )" class="flex items-center p-5 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-700 transition-colors cursor-pointer">
                    <div class="flex items-center justify-center h-14 w-14 rounded-full bg-red-100 dark:bg-red-500/20">
                        <i class="las la-sign-out-alt text-3xl text-red-600 dark:text-red-400"></i>
                    </div>
                    <span class="ml-5 text-lg font-semibold text-slate-700 dark:text-slate-200">{{ __( 'Tutup Register' ) }}</span>
                    <i class="las la-angle-right ml-auto text-slate-400"></i>
                </div>

                <div @click="cashIn( register )" class="flex items-center p-5 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-700 transition-colors cursor-pointer">
                    <div class="flex items-center justify-center h-14 w-14 rounded-full bg-green-100 dark:bg-green-500/20">
                        <i class="las la-plus-circle text-3xl text-green-600 dark:text-green-400"></i>
                    </div>
                    <span class="ml-5 text-lg font-semibold text-slate-700 dark:text-slate-200">{{ __( 'Tambah Uang' ) }}</span>
                    <i class="las la-angle-right ml-auto text-slate-400"></i>
                </div>

                <div @click="cashOut( register )" class="flex items-center p-5 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-700 transition-colors cursor-pointer">
                    <div class="flex items-center justify-center h-14 w-14 rounded-full bg-orange-100 dark:bg-orange-500/20">
                        <i class="las la-minus-circle text-3xl text-orange-600 dark:text-orange-400"></i>
                    </div>
                    <span class="ml-5 text-lg font-semibold text-slate-700 dark:text-slate-200">{{ __( 'Keluar Uang' ) }}</span>
                    <i class="las la-angle-right ml-auto text-slate-400"></i>
                </div>
                
                <div @click="historyPopup( register )" class="flex items-center p-5 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-700 transition-colors cursor-pointer">
                    <div class="flex items-center justify-center h-14 w-14 rounded-full bg-blue-100 dark:bg-blue-500/20">
                        <i class="las la-history text-3xl text-blue-600 dark:text-blue-400"></i>
                    </div>
                    <span class="ml-5 text-lg font-semibold text-slate-700 dark:text-slate-200">{{ __( 'Riwayat Transaksi' ) }}</span>
                    <i class="las la-angle-right ml-auto text-slate-400"></i>
                </div>
            </div>
        </div>
    </div>
</template>