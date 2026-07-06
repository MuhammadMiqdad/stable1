<script>
import { Popup } from '~/libraries/popup';
import nsPosOrderTypePopupVue from '~/popups/ns-pos-order-type-popup.vue';
import { __ } from '~/libraries/lang';

export default {
    name: 'ns-pos-delivery-button',
    methods: {
        __,
        openOrderTypeSelection() {
            Popup.show( nsPosOrderTypePopupVue );
        }
    },
    beforeDestroy() {
        nsHotPress.destroy( 'ns_pos_keyboard_order_type' );
    },
    mounted() {
        /**
         * let's register hotkeys
         */
        for( let shortcut in nsShortcuts ) {
            /**
             * let's declare only shortcuts that
             * works on the pos grid and that doesn't 
             * expect any popup to be visible
             */
            if ([ 
                    'ns_pos_keyboard_order_type', 
                ].includes( shortcut ) ) {
                nsHotPress
                    .create( 'ns_pos_keyboard_order_type' )
                    .whenNotVisible([ '.is-popup' ])
                    .whenPressed( nsShortcuts[ shortcut ] !== null ? nsShortcuts[ shortcut ].join( '+' ) : null, ( event ) => {
                        event.preventDefault();
                        this.openOrderTypeSelection();
                });
            }
        }
    }
}
</script>
<template>
    <div class="ns-button default">
        <button @click="openOrderTypeSelection()" 
            class="h-12 px-6 flex items-center justify-center rounded-full bg-blue-600 hover:bg-blue-700 text-white font-semibold shadow-md transition-colors duration-200">
            <i  class="las la-truck text-2xl mr-2"></i>
            <span  class="text-base">{{ __( 'Tipe Order' ) }}</span>
        </button>
    </div>
</template>
