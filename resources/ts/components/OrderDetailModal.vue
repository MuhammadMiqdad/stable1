<template>
  <div v-if="show" @click.self="close" class="fixed inset-0 bg-black bg-opacity-60 z-40 flex justify-center items-center p-4 transition-opacity duration-300" :class="show ? 'opacity-100' : 'opacity-0'">
    <div v-if="order" class="bg-white dark:bg-slate-800 rounded-xl shadow-xl w-full max-w-4xl max-h-[90vh] flex flex-col transform transition-all duration-300" :class="show ? 'scale-100' : 'scale-95'">
      
      <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-700 flex-shrink-0">
        <h3 class="text-xl font-semibold text-slate-900 dark:text-white">Data Transaksi</h3>
      </div>

      <div class="p-6 flex-1 overflow-y-auto">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
          <div class="space-y-6">
            <section>
              <h4 class="text-lg font-bold text-slate-800 dark:text-white mb-3">Status Pesanan</h4>
              <div class="space-y-2 text-sm">
                <div class="flex justify-between">
                  <span class="text-slate-500 dark:text-slate-400">Pelanggan</span>
                  <span class="font-semibold text-slate-700 dark:text-slate-200">{{ order.customer ? `${order.customer.first_name} ${order.customer.last_name}` : 'N/A' }}</span>
                </div>
                <div class="flex justify-between">
                  <span class="text-slate-500 dark:text-slate-400">Tipe</span>
                  <span class="font-semibold text-slate-700 dark:text-slate-200">{{ order.type }}</span>
                </div>
                <div class="flex justify-between">
                  <span class="text-slate-500 dark:text-slate-400">Kode Pesanan</span>
                  <span class="font-semibold text-slate-700 dark:text-slate-200">{{ order.code }}</span>
                </div>
                <div class="flex justify-between items-center">
                  <span class="text-slate-500 dark:text-slate-400">Pembayaran</span>
                  <span class="text-xs px-2 py-1 rounded-full font-medium" :class="getStatusClass(order.payment_status)">{{ order.human_status }}</span>
                </div>
                </div>
            </section>
            
            <section>
              <h4 class="text-lg font-bold text-slate-800 dark:text-white mb-3">Produk</h4>
              <div class="space-y-2 text-sm border-t border-slate-200 dark:border-slate-700 pt-3">
                <div v-for="product in order.products" :key="product.id" class="flex justify-between">
                  <div>
                    <span class="font-semibold text-slate-700 dark:text-slate-200">{{ product.name }} (x{{ product.quantity }})</span>
                    <span class="block text-slate-500 dark:text-slate-400 text-xs">{{ product.unit }}</span>
                  </div>
                  <span class="font-semibold text-slate-700 dark:text-slate-200">{{ formatCurrency(product.total_price) }}</span>
                </div>
              </div>
            </section>
          </div>
          
          <div class="space-y-6">
             <section>
              <h4 class="text-lg font-bold text-slate-800 dark:text-white mb-3">Ringkasan Pembayaran</h4>
              <div class="space-y-2 text-sm border-t border-slate-200 dark:border-slate-700 pt-3">
                <div class="flex justify-between"><span class="text-slate-500 dark:text-slate-400">Subtotal</span><span class="font-medium text-slate-700 dark:text-slate-200">{{ formatCurrency(order.subtotal) }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500 dark:text-slate-400">Pengiriman</span><span class="font-medium text-slate-700 dark:text-slate-200">{{ formatCurrency(order.shipping) }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500 dark:text-slate-400">Diskon</span><span class="font-medium text-slate-700 dark:text-slate-200">- {{ formatCurrency(order.discount) }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500 dark:text-slate-400">Pajak</span><span class="font-medium text-slate-700 dark:text-slate-200">{{ formatCurrency(order.tax_value) }}</span></div>
                <div class="flex justify-between font-bold text-base mt-2 pt-2 border-t border-slate-200 dark:border-slate-700"><span class="text-slate-800 dark:text-white">Total</span><span class="text-slate-800 dark:text-white">{{ formatCurrency(order.total) }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500 dark:text-slate-400">Dibayar</span><span class="font-medium text-slate-700 dark:text-slate-200">{{ formatCurrency(order.tendered) }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500 dark:text-slate-400">Kembalian</span><span class="font-medium text-slate-700 dark:text-slate-200">{{ formatCurrency(order.change) }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500 dark:text-slate-400">Hutang</span><span class="font-medium text-red-500">{{ formatCurrency(order.total - order.tendered > 0 ? order.total - order.tendered : 0) }}</span></div>
              </div>
            </section>
          </div>
        </div>
      </div>

      <div class="bg-slate-50 dark:bg-slate-900/50 px-6 py-3 flex justify-end space-x-3 rounded-b-xl flex-shrink-0">
        <button @click="close" class="bg-white dark:bg-slate-600 py-2 px-4 border border-slate-300 dark:border-slate-500 rounded-md shadow-sm text-sm font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-500">
          Tutup
        </button>
      </div>
    </div>
  </div>
</template>

<script>
export default {
    name: 'OrderDetailModal',
    props: {
        show: { type: Boolean, required: true },
        order: { type: Object, default: null },
    },
    emits: ['close'],
    methods: {
        close() { this.$emit('close'); },
        formatCurrency(value) {
            return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(value || 0);
        },
        getStatusClass(status) {
            const classes = {
                paid: 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200',
                unpaid: 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200',
                partially: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200',
                hold: 'bg-slate-100 text-slate-800 dark:bg-slate-700 dark:text-slate-200',
                refunded: 'bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-200',
            };
            return classes[status] || classes.hold;
        }
    }
}
</script>