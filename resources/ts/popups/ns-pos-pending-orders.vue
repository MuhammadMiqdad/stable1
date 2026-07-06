<template>
    <div class="flex h-full flex-col bg-white dark:bg-slate-900">
        
        <div class="flex-shrink-0 p-3 border-b border-slate-200 dark:border-slate-800">
            <div class="relative">
                <i class="las la-search absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 z-10"></i>
                <input 
                    @keyup.enter="searchOrder()" 
                    v-model="searchField" 
                    type="text" 
                    :placeholder="__( 'Search orders...' )"
                    class="w-full rounded-md border-slate-300 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 py-2 pl-10 pr-4 focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-sky-500 transition-all">
            </div>
        </div>

        <div class="flex-auto overflow-y-auto">
            <div v-if="orders.length > 0">
                <div 
                    v-for="order of orders" 
                    :key="order.id"
                    :data-order-id="order.id" 
                    class="group flex cursor-pointer items-center border-b border-slate-100 dark:border-slate-800 px-4 py-3 transition-colors hover:bg-slate-50 dark:hover:bg-slate-800/50">
                    
                    <div class="flex-1 min-w-0">
                        <h3 class="truncate font-semibold text-slate-800 dark:text-slate-100">{{ order.title || 'Untitled Order' }}</h3>
                        <div class="mt-1 flex items-center space-x-4 text-xs text-slate-500 dark:text-slate-400">
                            <span>{{ order.code }}</span>
                            <span class="hidden sm:inline" v-if="columns.leftColumn[0]">{{ columns.leftColumn[0].label }}: {{ columns.leftColumn[0].value(order) }}</span>
                            <span class="hidden md:inline" v-if="columns.rightColumn[0]">{{ columns.rightColumn[0].label }}: {{ columns.rightColumn[0].value(order) }}</span>
                        </div>
                    </div>
                    
                    <div class="ml-4 flex items-center space-x-1 pl-2 opacity-0 transition-opacity group-hover:opacity-100">
                        <button @click.stop="proceedOpenOrder( order )" title="Open" class="rounded-md p-2 text-slate-500 hover:bg-slate-200 dark:text-slate-400 dark:hover:bg-slate-700">
                            <i class="las la-lock-open text-xl"></i>
                        </button>
                        <button @click.stop="previewOrder( order )" title="Products" class="rounded-md p-2 text-slate-500 hover:bg-slate-200 dark:text-slate-400 dark:hover:bg-slate-700">
                            <i class="las la-eye text-xl"></i>
                        </button>
                        <button @click.stop="printOrder( order )" title="Print" class="rounded-md p-2 text-slate-500 hover:bg-slate-200 dark:text-slate-400 dark:hover:bg-slate-700">
                            <i class="las la-print text-xl"></i>
                        </button>
                    </div>

                    <div class="ml-4 w-16 text-right text-sm font-medium text-slate-700 dark:text-slate-300 opacity-100 transition-opacity group-hover:opacity-0">
                        {{ columns.rightColumn[1] ? columns.rightColumn[1].value(order) : '' }}
                    </div>
                </div>
            </div>

            <div v-else class="flex h-full flex-col items-center justify-center text-center">
                <i class="las la-stream text-6xl text-slate-300 dark:text-slate-600"></i>
                <h3 class="mt-4 text-xl font-medium text-slate-600 dark:text-slate-300">{{ __( 'Your orders will appear here' ) }}</h3>
                <p class="mt-1 text-sm text-slate-400">{{ __( 'Use the search bar to find a specific order.' ) }}</p>
            </div>
        </div>
    </div>
</template>
<script lang="ts">
import { nsHooks } from '~/bootstrap';
import { __ } from '~/libraries/lang';
import popupCloser from '~/libraries/popup-closer';

export default {
    props: [ 'orders' ],
    data() {
        return {
            searchField: '',
            columns: {
                rightColumn: [],
                leftColumn: []
            }
        }
    },
    watch: {
        orders() {
            this.$nextTick(() => {
                nsHooks.doAction( 'ns-pos-pending-orders-refreshed', this.orders.map( order => {
                    return {
                    order,
                    dom: document.querySelector( `[data-order-id="${order.id}"]` )
                    }
                }));
            });
        }
    },
    
    mounted() {

        this.columns.leftColumn    =   nsHooks.applyFilters( 'ns-pending-orders-left-column', [
            {
                label: __( 'Code' ),
                value: ( order ) => order.code
            }, {
                label: __( 'Cashier' ),
                value: ( order ) => order.user_username
            }, {
                label: __( 'Total' ),
                value: ( order ) => order.total
            }, {
                label: __( 'Tendered' ),
                value: ( order ) => order.tendered
            },
        ]);

        this.columns.rightColumn    =   nsHooks.applyFilters( 'ns-pending-orders-right-column', [
            {
                label: __( 'Customer' ),
                value: ( order ) => `${order.customer_first_name} ${order.customer_last_name}`
            }, {
                label: __( 'Date' ),
                value: ( order ) => order.created_at
            }, {
                label: __( 'Type' ),
                value: ( order ) => order.type
            }, 
        ]);

        this.popupCloser();
    },
    name: "ns-pos-pending-order",
    methods: {
        __,
        popupCloser,
        
        previewOrder( order ) {
            this.$emit( 'previewOrder', order );
        },
        proceedOpenOrder( order ) {
            this.$emit( 'proceedOpenOrder', order );
        },
        searchOrder() {
            this.$emit( 'searchOrder', this.searchField );
        },
        printOrder( order ) {
            this.$emit( 'printOrder', order );
        }
    }
}
</script>