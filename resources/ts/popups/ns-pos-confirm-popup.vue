<template>
    <div id="confirm-popup" class="bg-white rounded-2xl shadow-xl max-w-sm w-full p-6 text-center transform transition-all">
        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-blue-100 mb-4">
            <svg class="h-8 w-8 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
        </div>

        <div class="flex flex-col space-y-2">
            <h2 class="text-2xl font-bold text-gray-800">{{ title }}</h2>
            <p class="text-base text-gray-600">{{ message }}</p>
        </div>

        <div class="mt-8 grid grid-cols-2 gap-4">
            <button 
                @click="emitAction(false)"
                @keydown.enter="emitAction(false)"
                :disabled="isProcessing"
                class="px-6 py-3 rounded-lg font-semibold text-gray-800 bg-gray-200 hover:bg-gray-300 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-400 disabled:opacity-50 disabled:cursor-not-allowed">
                {{ __( 'No' ) }}
            </button>
            <button 
                @click="emitAction(true)"
                @keydown.enter="emitAction(true)"
                :disabled="isProcessing"
                ref="yesButton"
                class="px-6 py-3 rounded-lg font-semibold text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 disabled:opacity-50 disabled:cursor-not-allowed">
                {{ __( 'Yes' ) }}
            </button>
        </div>
    </div>
</template>

<script lang="ts">
import { __ } from '~/libraries/lang';
import popupResolver from '~/libraries/popup-resolver';
import popupCloser from '~/libraries/popup-closer';

export default {
    props: [ 'popup' ],
    data() {
        return {
            title: '',
            message: '',
            isProcessing: false,
            canAcceptEnter: false
        }
    },
    mounted() {
        this.title          =   this.popup.params.title || 'Confirmation';
        this.message        =   this.popup.params.message || 'Are you sure you want to proceed?';
        
        this.popupCloser();
        
        // Auto focus pada Yes button setelah popup fully loaded
        this.$nextTick(() => {
            if (this.$refs.yesButton) {
                this.$refs.yesButton.focus();
            }
            
            // Delay singkat sebelum menerima Enter untuk mencegah trigger langsung
            setTimeout(() => {
                this.canAcceptEnter = true;
            }, 300);
        });
    },
    methods: {
        __,
        popupResolver,
        popupCloser,
        
        emitAction( action: boolean ) {
            if (this.isProcessing || !this.canAcceptEnter) return;
            
            this.isProcessing = true;
            
            if ( typeof this.popup.params.onAction === 'function' ) {
                this.popup.params.onAction( action );
            }
            
            this.popup.close();
        }
    }
}
</script>