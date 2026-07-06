<template>
    <div>
        <div @click="payOrder"
            :class="[ disabled ? 'bg-gray-400 dark:bg-slate-600 cursor-not-allowed' : 'bg-indigo-600 hover:bg-indigo-700 transform hover:scale-105 cursor-pointer' ]"
            class="w-full flex items-center justify-center font-bold p-3 rounded-lg text-white shadow-lg focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition-all duration-200 ease-in-out">
            <i class="text-xl las la-credit-card"></i>
            <span class="ml-2 text-base">{{ __('Orders') }}</span>
        </div>
        </div>
    </template>
    
    <script lang="ts">
    declare const POS: any;
    declare const __: any;
    
    export default {
        name: 'ns-pos-pay-button',
        props: {
            disabled: {
                type: Boolean,
                default: false
            }
        },
        methods: {
            __,
            payOrder() {
                if (this.disabled) {
                    return;
                }
                POS.runPaymentQueue(() => {
                    POS.moveToGrid();
                });
            },
        }
    };
    </script>