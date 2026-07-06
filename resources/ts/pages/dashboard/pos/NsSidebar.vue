<template>
    <aside 
      class="w-64 bg-[#015BB0] flex-shrink-0 flex flex-col p-4 transition-all duration-300 ease-in-out"
      :class="isOpen ? 'ml-0' : '-ml-64'">
      
      <header class="">
        <img src="/images/BizeraPos.png" alt="BizeraPOS" >
      </header>

      <nav class="flex flex-col space-y-1">
        <a :href="dashboardUrl" class="flex items-center p-3 rounded-lg text-slate-300 hover:bg-blue-700 hover:text-white transition-colors">
            <i class="las la-arrow-left text-xl mr-3"></i>
            <span class="font-semibold">Kembali ke Dashboard</span>
        </a>
        <a v-for="item in navItems"
           :key="item.key"
           href="#" 
           @click.prevent="navigate(item.key)"
           class="px-4 py-3 rounded-lg text-white font-semibold transition-colors"
           :class="activePage === item.key ? 'bg-[#F7A21D]' : 'hover:bg-blue-700'">
           {{ item.label }}
        </a>
      </nav>
    </aside>
</template>

<script>
import { __ } from '~/libraries/lang';

export default {
    name: 'NsSidebar',
    props: {
        isOpen: {
            type: Boolean,
            default: true,
        },
        activePage: {
            type: String,
            required: true
        }
    },
    data() {
        return {
            navItems: [
                { key: 'kasir',       label: 'Kasir', },
                { key: 'stok-produk', label: 'Stok Produk', },
                { key: 'pelanggan',   label: 'Pelanggan', },
                { key: 'pengaturan',  label: 'Atur Pajak & Kupon', }
            ]
        }
    },
    computed: {
        dashboardUrl() {
            const baseUrl = window.location.origin;
            const currentPath = window.location.pathname;
            
            // Check if we're in MultiStore regular mode (with /dashboard/store/{id}/ prefix)
            const storeMatch = currentPath.match(/\/dashboard\/store\/(\d+)\//);
            
            if (storeMatch) {
                // MultiStore regular mode: /dashboard/store/{id}/
                const storeId = storeMatch[1];
                return `${baseUrl}/dashboard/store/${storeId}/`;
            }
            
            // Regular mode (without MultiStore)
            return `${baseUrl}/dashboard`;
        }
    },
    methods: {
        __,
        navigate(pageKey) {
            this.$emit('navigate', pageKey); 
        },
        goToDashboard() {
            // ... (kode goToDashboard Anda tidak berubah)
        }
    },
    emits: ['close', 'navigate'], 
}
</script>