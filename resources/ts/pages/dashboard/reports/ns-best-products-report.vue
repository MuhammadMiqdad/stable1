<template>
    <div id="report-container" class="bg-gray-50 p-4 md:p-6 min-h-screen">
        
        <div class="bg-white p-4 md:p-5 rounded-xl shadow-sm">
             <div class="flex flex-wrap -mx-2">
                <div class="px-2 mb-3">
                    <ns-date-time-picker :field="startDateField"></ns-date-time-picker>
                </div>
                <div class="px-2 mb-3">
                    <ns-date-time-picker :field="endDateField"></ns-date-time-picker>
                </div>
                
                <div class="px-2 mb-3">
                    <button @click="loadReport()" class="rounded-md flex justify-between bg-blue-600 hover:bg-blue-700 shadow py-2 px-4 items-center text-white transition-colors duration-200">
                        <i :class="isLoading ? 'animate-spin' : ''" class="las la-sync-alt text-xl"></i>
                        <span class="pl-2 font-semibold">{{ __( 'Load' ) }}</span>
                    </button>
                </div>
                <div class="px-2 mb-3">
                    <button @click="printSaleReport()" class="rounded-md flex justify-between bg-gray-600 hover:bg-gray-700 shadow py-2 px-4 items-center text-white transition-colors duration-200">
                        <i class="las la-print text-xl"></i>
                        <span class="pl-2 font-semibold">{{ __( 'Print' ) }}</span>
                    </button>
                </div>
            </div>
            <div class="flex flex-wrap -mx-2 border-t pt-4 mt-2">
                 <div class="px-2 mb-2">
                    <ns-field :field="sortField"></ns-field>
                </div>
                <!-- <div class="px-2 mb-2">
                    <button @click="openUserFiltering()" class="rounded-md flex justify-between bg-white border border-gray-300 shadow-sm py-2 px-3 items-center text-gray-600 hover:bg-gray-50 transition-colors duration-200">
                        <i class="las la-user-tag text-xl text-green-600"></i>
                        <span class="pl-2">{{ __( 'User' ) }}: <span class="font-semibold">{{ selectedUser || __( 'All Users' ) }}</span></span>
                    </button>
                </div>
                <div class="px-2 mb-2">
                    <button @click="openCategoryFiltering()" class="rounded-md flex justify-between bg-white border border-gray-300 shadow-sm py-2 px-3 items-center text-gray-600 hover:bg-gray-50 transition-colors duration-200">
                        <i class="las la-tags text-xl text-yellow-600"></i>
                        <span class="pl-2">{{ __( 'Category' ) }}: <span class="font-semibold">{{ selectedCategory || __( 'All Categories' ) }}</span></span>
                    </button>
                </div> -->
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-5 gap-6 p-2">
            
            <div class="lg:col-span-2 bg-white rounded-xl shadow-sm p-4 md:p-6">
                 <h3 class="text-lg font-bold text-slate-800 mb-4">{{ __( 'Top 10 Products by Sales' ) }}</h3>
                 <div class="relative h-96">
                    <Bar v-if="report && report.current.products.length > 0" :data="chartData" :options="chartOptions" />
                    <div v-else class="flex items-center justify-center h-full">
                         <div class="text-center">
                            <i class="las la-chart-bar text-6xl text-slate-300 mb-2"></i>
                            <p class="font-semibold text-slate-600">{{ isLoading ? __('Loading Chart...') : __('Chart Data Not Available') }}</p>
                            <p class="text-sm text-slate-400 mt-1">{{ __( 'Load a report to see the chart.' ) }}</p>
                        </div>
                    </div>
                 </div>
            </div>

            <div id="best-products-report" class="lg:col-span-3 bg-white rounded-xl shadow-sm anim-duration-500 fade-in-entrance">
                <div class="p-4 md:p-6 flex justify-between items-start border-b border-slate-100">
                    <div>
                        <h2 class="text-xl font-bold text-slate-800">{{ __( 'Products Report Details' ) }}</h2>
                        <p class="text-sm text-slate-500 mt-1">{{ __( 'Range' ) }}: <span class="font-medium text-slate-600">{{ startDateField.value }}</span> &mdash; <span class="font-medium text-slate-600">{{ endDateField.value }}</span></p>
                    </div>
                    <img class="w-24" :src="storeLogo" :alt="storeName">
                </div>

                <div class="overflow-x-auto">
                    <table class="table w-full text-sm">
                        <thead class="bg-slate-50">
                             <tr>
                                <th class="p-4 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ __( 'Product' ) }}</th>
                                <th class="p-4 text-right text-xs font-semibold text-slate-500 uppercase tracking-wider" width="100">{{ __( 'Qty' ) }}</th>
                                <th class="p-4 text-right text-xs font-semibold text-slate-500 uppercase tracking-wider" width="150">{{ __( 'Sales Value' ) }}</th>
                                <th class="p-4 text-right text-xs font-semibold text-slate-500 uppercase tracking-wider" width="130">{{ __( 'Performance' ) }}</th>
                            </tr>
                        </thead>
                        <tbody v-if="report && report.current.products.length > 0">
                            <tr v-for="product of report.current.products" :key="product.id" class="border-b border-slate-100 last:border-b-0">
                                <td class="p-4 text-slate-700 font-medium"><div class="flex items-center space-x-3"><span class="h-2.5 w-2.5 rounded-full flex-shrink-0" :class="product.evolution === 'progress' ? 'bg-green-500' : 'bg-red-500'"></span><span>{{ product.name }}</span></div></td>
                                <td class="p-4 text-right"><div class="font-medium text-slate-700">{{ product.quantity }}</div><div class="text-xs" :class="product.evolution === 'progress' ? 'text-green-600' : 'text-red-600'"><span v-if="product.evolution === 'progress'">+</span>{{ product.quantity - product.old_quantity }}</div></td>
                                <td class="p-4 text-right"><div class="font-medium text-slate-700">{{ nsCurrency( product.total_price ) }}</div><div class="text-xs" :class="product.evolution === 'progress' ? 'text-green-600' : 'text-red-600'"><span v-if="product.evolution === 'progress'">+</span>{{ nsCurrency( product.total_price - product.old_total_price ) }}</div></td>
                                <td class="p-4 text-right"><span class="inline-flex items-center space-x-1 font-semibold px-2.5 py-1 rounded-full text-xs" :class="product.evolution === 'progress' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'"><i :class="product.evolution === 'progress' ? 'las la-arrow-up' : 'las la-arrow-down'"></i><span>{{ product.difference.toFixed(2) }}%</span></span></td>
                            </tr>
                        </tbody>
                        <tbody v-else>
                            <tr><td colspan="4" class="text-center py-16 px-4"><div class="flex flex-col items-center"><i class="las la-file-alt text-6xl text-slate-300 mb-2"></i><h3 class="font-semibold text-slate-600">{{ __( 'No Report Data' ) }}</h3><p class="text-slate-400 mt-1">{{ __( 'Load a report to see the details.' ) }}</p></div></td></tr>
                        </tbody>
                        <tfoot v-if="report && report.current.products.length > 0" class="bg-slate-50 font-semibold">
                            <tr><td colspan="2" class="p-4 text-right text-slate-600">{{ __( 'Total Sales Value' ) }}</td><td class="p-4 text-right text-slate-800">{{ nsCurrency( report.current.total_price ) }}</td><td class="p-4"></td></tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
// Import Chart.js dan wrapper-nya
import { Bar } from 'vue-chartjs';
import { Chart as ChartJS, Title, Tooltip, Legend, BarElement, CategoryScale, LinearScale } from 'chart.js';

// Registrasi komponen Chart.js
ChartJS.register(Title, Tooltip, Legend, BarElement, CategoryScale, LinearScale);

// Sisa script Anda
import moment from "moment";
import nsDatepicker from "~/components/ns-datepicker.vue";
import { default as nsDateTimePicker } from '~/components/ns-date-time-picker.vue';
import { nsHttpClient, nsSnackBar } from '~/bootstrap';
import { nsCurrency } from '~/filters/currency';
import { __ } from '~/libraries/lang';

export default {
    name: 'ns-best-products-report',
    components: {
        nsDatepicker,
        nsDateTimePicker,
        Bar // Daftarkan komponen Bar chart
    },
    data() {
        return {
            isLoading: false,
            ns: window.ns,
            startDateField: { name: 'start_date', type: 'datetime', value: ns.date.moment.startOf('day').format() },
            endDateField: { name: 'end_date', type: 'datetime', value: ns.date.moment.endOf('day').format() },
            report: null,
            sortField: {
                name: 'sort',
                type: 'select',
                label: __('Sort By'),
                value: 'using_sales_desc',
                options: [
                    { value: 'using_sales_desc', label: __('Highest Sales') },
                    { value: 'using_quantity_desc', label: __('Highest Quantity') },
                    { value: 'using_name_asc', label: __('Name (A-Z)') },
                    // ... other options
                ]
            },
            /**
             * Opsi untuk Chart.js
             */
            chartOptions: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: 'y', // <-- Ini yang membuat chart menjadi horizontal
                plugins: {
                    legend: {
                        display: false // Sembunyikan legenda karena tidak perlu
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.dataset.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                if (context.parsed.x !== null) {
                                    label += nsCurrency(context.parsed.x);
                                }
                                return label;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        ticks: {
                            callback: function(value, index, ticks) {
                                return 'Rp ' + (value / 1000) + 'k'; // Format sumbu X (misal: Rp 500k)
                            }
                        }
                    }
                }
            }
        }
    },
    computed: {
        /**
         * Data dinamis untuk Chart.js
         */
        chartData() {
            if (!this.report || this.report.current.products.length === 0) {
                return { labels: [], datasets: [] };
            }

            // Ambil Top 10 produk berdasarkan urutan saat ini
            const topProducts = this.report.current.products.slice(0, 10);
            
            // Balik urutannya agar produk #1 ada di atas
            const labels = topProducts.map(p => p.name).reverse();
            const data = topProducts.map(p => p.total_price).reverse();

            return {
                labels,
                datasets: [
                    {
                        label: 'Total Sales',
                        backgroundColor: '#3b82f6', // blue-600
                        borderColor: '#2563eb', // blue-700
                        borderWidth: 1,
                        borderRadius: 4,
                        data: data,
                    }
                ]
            }
        }
    },
    props: ['storeLogo', 'storeName'],
    methods: {
        nsCurrency,
        __,
        printSaleReport() {
            // Kita print hanya bagian tabel detailnya saja
            this.$htmlToPaper('best-products-report');
        },
        loadReport() {
            this.isLoading = true;
            nsHttpClient.post('/api/reports/products-report', {
                startDate: this.startDateField.value,
                endDate: this.endDateField.value,
                sort: this.sortField.value
            })
            .subscribe({
                next: result => {
                    if (result.current && typeof result.current.products === 'object' && !Array.isArray(result.current.products)) {
                        result.current.products = Object.values(result.current.products);
                    }
                    this.report = result;
                    this.isLoading = false;
                },
                error: (error) => {
                    nsSnackBar.error(error.message || this.__('An unexpected error occurred.')).subscribe();
                    this.isLoading = false;
                }
            })
        }
    }
}
</script>