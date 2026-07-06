<template>
    <div class="bg-white dark:bg-slate-800 rounded-3xl p-6 h-full flex flex-col">
        <header class="pb-4 border-b border-slate-200 dark:border-slate-700 mb-6">
            <h1 class="text-2xl font-bold text-gray-800 dark:text-gray-100">Pesanan Pending</h1>
            <p class="text-sm text-slate-500 mt-1">Pilih pesanan untuk dilanjutkan ke pembayaran.</p>
        </header>

        <div v-if="pendingOrders.length === 0" class="flex-grow flex flex-col items-center justify-center text-gray-400">
            <i class="las la-pause-circle text-7xl"></i>
            <h3 class="mt-4 font-medium text-lg">Tidak ada pesanan yang pending.</h3>
        </div>

        <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 overflow-y-auto">
            <div v-for="(order, index) in pendingOrders" :key="order.id" 
                 class="bg-slate-50 dark:bg-slate-700 rounded-xl p-4 flex flex-col shadow-md hover:shadow-lg hover:-translate-y-1 transition-all duration-300 cursor-pointer">
                
                <div @click="restoreOrder(order, index)" class="flex-grow">
                    <div class="flex justify-between items-center mb-2">
                        <span class="font-bold text-lg text-indigo-600 dark:text-indigo-400">Order #{{ order.id.toString().slice(-5) }}</span>
                        <span class="text-xs font-mono bg-slate-200 dark:bg-slate-600 px-2 py-1 rounded">{{ new Date(order.held_at).toLocaleTimeString() }}</span>
                    </div>
                    <div class="text-sm text-slate-600 dark:text-slate-300 mb-1">
                        <i class="las la-user-circle"></i> {{ order.customer ? order.customer.first_name : 'Guest' }}
                    </div>
                    <div class="text-sm text-slate-600 dark:text-slate-300 mb-3">
                        <i class="las la-box"></i> {{ order.products.length }} Item
                    </div>
                    <div class="border-t border-slate-200 dark:border-slate-600 pt-3">
                        <p class="text-right font-bold text-xl text-slate-800 dark:text-white">{{ nsCurrency(order.total) }}</p>
                    </div>
                </div>

                <button @click.stop="deleteOrder(index)" class="mt-3 w-full text-center text-red-500 hover:text-red-700 text-xs font-semibold">
                    Hapus
                </button>
            </div>
        </div>
    </div>
</template>

<script>
import { nsCurrency } from '~/filters/currency';
import { __ } from '~/libraries/lang';
import { Popup } from '~/libraries/popup';
import PosConfirmPopup from '~/popups/ns-pos-confirm-popup.vue';

export default {
    name: 'NsPendingOrders',
    emits: ['order-restored'],
    data() {
        return {
            pendingOrders: [],
        };
    },
    mounted() {
        this.loadPendingOrders();
        // Listener agar tab ini reaktif jika ada order baru yang di-hold
        window.addEventListener('storage', (event) => {
            if (event.key === 'ns_pos_held_orders') {
                this.loadPendingOrders();
            }
        });
    },
    methods: {
        nsCurrency,
        loadPendingOrders() {
            // Kita tetap pakai key 'ns_pos_held_orders' agar konsisten dengan tombol hold
            const orders = localStorage.getItem('ns_pos_held_orders');
            this.pendingOrders = orders ? JSON.parse(orders) : [];
        },
        restoreOrder(order, index) {
            // Kirim data order ke state POS
            POS.order.next(order);
            POS.products.next(order.products);
            
            // Hapus order dari daftar
            this.pendingOrders.splice(index, 1);
            localStorage.setItem('ns_pos_held_orders', JSON.stringify(this.pendingOrders));

            // Beri tahu parent (ns-pos.vue) untuk pindah view kembali ke menu
            this.$emit('order-restored');
        },
        deleteOrder(index) {
             Popup.show( PosConfirmPopup, {
                title: __( 'Hapus Pesanan' ),
                message: __( 'Anda yakin ingin menghapus pesanan pending ini?' ),
                onAction: (action) => {
                    if (action) {
                        this.pendingOrders.splice(index, 1);
                        localStorage.setItem('ns_pos_held_orders', JSON.stringify(this.pendingOrders));
                    }
                }
            });
        }
    }
}
</script>