<template>
  <div class="p-4 sm:p-6 lg:p-8 flex-1 flex flex-col min-h-0">
    <button @click="showCreateModal = true"
      class="sm:hidden fixed bottom-6 right-6 z-20 bg-blue-600 hover:bg-blue-700 text-white w-14 h-14 rounded-full shadow-lg flex items-center justify-center transition-transform hover:scale-110">
      <i class="las la-plus text-3xl"></i>
    </button>
    
    <div class="flex-shrink-0 mb-6">
      <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center">
        <div>
          <nav class="text-sm font-medium mb-2" aria-label="Breadcrumb">
            <ol class="list-none p-0 inline-flex space-x-2 items-center text-slate-600 dark:text-slate-400">
              <li><a href="#" class="hover:text-blue-600"><i class="las la-home text-lg"></i></a></li>
              <li><i class="las la-angle-right text-sm"></i></li>
              <li><a href="#" class="hover:text-blue-600">POS</a></li>
              <li><i class="las la-angle-right text-sm"></i></li>
              <li><span class="text-slate-500 dark:text-slate-500">Pelanggan</span></li>
            </ol>
          </nav>
          <h1 class="text-3xl font-bold text-slate-900 dark:text-white">Pelanggan</h1>
        </div>
        <button @click="showCreateModal = true"
          class="hidden sm:flex w-full sm:w-auto bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 mt-4 sm:mt-0 rounded-lg shadow-md transition-colors items-center justify-center">
          <i class="las la-plus text-xl mr-2"></i>
          <span>Tambah Pelanggan</span>
        </button>
      </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-6 flex-shrink-0">
      <div v-for="stat in stats" :key="stat.label" class="bg-white dark:bg-slate-800 rounded-xl shadow p-5">
        <p class="text-sm text-slate-500 dark:text-slate-400">{{ stat.label }}</p>
        <p class="text-2xl font-bold text-slate-800 dark:text-white mt-1">{{ formatCurrency(stat.value) }}</p>
      </div>
    </div>

    <div class="bg-white dark:bg-slate-800 rounded-xl shadow p-4 sm:p-6 flex-1 flex flex-col overflow-hidden min-h-0">
      <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center mb-4 flex-shrink-0">
        <h2 class="text-lg font-semibold text-slate-800 dark:text-white mb-3 sm:mb-0">Daftar Pelanggan</h2>
        <div class="w-full sm:w-auto sm:max-w-xs">
          <div class="relative">
            <span class="absolute inset-y-0 left-0 flex items-center pl-3"><i class="las la-search text-slate-400"></i></span>
            <input v-model="searchQuery" type="text" placeholder="Cari pelanggan..." class="w-full pl-10 pr-4 py-2 border border-slate-300 dark:border-slate-600 rounded-lg bg-slate-50 dark:bg-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500 transition">
          </div>
        </div>
      </div>

      <div class="flex-1 overflow-y-auto -mx-4 -mb-4 sm:-mx-6 sm:-mb-6">
        <div v-if="isLoading" class="flex justify-center items-center h-full"><i class="las la-spinner la-spin text-4xl text-slate-500"></i></div>
        <div v-else-if="!isLoading && filteredCustomers.length === 0" class="flex flex-col justify-center items-center h-full text-slate-500">
          <i class="las la-users-cog text-5xl"></i>
          <p class="mt-2">Pelanggan tidak ditemukan.</p>
        </div>
        
        <div v-else>
          <div class="md:hidden px-4 pb-4">
            <div v-for="customer in filteredCustomers" :key="customer.id" class="bg-slate-50 dark:bg-slate-700/50 rounded-lg p-4 mb-3 shadow">
              <div class="flex justify-between items-start">
                <div>
                  <p class="font-bold text-slate-900 dark:text-white">{{ customer.first_name }} {{ customer.last_name }}</p>
                  <span class="px-2 py-0.5 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200">{{ customer.group?.name || 'Tidak ada grup' }}</span>
                </div>
                <button @click="showOrderDetail(customer)" class="text-sm text-blue-600 hover:text-blue-900 font-semibold">Detail</button>
              </div>
              <div class="mt-4 pt-4 border-t border-slate-200 dark:border-slate-600 text-sm space-y-2">
                <div class="flex justify-between">
                  <span class="text-slate-500 dark:text-slate-400">Email:</span>
                  <span class="font-medium text-slate-700 dark:text-slate-300 truncate">{{ customer.email || '-' }}</span>
                </div>
                <div class="flex justify-between">
                  <span class="text-slate-500 dark:text-slate-400">Telepon:</span>
                  <span class="font-medium text-slate-700 dark:text-slate-300">{{ customer.phone || '-' }}</span>
                </div>
                <div class="flex justify-between">
                  <span class="text-slate-500 dark:text-slate-400">Total Beli:</span>
                  <span class="font-bold text-blue-600 dark:text-blue-400">{{ formatCurrency(customer.purchases_amount) }}</span>
                </div>
              </div>
            </div>
          </div>

          <table class="hidden md:table min-w-full w-full text-sm">
            <thead class="bg-slate-50 dark:bg-slate-700/50 sticky top-0 z-10">
              <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 dark:text-slate-300 uppercase tracking-wider">Nama</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 dark:text-slate-300 uppercase tracking-wider">Grup</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 dark:text-slate-300 uppercase tracking-wider">Email & Telepon</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 dark:text-slate-300 uppercase tracking-wider">Total Pembelian</th>
                <th class="px-6 py-3 text-right text-xs font-medium text-slate-500 dark:text-slate-300 uppercase tracking-wider">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
              <tr v-for="customer in filteredCustomers" :key="customer.id" class="hover:bg-slate-50 dark:hover:bg-slate-700/50">
                <td class="px-6 py-4 whitespace-nowrap"><div class="text-sm font-medium text-slate-900 dark:text-white">{{ customer.first_name }} {{ customer.last_name }}</div></td>
                <td class="px-6 py-4 whitespace-nowrap"><span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200">{{ customer.group?.name || 'Tidak ada grup' }}</span></td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-500 dark:text-slate-400"><div>{{ customer.email }}</div><div>{{ customer.phone }}</div></td>
                 <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-500 dark:text-slate-400">
                  {{ formatCurrency(customer.purchases_amount) }}
                </td>
               <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                  <button @click="showOrderDetail(customer)" class="text-blue-600 hover:text-blue-900">Detail</button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <CustomerFormModal 
      :show="showCreateModal" 
      @close="showCreateModal = false"
      @save="handleSaveCustomer"
    />
    <OrderDetailModal 
      :show="showDetailModal"
      :order="selectedOrder"
      @close="showDetailModal = false"
    />
  </div>
</template>

<script>
import axios from 'axios';
import CustomerFormModal from '~/components/CustomerFormModal.vue';
import OrderDetailModal from '~/components/OrderDetailModal.vue';

export default {
    name: 'NsPelangganPage',
    components: {
        CustomerFormModal,
        OrderDetailModal
    },
    data() {
        return {
            isLoading: true,
            customers: [],
            searchQuery: '',
            stats: [
                { label: 'Pembelian (Rp)', key: 'pembelian', value: 0 },
                { label: 'Terhutang (Rp)', key: 'terhutang', value: 0 },
                { label: 'Jumlah Dompet (Rp)', key: 'jumlah_dompet', value: 0 },
            ],
            showCreateModal: false,
            showDetailModal: false,
            selectedOrder: null,
        };
    },
    computed: {
        filteredCustomers() {
            if (!this.searchQuery) return this.customers;
            const query = this.searchQuery.toLowerCase();
            return this.customers.filter(customer => {
                const fullName = `${customer.first_name || ''} ${customer.last_name || ''}`.toLowerCase();
                return fullName.includes(query) || 
                       (customer.email && customer.email.toLowerCase().includes(query)) ||
                       (customer.phone && customer.phone.includes(query));
            });
        }
    },
    mounted() {
        this.fetchData();
    },
    methods: {
        // ✅ FIX: Isi method fetchData() yang sebelumnya hilang, kini dikembalikan
        async fetchData() {
            this.isLoading = true;
            try {
                const response = await axios.get('/api/customers-dashboard');
                this.customers = response.data.customers;
                const apiStats = response.data.stats;
                this.stats.forEach(stat => {
                    if (apiStats.hasOwnProperty(stat.key)) {
                        stat.value = apiStats[stat.key];
                    }
                });
            } catch (error) {
                console.error("Gagal memuat data dashboard pelanggan:", error);
                alert("Terjadi kesalahan saat memuat data.");
            } finally {
                this.isLoading = false;
            }
        },
        
        // ✅ FIX: Isi method formatCurrency() yang sebelumnya hilang, kini dikembalikan
        formatCurrency(value) {
            return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(value || 0);
        },

        // ✅ FIX: Isi method handleSaveCustomer() yang sebelumnya hilang, kini dikembalikan
      async handleSaveCustomer(formData) {
    try {
        // Bagian ini sudah benar
        await axios.post('/api/customers', formData);
        alert('Pelanggan baru berhasil ditambahkan!');
        this.showCreateModal = false;
        await this.fetchData();
    } catch (error) {
        // ✅ PERBAIKAN: Tampilkan pesan error yang lebih spesifik dari server
        console.error("Gagal menambah pelanggan (objek error Axios):", error);

        if (error.response && error.response.data && error.response.data.error) {
            // Jika backend mengirim detail error, tampilkan itu
            console.error("DETAIL ERROR DARI SERVER:", error.response.data);
            alert(`Gagal menambah pelanggan:\n\n${error.response.data.error}`);
        } else {
            // Pesan error umum jika tidak ada detail
            alert("Gagal menambah pelanggan. Terjadi kesalahan yang tidak diketahui di server.");
        }
    }
},

        // Method baru untuk menampilkan detail order
        async showOrderDetail(customer) {
            try {
                this.selectedOrder = null;
                this.showDetailModal = true;
                const response = await axios.get(`/api/customers/${customer.id}/orders`);
                
                if (response.data && response.data.length > 0) {
                    this.selectedOrder = response.data[0];
                } else {
                    alert(`Pelanggan "${customer.first_name}" belum memiliki riwayat pesanan.`);
                    this.showDetailModal = false;
                }
            } catch (error) {
                console.error("Gagal mengambil detail order:", error);
                alert("Gagal mengambil detail pesanan.");
                this.showDetailModal = false;
            }
        }
    }
}
</script>