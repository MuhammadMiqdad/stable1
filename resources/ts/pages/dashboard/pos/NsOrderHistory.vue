<template>
  <div class="w-full h-full bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200/60 dark:border-slate-700/60 p-3 sm:p-4 lg:p-6 flex flex-col">
    <!-- Header Section -->
    <div class="flex-shrink-0 mb-4 sm:mb-6 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 sm:gap-4">
      <div class="flex-1">
        <h1 class="text-xl sm:text-2xl lg:text-3xl font-bold text-slate-800 dark:text-white">Order History</h1>
        <p class="text-sm sm:text-base text-slate-500 dark:text-slate-400 mt-1">Lihat dan kelola semua transaksi.</p>
      </div>
      
      <button 
        @click="goBack" 
        class="flex-shrink-0 flex items-center gap-2 px-3 sm:px-5 py-2 sm:py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-700 dark:hover:bg-slate-600 transition-all duration-200 font-medium text-slate-700 dark:text-slate-200 shadow-sm text-sm sm:text-base">
        <i class="las la-arrow-left text-base sm:text-lg"></i>
        <span>Kembali</span>
      </button>
    </div>

    <!-- Search Section -->
    <div class="mb-4 sm:mb-6 flex-shrink-0">
      <div class="relative w-full sm:max-w-lg">
        <span class="absolute inset-y-0 left-0 flex items-center pl-3 sm:pl-4">
          <i class="las la-search text-slate-400 text-base sm:text-lg"></i>
        </span>
        <input 
          v-model="searchQuery"
          type="text" 
          placeholder="Cari ID Pesanan atau Nama Customer..."
          class="w-full pl-10 sm:pl-12 pr-3 sm:pr-4 py-2.5 sm:py-3 border border-slate-300 dark:border-slate-600 rounded-xl bg-white dark:bg-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200 text-sm"
        >
      </div>
    </div>
    
    <!-- Content Section -->
    <div class="flex-auto overflow-hidden">
      <!-- Loading State -->
      <div v-if="isLoading" class="flex flex-col items-center justify-center h-48 sm:h-64 text-slate-500">
        <i class="las la-spinner la-spin text-4xl sm:text-5xl mb-3"></i>
        <span class="text-base sm:text-lg">Memuat data pesanan...</span>
      </div>
      
      <!-- Empty State -->
      <div v-else-if="paginatedOrders.length === 0" class="flex items-center justify-center h-48 sm:h-64 text-center text-slate-500">
        <div>
          <i class="las la-inbox text-5xl sm:text-6xl mb-4 opacity-50"></i>
          <p class="text-base sm:text-lg px-4">Tidak ada data pesanan yang cocok dengan pencarian Anda.</p>
        </div>
      </div>

      <!-- Orders Table/Cards -->
      <div v-else class="h-full">
        <!-- Mobile Cards -->
        <div class="space-y-3 sm:space-y-4 md:hidden overflow-y-auto h-full">
          <div 
            v-for="order in paginatedOrders" 
            :key="order.id" 
            @click="openOrderDetail(order)"
            class="bg-gradient-to-r from-white to-slate-50 dark:from-slate-700 dark:to-slate-700/80 p-4 sm:p-5 rounded-xl border border-slate-200 dark:border-slate-600 hover:shadow-lg hover:border-blue-300 dark:hover:border-blue-500 transition-all duration-300 cursor-pointer"
          >
            <div class="flex justify-between items-start">
              <div class="flex-1 min-w-0">
                <h3 class="font-semibold text-slate-800 dark:text-slate-100 text-base sm:text-lg mb-1 truncate">{{ order.customer }}</h3>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 font-mono mb-2">{{ order.id }}</p>
                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300">{{ order.date }}</p>
              </div>
              <div class="flex flex-col items-end ml-3 sm:ml-4">
                <p class="font-bold text-lg sm:text-xl text-slate-800 dark:text-slate-100 mb-2">
                  Rp {{ typeof order.total === 'number' ? order.total.toLocaleString('id-ID') : '0' }}
                </p>
                <span 
                  :class="order.status === 'paid' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300' : 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300'" 
                  class="px-2 sm:px-3 py-1 text-xs sm:text-sm font-medium rounded-full capitalize"
                >
                  {{ order.status }}
                </span>
              </div>
            </div>
          </div>
        </div>

        <!-- Tablet View -->
        <div class="hidden md:block lg:hidden h-full overflow-hidden">
          <div class="border border-slate-200 dark:border-slate-700 rounded-xl overflow-hidden shadow-sm bg-white dark:bg-slate-800 h-full flex flex-col">
            <div class="overflow-x-auto flex-auto">
              <table class="w-full text-sm">
                <thead class="bg-gradient-to-r from-slate-50 to-slate-100 dark:from-slate-700 dark:to-slate-800 sticky top-0 z-10">
                  <tr class="text-left">
                    <th class="px-4 py-3 text-sm font-semibold text-slate-700 dark:text-slate-300">Order ID</th>
                    <th class="px-4 py-3 text-sm font-semibold text-slate-700 dark:text-slate-300">Customer</th>
                    <th class="px-4 py-3 text-sm font-semibold text-slate-700 dark:text-slate-300">Tanggal</th>
                    <th class="px-4 py-3 text-sm font-semibold text-slate-700 dark:text-slate-300">Total</th>
                    <th class="px-4 py-3 text-sm font-semibold text-slate-700 dark:text-slate-300 text-center">Status</th>
                    <th class="px-4 py-3 text-sm font-semibold text-slate-700 dark:text-slate-300 text-center">Aksi</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                  <tr v-for="order in paginatedOrders" :key="order.id" class="hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors duration-200">
                    <td class="px-4 py-3 font-mono text-sm font-medium text-blue-600 dark:text-blue-400">{{ order.id }}</td>
                    <td class="px-4 py-3 font-medium text-slate-800 dark:text-slate-100">{{ order.customer }}</td>
                    <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ order.date }}</td>
                    <td class="px-4 py-3 font-semibold text-slate-800 dark:text-slate-100">Rp {{ typeof order.total === 'number' ? order.total.toLocaleString('id-ID') : '0' }}</td>
                    <td class="px-4 py-3 text-center">
                      <span 
                        :class="order.status === 'paid' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300' : 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300'" 
                        class="px-2 py-1 text-xs font-medium rounded-full capitalize"
                      >
                        {{ order.status }}
                      </span>
                    </td>
                    <td class="px-4 py-3 text-center">
                      <button 
                        @click="openOrderDetail(order)" 
                        class="inline-flex items-center px-2 py-1 text-xs font-medium text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300 hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded-lg transition-all duration-200"
                      >
                        <i class="las la-eye mr-1"></i>
                        Details
                      </button>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Desktop Table -->
        <div class="hidden lg:block h-full overflow-hidden">
          <div class="border border-slate-200 dark:border-slate-700 rounded-xl overflow-hidden shadow-sm bg-white dark:bg-slate-800 h-full flex flex-col">
            <div class="overflow-x-auto flex-auto">
              <table class="w-full">
                <thead class="bg-gradient-to-r from-slate-50 to-slate-100 dark:from-slate-700 dark:to-slate-800 sticky top-0 z-10">
                  <tr class="text-left">
                    <th class="px-6 py-4 text-sm font-semibold text-slate-700 dark:text-slate-300 w-1/6">Order ID</th>
                    <th class="px-6 py-4 text-sm font-semibold text-slate-700 dark:text-slate-300 w-1/4">Customer</th>
                    <th class="px-6 py-4 text-sm font-semibold text-slate-700 dark:text-slate-300 w-1/6">Tanggal</th>
                    <th class="px-6 py-4 text-sm font-semibold text-slate-700 dark:text-slate-300 w-1/6">Total</th>
                    <th class="px-6 py-4 text-sm font-semibold text-slate-700 dark:text-slate-300 text-center w-1/8">Status</th>
                    <th class="px-6 py-4 text-sm font-semibold text-slate-700 dark:text-slate-300 text-center w-1/8">Aksi</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                  <tr v-for="order in paginatedOrders" :key="order.id" class="hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors duration-200">
                    <td class="px-6 py-4 font-mono text-sm font-medium text-blue-600 dark:text-blue-400">{{ order.id }}</td>
                    <td class="px-6 py-4 font-medium text-slate-800 dark:text-slate-100">{{ order.customer }}</td>
                    <td class="px-6 py-4 text-slate-600 dark:text-slate-300">{{ order.date }}</td>
                    <td class="px-6 py-4 font-semibold text-slate-800 dark:text-slate-100">Rp {{ typeof order.total === 'number' ? order.total.toLocaleString('id-ID') : '0' }}</td>
                    <td class="px-6 py-4 text-center">
                      <span 
                        :class="order.status === 'paid' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300' : 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300'" 
                        class="px-3 py-1 text-sm font-medium rounded-full capitalize"
                      >
                        {{ order.status }}
                      </span>
                    </td>
                    <td class="px-6 py-4 text-center">
                      <button 
                        @click="openOrderDetail(order)" 
                        class="inline-flex items-center px-3 py-1.5 text-sm font-medium text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300 hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded-lg transition-all duration-200"
                      >
                        <i class="las la-eye mr-1"></i>
                        Details
                      </button>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Pagination -->
    <div v-if="totalPages > 1 && !isLoading" class="flex-shrink-0 mt-4 sm:mt-6 flex justify-center items-center gap-2 sm:gap-3">
       <button 
        @click="currentPage--"
        :disabled="currentPage === 1"
        class="flex items-center gap-1 sm:gap-2 px-3 sm:px-4 py-2 sm:py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-700 dark:hover:bg-slate-600 text-xs sm:text-sm font-medium disabled:opacity-50 disabled:cursor-not-allowed transition-all duration-200 shadow-sm"
      >
        <i class="las la-chevron-left"></i>
        <span class="hidden sm:inline">Sebelumnya</span>
        <span class="sm:hidden">Prev</span>
      </button>

      <div class="flex items-center gap-2 px-2 sm:px-4 py-2">
        <span class="text-xs sm:text-sm font-medium text-slate-600 dark:text-slate-300">
          <span class="hidden sm:inline">Halaman {{ currentPage }} dari {{ totalPages }}</span>
          <span class="sm:hidden">{{ currentPage }}/{{ totalPages }}</span>
        </span>
      </div>

      <button 
        @click="currentPage++"
        :disabled="currentPage === totalPages"
        class="flex items-center gap-1 sm:gap-2 px-3 sm:px-4 py-2 sm:py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-700 dark:hover:bg-slate-600 text-xs sm:text-sm font-medium disabled:opacity-50 disabled:cursor-not-allowed transition-all duration-200 shadow-sm"
      >
        <span class="hidden sm:inline">Selanjutnya</span>
        <span class="sm:hidden">Next</span>
        <i class="las la-chevron-right"></i>
      </button>
    </div>

    <!-- Modal -->
    <transition name="modal-fade">
      <div v-if="showModal && selectedOrder" @click.self="closeModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center z-50 p-4">
        <div class="bg-white dark:bg-slate-800 p-6 sm:p-8 rounded-2xl w-full max-w-sm sm:max-w-lg shadow-2xl relative transform transition-all max-h-[90vh] overflow-y-auto">
          <div class="flex justify-between items-center mb-4 sm:mb-6">
             <h3 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-white">Detail Pesanan</h3>
             <button @click="closeModal" class="p-2 rounded-full hover:bg-slate-100 dark:hover:bg-slate-700 transition-colors">
              <i class="las la-times text-xl sm:text-2xl text-slate-500"></i>
            </button>
          </div>
          <div class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <span class="text-sm text-slate-500 dark:text-slate-400">ID Pesanan</span>
                <p class="font-mono font-semibold text-slate-800 dark:text-slate-100 break-all">{{ selectedOrder.id }}</p>
              </div>
              <div>
                <span class="text-sm text-slate-500 dark:text-slate-400">Customer</span>
                <p class="font-semibold text-slate-800 dark:text-slate-100">{{ selectedOrder.customer }}</p>
              </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <span class="text-sm text-slate-500 dark:text-slate-400">Tanggal</span>
                <p class="font-semibold text-slate-800 dark:text-slate-100">{{ selectedOrder.date }}</p>
              </div>
              <div>
                <span class="text-sm text-slate-500 dark:text-slate-400">Status</span>
                <span 
                  :class="selectedOrder.status === 'paid' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300' : 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300'" 
                  class="inline-block px-3 py-1 text-sm font-medium rounded-full capitalize mt-1"
                >
                  {{ selectedOrder.status }}
                </span>
              </div>
            </div>
            <div class="border-t border-slate-200 dark:border-slate-700 pt-4">
              <div class="flex flex-col sm:flex-row justify-between sm:items-center gap-2">
                <span class="text-base sm:text-lg font-semibold text-slate-700 dark:text-slate-300">Total Pembayaran</span> 
                <span class="text-xl sm:text-2xl font-bold text-blue-600 dark:text-blue-400">Rp {{ selectedOrder.total.toLocaleString('id-ID') }}</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </transition>
  </div>
</template>

<script>
import axios from 'axios';

export default {
  name: 'NsOrderHistory',
  data() {
    return {
      searchQuery: '',
      isLoading: true,
      orders: [],
      showModal: false,
      selectedOrder: null,
      currentPage: 1,
      pageSize: 8 // Jumlah item per halaman, bisa disesuaikan
    };
  },
  computed: {
    filteredOrders() {
      if (!this.searchQuery) return this.orders;
      const query = this.searchQuery.toLowerCase();
      return this.orders.filter(order => {
        return order.customer.toLowerCase().includes(query) || 
               order.id.toLowerCase().includes(query);
      });
    },
    paginatedOrders() {
      const start = (this.currentPage - 1) * this.pageSize;
      const end = start + this.pageSize;
      return this.filteredOrders.slice(start, end);
    },
    totalPages() {
      return Math.ceil(this.filteredOrders.length / this.pageSize);
    }
  },
  watch: {
    searchQuery() {
      this.currentPage = 1;
    }
  },
  mounted() {
    this.fetchOrders();
  },
  methods: {
    goBack() {
      this.$emit('close-view');
    },

    openOrderDetail(order) {
      this.selectedOrder = order;
      this.showModal = true;
    },
    
    closeModal() {
      this.showModal = false;
      // Beri sedikit waktu untuk animasi transisi sebelum data di-reset
      setTimeout(() => {
        this.selectedOrder = null;
      }, 300);
    },
    
    async fetchOrders() {
      this.isLoading = true;
      try {
        // Mengembalikan fungsi asli untuk mengambil data dari API
        const response = await axios.get('/api/orders');
        
        this.orders = response.data.map(order => {
          const customerName = (order.customer && order.customer.first_name)
            ? `${order.customer.first_name} ${order.customer.last_name || ''}`.trim()
            : 'Guest Customer';
          return {
            id: order.code,
            customer: customerName,
            date: new Date(order.created_at.replace(' ', 'T')).toLocaleDateString('id-ID', {
              day: '2-digit', month: 'long', year: 'numeric'
            }),
            total: parseFloat(order.total) || 0,
            status: order.payment_status
          };
        })
        // Tambahan opsional: Mengurutkan data dari yang paling baru
        .sort((a, b) => new Date(b.date).getTime() - new Date(a.date).getTime());

      } catch (error) {
        console.error("Gagal mengambil riwayat pesanan:", error);
        // Anda bisa menambahkan notifikasi error untuk pengguna di sini
      } finally {
        this.isLoading = false;
      }
    }
  }
};
</script>

<style scoped>
.modal-fade-enter-active,
.modal-fade-leave-active {
  transition: opacity 0.3s ease;
}
.modal-fade-enter-active .transform,
.modal-fade-leave-active .transform {
  transition: all 0.3s ease;
}
.modal-fade-enter-from,
.modal-fade-leave-to {
  opacity: 0;
}
.modal-fade-enter-from .transform,
.modal-fade-leave-to .transform {
  transform: translateY(20px) scale(0.95);
}
</style>