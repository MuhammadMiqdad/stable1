<template>
  <div class="p-4 sm:p-6 lg:p-8 flex-1 flex flex-col ">
    <div class="flex-shrink-0 mb-6">
      <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center">
        <nav class="text-sm font-medium mb-4 sm:mb-0" aria-label="Breadcrumb">
          <ol class="list-none p-0 inline-flex space-x-2 items-center text-slate-600 dark:text-slate-400">
            <li>
              <a href="#" class="hover:text-blue-600">
                <i class="las la-home text-lg"></i>
              </a>
            </li>
            <li>
              <i class="las la-angle-right text-sm"></i>
            </li>
            <li>
              <a href="#" class="hover:text-blue-600">POS</a>
            </li>
            <li>
              <i class="las la-angle-right text-sm"></i>
            </li>
            <li>
              <span class="text-slate-500 dark:text-slate-500">Stok Produk</span>
            </li>
          </ol>
        </nav>
        <button class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg shadow-md transition-colors flex items-center justify-center">
          <i class="las la-plus text-xl mr-2"></i>
          <span>Tambah Produk</span>
        </button>
      </div>
    </div>
    <h1 class="text-2xl font-bold text-slate-800 dark:text-white mb-4">Restock Produk</h1>
    <div class="bg-white dark:bg-slate-800 rounded-xl shadow-md p-6 flex-1 flex flex-col overflow-hidden min-h-0">
      <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center mb-4 pb-4 border-b border-slate-200 dark:border-slate-700 flex-shrink-0">
        <h2 class="text-lg font-semibold text-slate-800 dark:text-white mb-3 sm:mb-0">Stok Hari Ini</h2>
        <div class="w-full sm:w-auto sm:max-w-xs">
          <div class="relative">
            <span class="absolute inset-y-0 left-0 flex items-center pl-3">
              <i class="las la-search text-slate-400"></i>
            </span>
            <input v-model="searchQuery" type="text" placeholder="Cari menu..." class="w-full pl-10 pr-4 py-2 border border-slate-300 dark:border-slate-600 rounded-lg bg-slate-50 dark:bg-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500 transition">
          </div>
        </div>
      </div>
      
      <nav class="flex space-x-2 mb-4 flex-shrink-0 overflow-x-auto -mx-2 px-2">
        <button @click="setActiveCategory('all')" :class="activeCategory === 'all' ? 'bg-blue-600 text-white' : 'bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-600'" class="px-4 py-2 rounded-full text-sm font-semibold whitespace-nowrap transition-colors duration-200">
          Semua Menu
        </button>
        <button v-for="category in categories" :key="category" @click="setActiveCategory(category)" :class="activeCategory === category ? 'bg-blue-600 text-white' : 'bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-600'" class="px-4 py-2 rounded-full text-sm font-semibold whitespace-nowrap transition-colors duration-200">
          {{ category }}
        </button>
      </nav>

    <div class="overflow-y-auto scrollbar-thin">
        <div v-if="isLoading" class="flex justify-center items-center h-full"><i class="las la-spinner la-spin text-5xl text-slate-500"></i></div>
        <div v-else-if="filteredProducts.length === 0" class="flex flex-col justify-center items-center h-full text-slate-500">
          <i class="las la-box-open text-6xl"></i>
          <p class="mt-4">Produk tidak ditemukan.</p>
        </div>
        <div v-else class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-5">
          <div v-for="product in filteredProducts" :key="product.id" class="group bg-white dark:bg-slate-800 rounded-lg border border-slate-200 dark:border-slate-700 overflow-hidden transition-all duration-300 hover:shadow-lg hover:-translate-y-1">
            <div class="relative aspect-[4/3] w-full overflow-hidden">
              <img :src="product.featured_image" :alt="product.name" class="object-cover h-full w-full group-hover:scale-105 transition-transform duration-300" :class="{ 'opacity-50': product.total_stock === 0 }">
              <span v-if="product.total_stock > 0" class="absolute top-2 right-2 bg-green-100 text-green-800 w-6 h-6 flex items-center justify-center rounded-full"><i class="las la-check"></i></span>
              <span v-else class="absolute top-2 right-2 bg-red-100 text-red-800 w-6 h-6 flex items-center justify-center rounded-full"><i class="las la-times"></i></span>
            </div>
            <div class="p-3">
              <p class="text-xs text-slate-500 dark:text-slate-400 mb-1">{{ product.category?.name || 'Tanpa Kategori' }}</p>
              <h3 class="font-bold text-slate-800 dark:text-white truncate">{{ product.name }}</h3>
              <p class="text-sm text-slate-600 dark:text-slate-300">{{ formatCurrency(product.display_price) }}</p>
              <div class="mt-3 pt-3 border-t border-slate-100 dark:border-slate-700 flex justify-between items-center">
                <div class="text-sm">
                  <span class="text-slate-600 dark:text-slate-400">Stok:</span>
                  <span class="font-bold ml-1" :class="getStockClass(product.total_stock)">{{ product.total_stock }}</span>
                </div>
                <button class="w-8 h-8 flex items-center justify-center rounded-full text-slate-500 hover:bg-blue-100 dark:hover:bg-slate-700 hover:text-blue-600 dark:hover:text-white transition">
                  <i class="las la-pencil-alt text-lg"></i>
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import axios from 'axios';

export default {
    name: 'NsStokProduk',
    data() {
        return {
            allProducts: [],
            categories: [],
            isLoading: true,
            searchQuery: '',
            activeCategory: 'all',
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
                const response = await axios.get('/api/products/stock-vieww');
                this.allProducts = response.data;
                const categoryNames = response.data.map(p => p.category?.name).filter(Boolean);
                this.categories = [...new Set(categoryNames)];
            } catch (error) {
                console.error("Gagal mengambil data stok produk:", error);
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
        getStockClass(stock) {
            if (stock === 0) return 'text-red-600 dark:text-red-500';
            if (stock <= 10) return 'text-yellow-600 dark:text-yellow-500';
            return 'text-slate-800 dark:text-slate-200';
        },
    }
}
</script>