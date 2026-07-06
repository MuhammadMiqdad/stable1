<script>
import { Popup } from '~/libraries/popup';
import nsPosPendingOrdersPopup from '~/popups/ns-pos-pending-orders-popup.vue';
import { __ } from '~/libraries/lang';

export default {
    name: 'ns-pos-pending-orders-button',
    props: {
        // Prop untuk notifikasi badge tetap ada, tidak mengganggu tampilan
        pendingCount: {
            type: Number,
            default: 0
        }
    },
    methods: {
        __,

        openPendingOrdersPopup() {
            Popup.show( nsPosPendingOrdersPopup );
        }
    },
}
</script>
<template>
    <div class="ns-button">
        <button 
            @click="openPendingOrdersPopup()" 
            class="
                relative flex items-center px-5 py-3 text-sm font-semibold text-[#015BB0] 
                bg-[#f0f7ff] rounded-3xl hover:bg-[#e6f2ff] transition
            ">
            <i class="las la-chevron-right mr-1 text-base"></i>
            <span>{{ __( 'Orders' ) }}</span>
            
            <span v-if="pendingCount > 0" class="
                absolute -top-1 -right-2 flex items-center justify-center
                w-6 h-6 bg-red-600 text-white text-xs font-bold rounded-full
                border-2 border-white
            ">
                {{ pendingCount > 9 ? '9+' : pendingCount }}
            </span>
        </button>
    </div>
</template>

