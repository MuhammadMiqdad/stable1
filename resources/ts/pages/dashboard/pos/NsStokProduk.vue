<template>
    <div class="h-screen bg-slate-50 dark:bg-slate-900 grid grid-rows-[auto_1fr] overflow-hidden">
      
      <div class="flex-shrink-0 px-4 sm:px-6 lg:px-8 pt-4 sm:pt-6">
        <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center">
          <nav class="text-sm font-medium mb-4 sm:mb-0" aria-label="Breadcrumb">
            <ol class="list-none p-0 inline-flex space-x-2 items-center text-slate-600 dark:text-slate-400">
              <li><a href="#" class="hover:text-blue-600"><i class="las la-home text-lg"></i></a></li>
              <li><i class="las la-angle-right text-sm"></i></li>
              <li><a href="#" class="hover:text-blue-600">POS</a></li>
              <li><i class="las la-angle-right text-sm"></i></li>
              <li><span class="text-slate-500 dark:text-slate-500"> Produk</span></li>
            </ol>
          </nav>
          <button @click="openAddModal" class="hidden md:flex bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg shadow-md hover:shadow-lg transition-all duration-300 items-center justify-center">
            <i class="las la-plus text-xl mr-2"></i>
            <span>Tambah Produk</span>
          </button>
        </div>
        <h1 class="text-4xl font-bold text-slate-800 dark:text-white mt-6 mb-4"> Produk</h1>
      </div>

      <div class="overflow-y-auto px-4 sm:px-6 lg:px-8 pb-20 md:pb-4">
        <div class="bg-white dark:bg-slate-800/50 rounded-xl shadow-lg border border-slate-200 dark:border-slate-700 flex flex-col h-full">
          
          <div class="p-4 sm:p-6 flex-shrink-0 border-b border-slate-200 dark:border-slate-700">
            <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center mb-4">
              <h2 class="text-lg font-semibold text-slate-800 dark:text-white mb-3 sm:mb-0">Daftar Menu Tersedia</h2>
              <div class="w-full sm:w-auto sm:max-w-xs">
                <div class="relative">
                  <span class="absolute inset-y-0 left-0 flex items-center pl-3"><i class="las la-search text-slate-400"></i></span>
                  <input v-model="searchQuery" type="text" placeholder="Cari menu..." class="w-full pl-10 pr-4 py-2 border border-slate-300 dark:border-slate-600 rounded-lg bg-slate-50 dark:bg-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all duration-300">
                </div>
              </div>
            </div>
            <nav class="flex space-x-2 pb-2 -mx-2 px-2 overflow-x-auto">
              <button @click="setActiveCategory('all')" :class="activeCategory === 'all' ? 'bg-blue-600 text-white shadow' : 'bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-600'" class="px-4 py-2 rounded-full text-sm font-semibold whitespace-nowrap transition-all duration-200">
                Semua Menu
              </button>
              <button v-for="category in categories" :key="category" @click="setActiveCategory(category)" :class="activeCategory === category ? 'bg-blue-600 text-white shadow' : 'bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-600'" class="px-4 py-2 rounded-full text-sm font-semibold whitespace-nowrap transition-all duration-200">
                {{ category }}
              </button>
            </nav>
          </div>

          <div class="flex-1 overflow-y-auto p-4 sm:p-6">
              
            <div v-if="isLoading" class="flex justify-center items-center h-full">
              <i class="las la-spinner la-spin text-5xl text-blue-500"></i>
            </div>
        
            <div v-else-if="!isLoading && filteredProducts.length === 0" class="flex flex-col justify-center items-center h-full text-slate-500">
              <i class="las la-box-open text-6xl"></i>
              <p class="mt-4 text-center">Produk tidak ditemukan.<br>Coba kata kunci atau filter lain.</p>
            </div>
        
            <transition-group 
              v-else 
              tag="div" 
              name="product-list"
              appear
              class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4"
            >
              <div 
                v-for="(product, index) in filteredProducts" 
                :key="product.id"
                class="group/card bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 overflow-hidden transition-all duration-300 hover:shadow-xl hover:-translate-y-1"
                :style="{'--delay': index * 50 + 'ms'}"
              >
                <div class="relative aspect-[4/3] w-full overflow-hidden">
                  <img :src="product.featured_image" :alt="product.name" class="object-cover h-full w-full transition-transform duration-300 group-hover/card:scale-105" :class="{ 'opacity-50 grayscale': product.status === 'unavailable' }">
                  <button @click="toggleProductStatus(product)" 
                          :class="product.status === 'available' ? 'bg-green-500' : 'bg-slate-300 dark:bg-slate-600'"
                          class="absolute top-2 right-2 inline-flex flex-shrink-0 h-6 w-11 border-2 border-transparent rounded-full cursor-pointer transition-colors ease-in-out duration-200 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 dark:focus:ring-offset-slate-800">
                    <span :class="product.status === 'available' ? 'translate-x-5' : 'translate-x-0'" class="pointer-events-none inline-block h-5 w-5 rounded-full bg-white shadow-lg transform ring-0 transition ease-in-out duration-200"></span>
                  </button>
                </div>
                
                <div class="p-3">
                  <div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mb-1 truncate">{{ product.category?.name || 'Uncategorized' }}</p>
                    <h3 class="font-bold text-slate-800 dark:text-white truncate" :title="product.name">{{ product.name }}</h3>
                    <p class="text-sm font-semibold text-blue-600 dark:text-blue-400">{{ formatCurrency(product.display_price) }}</p>
                  </div>

                  <!-- <div class="mt-3 pt-3 border-t border-slate-100 dark:border-slate-700">
                    <div class="flex justify-between items-center text-xs mb-1">
                      <span class="text-slate-500 dark:text-slate-400"></span>
                      <span class="font-bold" :class="getStockInfo(product.total_stock).textClass">{{ product.total_stock }}</span>
                    </div>
                    <div class="w-full bg-slate-200 dark:bg-slate-700 rounded-full h-1.5">
                      <div :class="getStockInfo(product.total_stock).bgClass" class="h-1.5 rounded-full transition-all duration-500" :style="{ width: getStockInfo(product.total_stock).percentage + '%' }"></div>
                    </div>
                  </div> -->

                  <div class="mt-2 flex justify-end items-center h-9">
                      <button @click="openEditModal(product)" title="Edit Produk" class="w-9 h-9 flex items-center justify-center rounded-full text-blue-600 hover:bg-blue-100 dark:hover:bg-blue-900/50 hover:text-blue-700 dark:hover:text-blue-400 transition-colors">
                          <i class="las la-pencil-alt text-lg"></i>
                      </button>
                      <button @click="confirmDelete(product)" title="Hapus Produk" class="w-9 h-9 flex items-center justify-center rounded-full text-red-600 hover:bg-red-100 dark:hover:bg-red-900/50 hover:text-red-700 dark:hover:text-red-400 transition-colors">
                          <i class="las la-trash text-lg"></i>
                      </button>
                  </div>
                </div>
              </div>
            </transition-group>
          </div>
        </div>
      </div>

      <button @click="openAddModal" class="md:hidden fixed bottom-6 right-6 z-20 bg-blue-600 hover:bg-blue-700 text-white w-14 h-14 rounded-full shadow-lg flex items-center justify-center transition-transform hover:scale-110">
        <i class="las la-plus text-3xl"></i>
      </button>

      <ProductModal 
        :show="showModal" 
        :product-id="currentProduct ? currentProduct.id : null"
        :is-edit-mode="isEditMode"
        @close="closeModal"
        @save="handleSaveProduct"
      />
    </div>
  </template>

<style>
/* Animation for the product list */
.product-list-enter-active,
.product-list-leave-active {
  transition: all 0.4s cubic-bezier(0.55, 0, 0.1, 1);
  transition-delay: var(--delay);
}
.product-list-enter-from,
.product-list-leave-to {
  opacity: 0;
  transform: scale(0.9) translateY(20px);
}
.product-list-move {
  transition: transform 0.5s cubic-bezier(0.55, 0, 0.1, 1);
}
</style>


<script>
import axios from 'axios';
import ProductModal from '~/components/ProductModal.vue'; // Adjust path if necessary

// Configure axios defaults for proper CSRF and file uploads
axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

export default {
    name: 'NsProduk',
    components: {
        ProductModal 
    },
    data() {
        return {
            allProducts: [],
            categories: [],
            isLoading: true,
            searchQuery: '',
            activeCategory: 'all',
            showModal: false,
            currentProduct: null,
            isEditMode: false,
            // Assuming max stock is around 100 for percentage calculation.
            // Adjust this value if your typical max stock is much higher.
            maxStockReference: 100, 
        };
    },
    computed: {
        filteredProducts() {
            let products = this.allProducts;
            if (this.activeCategory !== 'all') {
                products = products.filter(p => p.category?.name === this.activeCategory);
            }
            if (this.searchQuery) {
                const query = this.searchQuery.toLowerCase();
                products = products.filter(p => p.name.toLowerCase().includes(query));
            }
            return products;
        }
    },
    mounted() {
        this.fetchProducts();
    },
    methods: {
        async fetchProducts() {
            this.isLoading = true;
            try {
                // ✅ FIX: Corrected API URL (remove extra 'w')
                const response = await axios.get('/api/products/stock-view');
                console.log('API Response:', response.data);
                
                // Handle different possible response formats
                let products = response.data;
                if (response.data.data) {
                    products = response.data.data;
                } else if (Array.isArray(response.data)) {
                    products = response.data;
                } else {
                    console.warn('Unexpected API response format:', response.data);
                    products = [];
                }
                
                this.allProducts = products.sort((a, b) => a.name.localeCompare(b.name));
                const categoryNames = products.map(p => p.category?.name).filter(Boolean);
                this.categories = [...new Set(categoryNames)].sort();
                
                console.log('Loaded products:', this.allProducts.length);
                console.log('Categories:', this.categories);
            } catch (error) {
                console.error("Failed to fetch product stock:", error);
                console.error("Error details:", error.response?.data || error.message);
                alert("Gagal memuat data produk. Silakan coba lagi.");
            } finally {
                this.isLoading = false;
            }
        },
        formatCurrency(value) {
            return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(value || 0);
        },
        setActiveCategory(category) {
            this.activeCategory = category;
        },
        // ✅ UPDATED: More comprehensive stock info for styling
        getStockInfo(stock) {
            const stockLevel = stock || 0;
            let percentage = (stockLevel / this.maxStockReference) * 100;
            if (percentage > 100) percentage = 100;

            if (stockLevel === 0) {
                return { percentage: 100, bgClass: 'bg-red-500', textClass: 'text-red-500' };
            }
            if (stockLevel <= 10) {
                return { percentage, bgClass: 'bg-yellow-500', textClass: 'text-yellow-500' };
            }
            return { percentage, bgClass: 'bg-green-500', textClass: 'text-green-500' };
        },
        openAddModal() {
            this.isEditMode = false;
            this.currentProduct = null;
            this.showModal = true;
        },
        openEditModal(product) {
            this.isEditMode = true;
            this.currentProduct = { ...product }; // Send a copy to avoid reactive issues
            this.showModal = true;
        },
        closeModal() {
            this.showModal = false;
            this.currentProduct = null;
        },
        // ✅ NEW: Toggle Product Status function
        async toggleProductStatus(product) {
            const originalStatus = product.status;
            const newStatus = originalStatus === 'available' ? 'unavailable' : 'available';
            
            // Optimistic update for instant UI feedback
            product.status = newStatus; 
            
            try {
               const response = await axios.post(`/api/products/${product.id}/toggle-status`, { 
                   status: newStatus 
               }, {
                   headers: {
                       'Content-Type': 'application/json',
                   }
               });
               console.log('Status updated:', response.data);
            } catch (error) {
                product.status = originalStatus; // Revert on failure
                console.error('Toggle status error:', error.response?.data || error.message);
                alert('Gagal mengubah status produk.');
            }
        },
        // ✅ NEW: Delete Product function
        async confirmDelete(product) {
            if (confirm(`Apakah Anda yakin ingin menghapus "${product.name}"? Aksi ini tidak dapat dibatalkan.`)) {
                try {
                    // Delete from server first
                    await axios.delete(`/api/products/${product.id}`);
                    
                    // Remove from local list only after successful deletion
                    this.allProducts = this.allProducts.filter(p => p.id !== product.id);
                    alert('Produk berhasil dihapus!');
                } catch (error) {
                    console.error("Failed to delete product:", error.response?.data || error.message);
                    
                    let errorMessage = "Gagal menghapus produk.";
                    if (error.response?.status === 404) {
                        errorMessage = "Produk tidak ditemukan.";
                    } else if (error.response?.status === 403) {
                        errorMessage = "Anda tidak memiliki izin untuk menghapus produk ini.";
                    } else if (error.response?.data?.message) {
                        errorMessage = error.response.data.message;
                    }
                    
                    alert(errorMessage);
                }
            }
        },
        async handleSaveProduct(payloadFromModal) {
            console.log('--- Isi Payload FormData ---');
            for (let pair of payloadFromModal.entries()) {
                console.log(pair[0] + ': ' + pair[1]);
            }
            console.log('--------------------------');
            
            this.isLoading = true;
            
            try {
                let response;
                
                if (this.isEditMode) {
                    // For edit mode, use PUT method with FormData
                    response = await axios.post(`/api/direct-update-product/${this.currentProduct.id}`, payloadFromModal, {
                        headers: {
                            'Content-Type': 'multipart/form-data',
                        }
                    });
                    console.log('Edit response:', response.data);
                } else {
                    // For add mode
                    response = await axios.post('/api/simple-products', payloadFromModal, {
                        headers: {
                            'Content-Type': 'multipart/form-data',
                        }
                    });
                    console.log('Add response:', response.data);
                }
                
                // Show success message
                const productName = payloadFromModal.get('name') || 'produk';
                const action = this.isEditMode ? 'diperbarui' : 'ditambahkan';
                alert(`Produk "${productName}" berhasil ${action}!`);
                
                this.closeModal();
                await this.fetchProducts(); // Re-fetch to get the latest data
                
            } catch (error) {
                console.error("Failed to save product:", error);
                
                // More detailed error handling
                let errorMessage = "Gagal menyimpan produk.";
                
                if (error.response) {
                    // Server responded with error status
                    const status = error.response.status;
                    const data = error.response.data;
                    
                    if (status === 422) {
                        // Validation errors
                        errorMessage = "Data tidak valid:\n";
                        if (data.errors) {
                            Object.keys(data.errors).forEach(key => {
                                errorMessage += `- ${data.errors[key][0]}\n`;
                            });
                        }
                    } else if (status === 404) {
                        errorMessage = "Produk tidak ditemukan.";
                    } else if (status === 500) {
                        errorMessage = "Terjadi kesalahan pada server.";
                    } else {
                        errorMessage = data.message || `Error ${status}: ${data}`;
                    }
                    
                    console.error("Server error:", data);
                } else if (error.request) {
                    // Network error
                    errorMessage = "Tidak dapat terhubung ke server. Periksa koneksi internet Anda.";
                } else {
                    // Other error
                    errorMessage = error.message || "Terjadi kesalahan yang tidak diketahui.";
                }
                
                alert(errorMessage);
            } finally {
                this.isLoading = false;
            }
        }
    }
}
</script>