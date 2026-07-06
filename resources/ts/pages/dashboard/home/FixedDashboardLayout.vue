<template>
  <div class="bg-white min-h-screen p-4 sm:p-6 lg:p-8">
    <div class="w-full px-4 sm:px-6 lg:px-8 max-w-none">
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl sm:text-3xl font-bold text-gray-800">Selamat Datang</h1>
        <div class="flex items-center space-x-4">
          <p class="text-sm text-gray-500">Last update: {{ formattedDate }}</p>
                  <button
          @click="fetchAllData"
          :disabled="loading"
          aria-label="Refresh Data"
          class="
            flex items-center justify-center p-3 text-white
            rounded-lg shadow-md
            bg-gradient-to-br from-indigo-600 to-blue-700
            transition-all duration-200 ease-in-out
            transform
            hover:shadow-lg hover:-translate-y-px
            active:shadow-md active:translate-y-0
            focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500
            disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none disabled:shadow-md
          "
        >
          <svg v-if="loading" class="animate-spin h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
          </svg>
          <i v-else class="fa-solid fa-rotate h-5 w-5 text-current"></i>
        </button>
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-6 mb-6">
        <div class="col-span-1 md:col-span-2 bg-white p-6 rounded-lg shadow-md">
          <div class="flex items-center justify-between">
            <h2 class="text-gray-500 font-semibold">Total Incomes</h2>
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
          </div>
          <p class="text-4xl font-bold text-gray-800 mt-2">{{ formatCurrency(report.total_income || 0) }}</p>
          <p class="text-xs text-gray-400 mt-1">Starting balance for the Day was {{ formatCurrency(report.open_orders || 0) }} The projected closing balance is {{ formatCurrency(report.closed_orders || 0) }}</p>
        </div>

        <div class="col-span-1 md:col-span-2 bg-white p-6 rounded-lg shadow-md">
          <div class="flex items-center justify-between">
            <h2 class="text-gray-500 font-semibold">Total Sales</h2>
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
          </div>
          <div class="flex space-x-8 mt-4">
            <div>
              <p class="text-sm text-gray-400">Paid</p>
              <div class="flex items-center space-x-2">
                <div class="bg-green-100 p-1 rounded-full">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                  </svg>
                </div>
                <p class="text-2xl font-bold text-gray-800">{{ report.total_paid_orders_count || 0 }}</p>
              </div>
            </div>
            <div>
              <p class="text-sm text-gray-400">Unpaid</p>
              <div class="flex items-center space-x-2">
                <div class="bg-red-100 p-1 rounded-full">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                  </svg>
                </div>
                <p class="text-2xl font-bold text-gray-800">{{ report.total_unpaid_orders_count || 0 }}</p>
              </div>
            </div>
          </div>
        </div>

        <div v-for="card in miniCards" :key="card.title" class="bg-white p-4 rounded-lg shadow-md">
          <div class="flex items-center justify-between">
            <h3 class="text-gray-500 text-sm font-semibold">{{ card.title }}</h3>
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
          </div>
          <p class="text-2xl font-bold text-gray-800 mt-2">{{ card.value }}</p>
          <p class="text-xs text-gray-400 mt-1">{{ card.subtitle }}</p>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        <div class="col-span-1 lg:col-span-2 bg-white p-6 rounded-lg shadow-md">
          <div class="flex justify-between items-center mb-4">
            <h2 class="text-gray-600 font-bold">Recent Orders</h2>
            <button class="text-sm bg-gray-200 text-gray-700 px-3 py-1 rounded-md">Weeks</button>
          </div>
          <div class="h-80">
            <Bar v-if="recentOrdersChartData" :data="recentOrdersChartData" :options="chartOptions" />
            <div v-else class="h-full flex items-center justify-center text-center text-gray-400">
              <div>
                <svg xmlns="http://www.w3.org/2000/svg" class="h-24 w-24 mx-auto text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                </svg>
                <p class="mt-4 font-semibold">No Recent Orders Found</p>
              </div>
            </div>
          </div>
        </div>

        <div class="space-y-6">
          <div v-for="stat in topStats" :key="stat.title" class="bg-white p-5 rounded-lg shadow-md">
            <div class="flex justify-between items-center">
              <h3 class="font-semibold text-gray-500">{{ stat.title }}</h3>
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
            </div>
            <p class="text-3xl font-bold text-gray-800 mt-2">{{ stat.value }}</p>
          </div>
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="bg-white p-6 rounded-lg shadow-md">
          <div class="flex justify-between items-center mb-4">
            <h2 class="text-gray-600 font-bold">Best Customers</h2>
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
          </div>
          <div class="h-48 flex flex-col">
            <div class="flex-grow flex items-center justify-center text-center text-gray-400">
              <div v-if="bestCustomers.length > 0">
                <ul class="text-left">
                  <li v-for="customer in bestCustomers" :key="customer.id" class="mt-2">
                    <p class="text-gray-600">{{ customer.first_name }} - IDR {{ formatCurrency(customer.purchases_amount) }}</p>
                  </li>
                </ul>
              </div>
              <div v-else>
                <p class="font-semibold">No Customer Data</p>
              </div>
            </div>
          </div>
        </div>

        <div class="bg-white p-6 rounded-lg shadow-md">
          <div class="flex justify-between items-center mb-4">
            <h2 class="text-gray-600 font-bold">Best Cashier</h2>
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
          </div>
          <div class="h-48 flex flex-col">
            <div class="flex-grow flex items-center justify-center text-center text-gray-400">
              <div>
                <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 mx-auto text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                </svg>
                <p class="mt-2 text-sm font-semibold">No Best Cashier</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>


<script>
import { Bar } from 'vue-chartjs'
import { Chart as ChartJS, Title, Tooltip, Legend, BarElement, CategoryScale, LinearScale } from 'chart.js'

ChartJS.register(Title, Tooltip, Legend, BarElement, CategoryScale, LinearScale)

export default {
  components: {
    Bar
  },
  data() {
    return {
      // ## LOADING STATE ADDED FOR REFRESH BUTTON ##
      loading: false, 
      bestCustomers: [],
      recentOrdersChartData: null,
      chartOptions: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: false
            }
        },
        scales: {
            y: {
                ticks: {
                    callback: function(value) {
                        return new Intl.NumberFormat('id-ID', { 
                            style: 'currency', 
                            currency: 'IDR',
                            notation: 'compact',
                            minimumFractionDigits: 0,
                            maximumFractionDigits: 0
                        }).format(value);
                    }
                }
            }
        }
      },
      report: {
        range_ends: 'N/A',
        total_income: 0,
        total_paid_orders_count: 0,
        total_unpaid_orders_count: 0,
        total_transactions: 0,
        sales_per_transaction: 0,
        products_sold: 0,
        products_per_transaction: 0,
        top_sales: 0,
        top_taxes: 0,
        top_incomes: 0,
        top_expenses: 0,
      }
    }
  },
  computed: {
    formattedDate() {
        return this.report.range_ends;
    },
    miniCards() {
        return [
            { title: 'Transactions', value: this.report.total_transactions, subtitle: 'Transactions' },
            { title: 'Sales Per Transactions', value: this.formatCurrency(this.report.sales_per_transaction || 0), subtitle: 'Transactions' },
            { title: 'Product Sold', value: this.report.products_sold, subtitle: 'Products' },
            { title: 'Product Per Transaction', value: (this.report.products_per_transaction || 0).toFixed(1), subtitle: 'Products' },
        ];
    },
    topStats() {
        return [
            { title: 'Top Sales', value: this.formatCurrency(this.report.top_sales || 0) },
            { title: 'Top Taxes', value: this.formatCurrency(this.report.top_taxes || 0) },
            { title: 'Top Incomes', value: this.formatCurrency(this.report.top_incomes || 0) },
            { title: 'Top Expenses', value: this.formatCurrency(this.report.top_expenses || 0) },
        ]
    }
  },
  methods: {
    // ## METHOD UPDATED TO HANDLE LOADING STATE ##
    fetchAllData() {
      if (this.loading) return; // Prevent multiple clicks while loading
      this.loading = true;

      // Read Vite env and normalize (remove trailing slash if present)
      const apiBaseUrlRaw = import.meta.env.VITE_API_BASE_URL || '';
      const apiBaseUrl = apiBaseUrlRaw.replace(/\/$/, '');

  // Detect store id from current pathname for MultiStore regular mode.
  // NsMultiStore expects api paths like: /api/store/{id}/dashboard/...
  const currentPath = window.location.pathname;
  const storeMatch = currentPath.match(/\/dashboard\/store\/(\d+)(?:\/|$)/) || currentPath.match(/\/store\/(\d+)(?:\/|$)/);

  // Compute API root and dashboard base. If VITE_API_BASE_URL is
  // something like '/api/dashboard' or 'http://host/api/dashboard',
  // we strip the trailing '/dashboard' to get the API root.
  const apiRoot = apiBaseUrl.replace(/\/dashboard$/i, '');
  const base = storeMatch ? `${apiRoot}/store/${storeMatch[1]}/dashboard` : `${apiRoot}/dashboard`;

      // Helper to safely parse JSON only when response is ok
      const safeJson = (res) => {
        if (!res.ok) {
          return res.text().then(t => { throw new Error(`${res.status} ${res.statusText} - ${t}`) });
        }
        return res.json();
      };

        // Try store-prefixed dashboard endpoint first, then fall back to
        // non-store API dashboard path if the first returns 404 / non-ok.
        const fetchWithFallback = (path) => {
          const attempt = (url) => fetch(url, { credentials: 'include', headers: { 'Accept': 'application/json' } }).then(safeJson).catch(err => {
            // If the server replied with 401, add a hint that the user might need to authenticate
            if (err.message && err.message.indexOf('401') !== -1) {
              console.warn('Request returned 401. Make sure you are authenticated (Sanctum session cookie) or call /sanctum/csrf-cookie before API requests.');
            }
            throw err;
          });

          const primary = `${base.replace(/\/$/, '')}/${path.replace(/^\//, '')}`;
          const fallbackBase = `${apiRoot.replace(/\/$/, '')}/dashboard`;
          const fallback = `${fallbackBase.replace(/\/$/, '')}/${path.replace(/^\//, '')}`;

          return attempt(primary).catch(err => {
            // If primary failed with 404 or similar, try fallback. Log primary error.
            console.warn(`Primary fetch failed (${primary}):`, err.message || err);
            return attempt(fallback).catch(err2 => {
              console.warn(`Fallback fetch failed (${fallback}):`, err2.message || err2);
              throw err2;
            });
          });
        };

      const promises = [
        // Fetch general report data
  fetchWithFallback('data')
          .then(data => {
            this.report.total_income = data.total_income;
            this.report.total_paid_orders_count = data.total_paid_orders_count;
            this.report.total_unpaid_orders_count = data.total_unpaid_orders_count;
          })
          .catch(err => { console.error("Gagal ambil data report:", err); }),

          fetchWithFallback('openclosed')
          .then(data => {
            this.report.open_orders = data.open_orders;
            this.report.closed_orders = data.closed_orders;
          })
          .catch(err => { console.error("Gagal ambil data report:", err); }),

          
        
  // Fetch best customers
  fetchWithFallback('best-customers')
          .then(data => { this.bestCustomers = data; })
          .catch(err => { console.error('Error fetching best customers:', err); }),

        // Fetch recent orders for the chart
  fetchWithFallback('recent-orders')
          .then(orders => {
            if (orders && orders.length > 0) {
              this.recentOrdersChartData = {
                labels: orders.map(order => new Date(order.created_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })),
                datasets: [{
                    label: 'Order Total',
                    backgroundColor: '#3B82F6',
                    data: orders.map(order => order.total)
                }]
              };
            } else {
              this.recentOrdersChartData = null; // Clear chart if no data
            }
          })
          .catch(err => { console.error('Error fetching recent orders:', err); }),
          
        // Fetch sold products data
  fetchWithFallback('sold-products')
          .then(data => {
              this.report.total_transactions = data.total_transactions;
              this.report.sales_per_transaction = data.sales_per_transaction;
              this.report.products_sold = data.total_products_sold;
              this.report.products_per_transaction = data.product_per_transaction;
          })
          .catch(err => { console.error('Error fetching sold products:', err); }),

        // Fetch top stats
  fetchWithFallback('top-stats')
          .then(data => {
            this.report.top_sales = data.top_sales;
            this.report.top_taxes = data.top_taxes;
            this.report.top_incomes = data.top_incomes;
            this.report.top_expenses = data.top_expenses; 
          })
          .catch(err => { console.error('Error fetching top stats:', err); })
      ];
      
      // After all fetches are settled (succeed or fail), stop loading
      Promise.allSettled(promises)
        .finally(() => {
          this.report.range_ends = new Date().toLocaleString('id-ID', {
              dateStyle: 'long',
              timeStyle: 'short'
          });
          this.loading = false;
        });
    },
    formatCurrency(value) {
        return new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            minimumFractionDigits: 0,
            maximumFractionDigits: 0
        }).format(value);
    }
  },
  mounted() {
    this.fetchAllData();
  }
}
</script>