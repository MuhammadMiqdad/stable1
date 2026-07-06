<template>
    <div id="report-section">
         <div class="bg-white p-4 rounded-lg shadow-md mb-6">
            <h2 class="text-xl font-bold text-gray-700 mb-4 border-b pb-3">{{ __( 'Customers Statement' ) }}</h2>
            <div class="flex flex-wrap -mx-2">
                <div class="px-2 mb-3">
                    <ns-date-time-picker :field="startDateField"></ns-date-time-picker>
                </div>
                <div class="px-2 mb-3">
                    <ns-date-time-picker :field="endDateField"></ns-date-time-picker>
                </div>
                <div class="px-2 mb-3">
                    <button @click="loadReport()" :disabled="!selectedCustomer" class="rounded-md flex justify-between bg-blue-600 hover:bg-blue-700 shadow py-2 px-4 items-center text-white transition-colors duration-200 disabled:bg-gray-400">
                        <i :class="isLoading ? 'animate-spin' : ''" class="las la-sync-alt text-xl"></i>
                        <span class="pl-2 font-semibold">{{ __( 'Load' ) }}</span>
                    </button>
                </div>
                <div class="px-2 mb-3">
                    <button @click="printSaleReport()" :disabled="!selectedCustomer" class="rounded-md flex justify-between bg-gray-600 hover:bg-gray-700 shadow py-2 px-4 items-center text-white transition-colors duration-200 disabled:bg-gray-400">
                        <i class="las la-print text-xl"></i>
                        <span class="pl-2 font-semibold">{{ __( 'Print' ) }}</span>
                    </button>
                </div>
            </div>
            <div>
                <ns-search
                    :placeholder="__( 'Search Customer... A customer must be selected to generate the report.' )"
                    :label="[ 'first_name', 'last_name' ]"
                    value="id"
                    @select="handleSelectedCustomer( $event )"
                    :url="searchUrl"
                    ></ns-search>
            </div>
        </div>
       
        <div v-if="reportLoaded" id="report" class="anim-duration-500 fade-in-entrance">
            <div class="flex w-full items-start justify-between mb-6 bg-white p-4 rounded-lg shadow-md">
                <div class="text-sm text-gray-600">
                    <h1 class="text-2xl font-bold text-gray-800 mb-2">{{ __( 'Customers Statement' ) }}</h1>
                    <ul>
                        <li class="pb-1 border-b border-gray-200">{{ __( 'Range : {date1} &mdash; {date2}' ).replace( '{date1}', startDateField.value ).replace( '{date2}', endDateField.value ) }}</li>
                        <li class="pb-1 border-b border-gray-200">{{ __( 'Document : Customer Statement' ) }}</li>
                        <li class="pb-1 border-b border-gray-200">{{ __( 'Customer : {selectedCustomerName}' ).replace( '{selectedCustomerName}', selectedCustomerName ) }}</li>
                        <li class="pb-1">{{ __( 'By : {user}' ).replace( '{user}', ns.user.username ) }}</li>
                    </ul>
                </div>
                <div>
                    <img class="w-28" :src="storeLogo" :alt="storeName">
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
                <div class="bg-white shadow-md rounded-lg overflow-hidden">
                    <div class="p-3 bg-gray-100">
                        <h3 class="font-bold text-gray-700">{{ __( 'Financial Summary' ) }}</h3>
                    </div>
                    <table class="w-full text-sm">
                        <tbody class="text-gray-700 divide-y divide-gray-200">
                            <tr class="hover:bg-gray-50">
                                <td class="p-3 font-semibold">{{ __( 'Total Purchases' ) }}</td>
                                <td class="p-3 text-right font-mono font-semibold text-green-600">{{ nsCurrency( report.purchases_amount ) }}</td>
                            </tr>
                            <tr class="hover:bg-gray-50">
                                <td class="p-3 font-semibold">{{ __( 'Due Amount' ) }}</td>
                                <td class="p-3 text-right font-mono font-semibold text-red-600">{{ nsCurrency( report.owed_amount ) }}</td>
                            </tr>
                            <tr class="hover:bg-gray-50">
                                <td class="p-3 font-semibold">{{ __( 'Wallet Balance' ) }}</td>
                                <td class="p-3 text-right font-mono font-semibold text-blue-600">{{ nsCurrency( report.account_amount ) }}</td>
                            </tr>                                   
                            <tr class="hover:bg-gray-50">
                                <td class="p-3 font-semibold">{{ __( 'Credit Limit' ) }}</td>
                                <td class="p-3 text-right font-mono">{{ nsCurrency( report.credit_limit_amount ) }}</td>
                            </tr>                             
                            <tr class="hover:bg-gray-50">
                                <td class="p-3 font-semibold">{{ __( 'Total Orders' ) }}</td>
                                <td class="p-3 text-right font-mono">{{ report.total_orders }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="bg-white shadow-md rounded-lg p-4 flex flex-col">
            <h3 class="font-bold text-gray-700 mb-2 text-center">{{ __( 'Summary Overview' ) }}</h3>
            <div class="relative h-80"> 
                <Pie v-if="reportLoaded" :data="chartData" :options="chartOptions" />
            </div>
        </div>
            </div>

            <div class="bg-white shadow-md rounded-lg my-4 overflow-x-auto" v-if="report.orders.length > 0">
                <table class="table ns-table w-full text-sm">
                    <thead class="bg-gray-100 text-gray-600">
                        <tr>
                            <th class="p-3 text-left font-semibold">{{ __( 'Order Code' ) }}</th>
                            <th class="p-3 text-left font-semibold">{{ __( 'Date' ) }}</th>
                            <th class="p-3 font-semibold text-right">{{ __( 'Payment Status' ) }}</th>
                            <th class="p-3 font-semibold text-right">{{ __( 'Total' ) }}</th>
                        </tr>
                    </thead>
                    <tbody class="text-gray-700 divide-y">
                        <tr v-for="order of report.orders" :key="order.id" class="hover:bg-gray-50">
                            <td class="p-3 font-mono">{{ order.code }}</td>
                            <td class="p-3">{{ order.created_at }}</td>
                            <td class="p-3 text-right">
                                <span :class="getPaymentStatusClass(order.payment_status)" class="px-2 py-1 text-xs font-semibold rounded-full">
                                    {{ order.payment_status.charAt(0).toUpperCase() + order.payment_status.slice(1) }}
                                </span>
                            </td>
                            <td class="p-3 text-right font-mono font-semibold">{{ nsCurrency( order.total ) }}</td>
                        </tr>
                    </tbody>
                    <tfoot class="text-primary font-bold bg-gray-200">
                        <tr>
                            <td colspan="3" class="p-3 text-right">{{ __( 'Total Purchases in Range' ) }}</td>
                            <td class="p-3 text-right font-mono">{{ nsCurrency( report.purchases_amount ) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
             <div v-else class="bg-white shadow-md rounded-lg p-4 text-center text-gray-500">
                <p>{{ __( 'No orders found for the selected customer and date range.' ) }}</p>
            </div>
        </div>
        <div v-if="!selectedCustomer" class="text-center p-8 bg-white rounded-lg shadow-md text-gray-500">
            <p class="text-lg">{{ __( 'Please select a customer to view their statement.' ) }}</p>
        </div>
    </div>
</template>
<script>
import { nsCurrency } from '~/filters/currency';
import { __ } from '~/libraries/lang';
import moment from 'moment';
import { Pie } from 'vue-chartjs';
import { Chart as ChartJS, Title, Tooltip, Legend, ArcElement } from 'chart.js';

ChartJS.register(Title, Tooltip, Legend, ArcElement);

export default {
    name: 'ns-customers-statement-report',
    components: { Pie },
    props: [ 'storeLogo', 'storeName', 'searchUrl' ],
    data() {
        return {
            isLoading: false,
            reportLoaded: false,
            startDateField: {
                type: 'datetimepicker',
                name: 'startDate',
                value: moment().startOf('month').format('YYYY-MM-DD HH:mm:ss')
            },
            endDateField: {
                type: 'datetimepicker',
                name: 'endDate',
                value: moment().endOf('month').format('YYYY-MM-DD HH:mm:ss')
            },
            selectedCustomer: null,
            ns: window.ns,
            report: {
                purchases_amount: 0,
                total_orders: 0,
                account_amount: 0,
                owed_amount:0,
                credit_limit_amount: 0,
                orders: [],
            },
            chartOptions: {
                responsive: true,
                // maintainAspectRatio: false,
            }
        }
    },
    computed: {
        selectedCustomerName() {
            if (this.selectedCustomer === null ) {
                return __( 'N/A' );
            }
            return `${this.selectedCustomer.first_name} ${this.selectedCustomer.last_name}` ;
        },
        chartData() {
            return {
                labels: [this.__( 'Total Purchases' ), this.__( 'Due Amount' ), this.__( 'Wallet Balance' )],
                datasets: [
                    {
                        label: 'Financial Overview',
                        backgroundColor: ['#10B981', '#EF4444', '#3B82F6'], // Green, Red, Blue
                        data: [
                            this.report.purchases_amount,
                            this.report.owed_amount,
                            this.report.account_amount
                        ]
                    }
                ]
            }
        }
    },
    methods: {
        __,
        nsCurrency,
        printSaleReport() {
            this.$htmlToPaper( 'report' );
        },
        handleSelectedCustomer( customer ) {
            this.selectedCustomer = customer;
            this.reportLoaded = false; // Reset report view when new customer is selected
            this.loadReport();
        },
        loadReport() {
            if (!this.selectedCustomer) {
                return nsSnackBar.error(__( 'Please select a customer first.' )).subscribe();
            }

            this.isLoading = true;
            nsHttpClient.post( `/api/reports/customers-statement/${this.selectedCustomer.id}`, {
                rangeStarts: this.startDateField.value,
                rangeEnds: this.endDateField.value,
            }).subscribe({
                next: report => {
                    this.report     =   report;
                    this.isLoading  =   false;
                    this.reportLoaded = true;
                },
                error: error => {
                    this.isLoading = false;
                    nsSnackBar.error( error.message || __( 'An unexpected error occurred' ) ).subscribe();
                }
            })
        },
        getPaymentStatusClass( status ) {
            switch (status) {
                case 'paid': return 'bg-green-100 text-green-800';
                case 'unpaid': return 'bg-red-100 text-red-800';
                case 'partially_paid': return 'bg-yellow-100 text-yellow-800';
                case 'refunded': return 'bg-gray-100 text-gray-800';
                default: return 'bg-blue-100 text-blue-800';
            }
        }
    }
}
</script>

