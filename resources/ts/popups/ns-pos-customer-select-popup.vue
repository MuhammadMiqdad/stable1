<template>
  <div id="ns-pos-customer-select-popup" class="ns-box shadow-xl w-full max-w-lg mx-auto rounded-2xl overflow-hidden">
    
    <!-- Header -->
    <div class="text-center font-bold text-xl py-4 border-b">
      Pilih Pelanggan
    </div>

    <!-- Search Input -->
    <div class="px-4 py-3 border-b bg-white">
      <div class="relative">
        <input
          v-model="searchCustomerValue"
          ref="searchField"
          @keydown.enter="attemptToChoose()"
          type="text"
          placeholder="Cari pelanggan berdasarkan nama..."
          class="w-full pl-10 pr-4 py-2 rounded-full border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-500 shadow-sm"
        />
        <i class="las la-search absolute left-3 top-2.5 text-gray-400 text-lg"></i>
      </div>
    </div>

    <!-- Customer List -->
    <div class="px-4 py-4 overflow-y-auto" style="max-height: 300px;">
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div
          v-for="customer in customers"
          :key="customer.id"
          @click="selectCustomer(customer)"
          class="cursor-pointer flex justify-between items-center border rounded-lg px-4 py-3 hover:ring-2 hover:ring-blue-100 transition-all"
        >
          <span class="font-medium text-gray-800">{{ customer.first_name }} {{ customer.last_name }}</span>
          <span
            v-if="customer.is_new"
            class="text-[10px] px-2 py-0.5 bg-blue-100 text-blue-700 rounded-full"
          >
            Baru
          </span>
        </div>
        <div
          v-if="customers && customers.length === 0"
          class="col-span-full text-center text-sm text-gray-500"
        >
          Tidak ada pelanggan ditemukan...
        </div>
      </div>
    </div>

    <!-- Tambah Pelanggan Baru -->
    <div class="px-4 py-3">
      <button
        @click="createCustomerWithMatch(searchCustomerValue)"
        class="w-full flex items-center justify-center gap-2 px-4 py-2 bg-blue-50 text-blue-700 font-medium rounded-full hover:bg-blue-100 transition"
      >
        <i class="las la-user-plus text-lg"></i>
        Tambah Pelanggan Baru
      </button>
    </div>

    <!-- Footer CTA -->
    <div class="flex justify-between items-center px-4 py-3 bg-gray-50 border-t">
      <button
        @click="closePopup"
        class="px-6 py-2 rounded-full bg-blue-50 text-blue-600 hover:bg-blue-100"
      >
        Batal
      </button>
      <button
        :disabled="!order.customer"
        @click="resolveIfQueued(order.customer)"
        :class="[
          'px-6 py-2 rounded-full font-semibold',
          order.customer ? 'bg-blue-600 text-white hover:bg-blue-700' : 'bg-gray-300 text-gray-500 cursor-not-allowed'
        ]"
      >
        Pilih
      </button>
    </div>

    <!-- Spinner -->
    <div
      v-if="isLoading"
      class="absolute inset-0 z-50 flex items-center justify-center bg-white bg-opacity-60"
    >
      <ns-spinner size="24" border="8" />
    </div>
  </div>
</template>

<script lang="ts">
import { nsHttpClient, nsSnackBar } from '~/bootstrap';
import resolveIfQueued from "~/libraries/popup-resolver";
import { Popup } from '~/libraries/popup';
import nsPosCustomersVue from './ns-pos-customers.vue';
import { __ } from '~/libraries/lang';
import { nsCurrency } from '~/filters/currency';
import popupCloser from '~/libraries/popup-closer';

declare const POS;

export default {
    props: [ 'popup' ],
    data() {
        return {
            searchCustomerValue: '',
            orderSubscription: null,
            order: {},
            debounceSearch: null,
            customers: [],
            isLoading: false,
        }
    },
    computed: {
        customerSelected() {
            return false;
        }
    },
    watch: {
        searchCustomerValue( value ) {
            clearTimeout( this.debounceSearch );
            this.debounceSearch     =   setTimeout( () => {
                this.searchCustomer( value );
            }, 500 );
        }
    },
    mounted() {
        this.orderSubscription  =   POS.order.subscribe( order => {
            this.order      =   order;
        });

        this.getRecentCustomers();

        this.$refs.searchField.focus();

        this.popupCloser();
    },
    unmounted() {
        this.orderSubscription.unsubscribe();
    },
    methods: {
        __,
        popupCloser,
        nsCurrency,
        
        /**
         * if the popup is likely to be used
         * on a queue, using the resolveIfQueued
         * could help being notified when it's closed.
         */
        resolveIfQueued,

        attemptToChoose() {
            if ( this.customers.length === 1 ) {
                return this.selectCustomer( this.customers[0] );
            }
            nsSnackBar.info( __( 'Too many results.' ) ).subscribe();
        },

        openCustomerHistory( customer, event ) {
            event.stopImmediatePropagation();
            this.popup.close();
            Popup.show( nsPosCustomersVue, { customer, activeTab: 'account-payment' });
        },

        selectCustomer( customer ) {
            this.customers.forEach( customer => customer.selected = false );
            customer.selected   =   true;

            /**
             * define the customer using the default
             * POS object;
             */
            this.isLoading      =   true;

            POS.selectCustomer( customer ).then( resolve => {
                this.isLoading  =   false;
                this.resolveIfQueued( customer );
            }).catch( error => {
                this.isLoading  =   false;
            });
        },
        searchCustomer( value ) {
            nsHttpClient.post( '/api/customers/search', {
                search: value
            }).subscribe( customers => {
                customers.forEach( customer => customer.selected = false );
                this.customers  =   customers;
            })
        },

        createCustomerWithMatch( value ) {
            this.resolveIfQueued(false)
            Popup.show( nsPosCustomersVue, { name: value })
        },

        getRecentCustomers() {
            this.isLoading  =   true;

            nsHttpClient.get( '/api/customers/recently-active' )
                .subscribe({
                    next: customers => {
                        this.isLoading  =   false;
                        customers.forEach( customer => customer.selected = false );
                        this.customers  =   customers;
                    },
                    error: ( error ) => {
                        this.isLoading  =   false;
                    }
                });
        },

        closePopup() {
          this.resolveIfQueued(null);
        }
    }
}
</script>

