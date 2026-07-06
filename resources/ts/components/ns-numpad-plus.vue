<template>
    <div id="numpad-holder" class="border-t border-numpad-edge">
        <!-- Header dengan judul dinamis -->
        <div v-if="title" class="bg-gray-50 dark:bg-gray-800 px-4 py-3 border-b border-numpad-edge">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-200">{{ title }}</h3>
        </div>

        <!-- Loop untuk setiap baris key -->
        <div v-for="(keys, index) of keyRows" :key="index">
            <div
                id="numpad-row"
                :class="[
                    keys.length === 2 ? 'grid grid-cols-2' : 'grid grid-cols-3',
                    'grid-flow-row text-lg border-r border-numpad-edge'
                ]"
            >
                <div 
                    @click="inputValue(key)"
                    :key="keyIndex"
                    v-for="(key, keyIndex) of keys"
                    :class="[
                        keys.length === 1 ? 'col-span-3' : '',
                        key.identifier === 'backspace' || key.identifier === '.' 
                            ? 'bg-slate-100 dark:bg-slate-700' : '',
                        key.identifier === 'next' 
                            ? 'bg-blue-100 hover:bg-blue-200 text-blue-600' : '',
                        key.identifier === 'cancel' 
                            ? 'bg-red-100 hover:bg-red-200 text-red-600' : ''
                    ]"
                    class="select-none ns-numpad-key border-l border-b lg:h-22 h-20 sm:h-22 font-bold flex items-center justify-center cursor-pointer text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-600 transition-colors duration-200"
                >
                    <!-- Tampilkan label untuk tombol 'next' dan 'cancel' -->
                    <span v-if="key.identifier === 'next'">{{ key.label || 'OK' }}</span>
                    <span v-else-if="key.identifier === 'cancel'">{{ key.label || 'Batal' }}</span>

                    <!-- Icon jika ada dan bukan next/cancel -->
                    <i v-else-if="key.icon" class="las" :class="key.icon"></i>

                    <!-- Tampilkan angka atau tanda -->
                    <span v-else-if="key.value !== undefined">{{ key.value }}</span>
                </div>
            </div>
        </div>

        <slot name="numpad-footer"></slot>
    </div>
</template>

<script>
import { __ } from '~/libraries/lang';

export default {
    name: 'ns-numpad-plus',
    props: [ 'value', 'currency', 'limit', 'title' ],
    data() {
    return {
        order: null,
        cursor: parseInt(ns.currency.ns_currency_precision),
        orderSubscription: null,
        allSelected: true,
        keyRows: [
            // Baris 1: 7, 8, 9
            [7,8,9].map(key => ({ identifier: key, value: key })),
            // Baris 2: 4, 5, 6
            [4,5,6].map(key => ({ identifier: key, value: key })),
            // Baris 3: 1, 2, 3
            [1,2,3].map(key => ({ identifier: key, value: key })),
            // Baris 4: ., 0, backspace
            [
                { identifier: '.', value: '.' },
                { identifier: 0, value: 0 },
                { identifier: 'backspace', icon: 'la-arrow-left' }
            ],
            // Baris 5: Cancel dan Ok (next)
            [
                { identifier: 'cancel', label: 'Batal' },
                { identifier: 'next', label: 'OK' }
            ]
        ]
    }
},
    mounted() {
        /**
         * will bind keyboard event listening
         */
        const numbers   =   ( new Array(10) ).fill('').map( ( v,i ) => i );

        nsHotPress
            .create( 'numpad-keys' )
            .whenVisible([ '.is-popup' ])
            .whenPressed( numbers, ( event, value ) => {
                this.inputValue({ value });
            })

        nsHotPress
            .create( 'numpad-backspace' )
            .whenVisible([ '.is-popup' ])
            .whenPressed( 'backspace', () => this.inputValue({ identifier: 'backspace' }))

        nsHotPress
            .create( 'numpad-increase' )
            .whenVisible([ '.is-popup' ])
            .whenPressed( '+', () => this.increaseBy({ value: 1 }))

        nsHotPress
            .create( 'numpad-dot' )
            .whenVisible([ '.is-popup' ])
            .whenPressed( '.', () => this.inputValue({ identifier: '.' }))

        nsHotPress
            .create( 'numpad-reduce' )
            .whenVisible([ '.is-popup' ])
            .whenPressed( '-', () => this.increaseBy({ value: -1 }))

        nsHotPress
            .create( 'numpad-save' )
            .whenVisible([ '.is-popup' ])
            .whenPressed( 'enter', () => this.inputValue({ identifier: 'next' }))
    },
    beforeUnmount() { // Changed from beforeDestroy to beforeUnmount for Vue 3 compatibility
        nsHotPress.destroy( 'numpad-keys' );
        nsHotPress.destroy( 'numpad-backspace' );
        nsHotPress.destroy( 'numpad-increase' );
        nsHotPress.destroy( 'numpad-reduce' );
        nsHotPress.destroy( 'numpad-save' );
        nsHotPress.destroy( 'numpad-dot' );
    },
    methods: {
        increaseBy( key ) {
            // Ensure value is a string for substr operations
            let currentValue = this.value ? this.value.toString() : '0';
            let parsedValue = parseFloat(currentValue) || 0;
            
            const newValue = ( parsedValue + parseFloat( key.value ) );
            this.$emit( 'changed', newValue.toString() );
            this.allSelected    =   false;
        },

        inputValue( key ) {
            let value   =   this.value ? this.value.toString() : ''; // Ensure it's a string or empty
            
            if ( key.identifier === 'cancel' ) {
                this.$emit('cancel');
                return;
            }
            
            if ( key.identifier === 'next' ) {
                this.$emit( 'next', value );
                return;
                
            } else if ( key.identifier === 'backspace' ) {
                if ( this.allSelected || value === '0' || value === '' ) { // If '0', empty, or all selected, reset to '0'
                    value    =   '0';
                    this.allSelected    =   false;
                } else {
                    value    =   value.substr( 0, value.length - 1 );
                    if (value === '') { 
                        value = '0';
                    }
                }
            } else if ( key.identifier === '.' ) {
                if ( this.allSelected || value === '' || value === '0' ) {
                    value    =   '0.';
                    this.allSelected    =   false;
                } else {
                    // Prevent multiple dots
                    if ( value.toString().indexOf('.') === -1 ) {
                        value    +=  '.';
                    }
                }
            } else if ( key.value.toString().match( /^\d+$/ ) ) {
                if ( this.limit > 0 && value.length >= this.limit ) {
                    return;
                }
                
                if ( this.allSelected || value === '0' ) { // If '0' is displayed or all selected, replace '0'
                    value      =   key.value.toString();
                    this.allSelected    =   false;
                } else {
                    value      +=  '' + key.value.toString();

                    if ( this.mode === 'percentage' ) {
                        value = parseFloat(value) > 100 ? 100 : parseFloat(value);
                    }
                }
            } 

            this.$emit( 'changed', value );
        }
    }
}
</script>