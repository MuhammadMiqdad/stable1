<template>
    <div class="h-full w-full py-2">
        <div class="px-2 pb-2" v-if="order">
            <div class="grid grid-cols-2 gap-2">
                <div id="details" class="h-16 flex justify-between items-center border elevation-surface info text-xl md:text-3xl p-2 rounded-md">
                    <span>{{ __( 'Total' ) }} : </span>
                    <span>{{ nsCurrency( order.total ) }}</span>
                </div>
                <div id="discount" @click="toggleDiscount()" class="cursor-pointer h-16 flex justify-between items-center border elevation-surface error text-xl md:text-3xl p-2 rounded-md">
                    <span>{{ __( 'Discount' ) }} : </span>
                    <span>{{ nsCurrency( order.discount ) }}</span>
                </div>
                </div>
        </div>

        <div class="px-4 pb-2">
            <div class="bg-blue-50 rounded-lg p-4 mb-4 flex justify-between items-center text-blue-900">
                <span class="text-2xl font-semibold">Rp</span>
                <span class="text-4xl font-bold tracking-wider">{{ formattedInputValue }}</span>
            </div>

            <div class="grid grid-cols-3 gap-3">
                <div
                    @click="inputValue( key )"
                    :key="index"
                    v-for="(key,index) of keys"
                    class="h-16 flex items-center justify-center bg-white border border-gray-200 rounded-lg text-2xl font-semibold text-gray-700 hover:bg-gray-100 active:bg-gray-200 cursor-pointer focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <span v-if="key.value !== undefined">{{ key.value }}</span>
                    <i v-if="key.icon" class="las text-3xl" :class="key.icon"></i>
                </div>
            </div>

            <div
                @click="makeFullPayment()"
                class="mt-3 hover:bg-green-600 col-span-3 bg-green-500 border-success-tertiary text-2xl text-white border h-16 flex items-center justify-center cursor-pointer rounded-lg">
                {{ __( 'Full Payment' ) }}
            </div>
        </div>
    </div>
</template>

<script>
import { Popup } from '~/libraries/popup';
import nsPosDiscountPopupVue from '~/popups/ns-pos-discount-popup.vue';
import nsPosConfirmPopupVue from '~/popups/ns-pos-confirm-popup.vue';
import { __ } from '~/libraries/lang';
import { nsSnackBar } from '~/bootstrap';
import { nsCurrency } from '~/filters/currency';

export default {
    name: 'sample-payment',
    props: [ 'label', 'identifier' ],
    data() {
        return {
            backValue: '0',
            number: parseInt(
                1 + ( new Array( parseInt( ns.currency.ns_currency_precision ) ) )
                .fill('')
                .map( _ => 0 )
                .join('')
            ),
            order: null,
            settings: {},
            settingsSubscription: null,
            cursor: parseInt( ns.currency.ns_currency_precision ),
            orderSubscription: null,
            allSelected: true,
            // SUSUNAN KEYS SUDAH DIUBAH MENYERUPAI NUMPAD STANDAR
            keys: [
                ...([1,2,3].map( key => ({ identifier: key, value: key }))),
                ...([4,5,6].map( key => ({ identifier: key, value: key }))),
                ...([7,8,9].map( key => ({ identifier: key, value: key }))),
                { identifier: 'backspace', icon : 'la-backspace' },
                { identifier: 0, value: 0 }, 
                { identifier: 'next', icon: 'la-arrow-right' }, // Icon diubah agar lebih sesuai
            ]
        }
    },
    computed: {
        // COMPUTED BARU UNTUK FORMATTING DISPLAY
        formattedInputValue() {
            const value = parseFloat(this.backValue) / this.number;
            if (isNaN(value) || value === 0) {
                return '0';
            }
            return value.toLocaleString('id-ID');
        },
        // Computed lama (amountShortcuts) bisa dihapus jika tidak dipakai
        amountShortcuts() {
            if ( nsShortcuts.ns_pos_amount_shortcut !== null ) {
                return nsShortcuts.ns_pos_amount_shortcut.split( '|' );
            }
            return [];
        }
    },
    mounted() {
        this.orderSubscription  =   POS.order.subscribe( order => {
            this.order  =   order;
        });

        this.settingsSubscription   =   POS.settings.subscribe( settings => {
            this.settings   =   settings;
        })

        /**
         * will bind keyboard event listening
         */
        const numbers   =   ( new Array(10) ).fill('').map( ( v,i ) => i );

        nsHotPress
            .create( 'numpad-keys' )
            .whenVisible([ '.is-popup' ])
            .whenPressed( numbers, ( event, value ) => { this.inputValue({ value: value }); })

        nsHotPress
            .create( 'numpad-backspace' )
            .whenVisible([ '.is-popup' ])
            .whenPressed( 'backspace', () => this.inputValue({ identifier: 'backspace' }))

        nsHotPress
            .create( 'numpad-save' )
            .whenVisible([ '.is-popup' ])
            .whenPressed( 'enter', () => {
                if ( this.backValue === '0' || this.backValue === '' ) {
                    this.$emit( 'submit' );
                } else {
                    this.inputValue({ identifier: 'next' });
                }
            })
    },
    beforeDestroy() {
        nsHotPress.destroy( 'numpad-keys' );
        nsHotPress.destroy( 'numpad-backspace' );
        nsHotPress.destroy( 'numpad-save' );
        
        if (this.orderSubscription) {
            this.orderSubscription.unsubscribe();
        }
        if (this.settingsSubscription) {
            this.settingsSubscription.unsubscribe();
        }
    },
    methods: {
        __,
        nsCurrency,
        toggleDiscount() {
            if ( this.settings.cart_discount !== undefined && this.settings.cart_discount === true ) {
                Popup.show( nsPosDiscountPopupVue, {
                    reference : this.order,
                    type : 'cart',
                    onSubmit : ( response ) => {
                        POS.updateCart( this.order, response );
                    }
                });
            } else {
                return nsSnackBar.error( __( `You're not allowed to add a discount on the cart.` ) ).subscribe();
            }
        },
        makeFullPayment() {
            Popup.show( nsPosConfirmPopupVue, {
                title: __( 'Confirm Full Payment' ),
                message: __( 'A full payment will be made using {paymentType} for {total}' )
                    .replace( '{paymentType}', this.label )
                    .replace( '{total}', nsCurrency( this.order.total ) ),
                onAction: ( action ) => {
                    if ( action ) {
                        const order     =   POS.order.getValue();
                        if ( order.tendered < order.total ) {
                            POS.addPayment({
                                value: this.order.total - order.tendered,
                                identifier: this.identifier,
                                selected: false,
                                label: this.label,
                                readonly: false,
                            });
                        }
                        this.$emit( 'submit' );
                        this.backValue     =   '0';
                    }
                }
            })
        },
        increaseBy( key ) {
            let number    =   parseInt(
                1 + ( new Array( this.cursor ) )
                .fill('')
                .map( _ => 0 )
                .join('')
            );
            this.backValue      =   (( parseFloat( key.value ) * number ) + ( parseFloat( this.backValue ) || 0 ) ).toString();
            this.allSelected    =   false;
        },
        inputValue( key ) {
            if ( key.identifier === 'next' ) {
                if (parseFloat(this.backValue) > 0) {
                    POS.addPayment({
                        value: parseFloat( this.backValue / this.number ),
                        identifier: this.identifier,
                        selected: false,
                        label: this.label,
                        readonly: false,
                    });
                }
                this.backValue     =   '0';
                this.allSelected   =   true; // Reset selection
            } else if ( key.identifier === 'backspace' ) {
                if ( this.allSelected ) {
                    this.backValue      =   '0';
                    this.allSelected    =   false;
                } else {
                    this.backValue      =   this.backValue.slice(0, -1);
                    if (this.backValue === '') {
                        this.backValue = '0';
                        this.allSelected = true; // Kembali ke mode seleksi semua jika kosong
                    }
                }
            } else if ( key.value !== undefined && key.value.toString().match( /^\d+$/ ) ) {
                if ( this.allSelected || this.backValue === '0' ) {
                    this.backValue      =   key.value.toString();
                    this.allSelected    =   false;
                } else {
                    this.backValue      +=  key.value.toString();
                }
            }
        }
    }
}
</script>