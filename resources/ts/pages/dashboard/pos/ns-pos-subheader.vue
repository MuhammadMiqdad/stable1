<template>
  <div class="flex-shrink-0 px-4 py-3 md:px-6 md:py-4 border-b border-slate-200 dark:border-slate-800">
    <div class="flex flex-wrap justify-between items-center w-full md:flex-nowrap">
      
      <div class="w-full md:w-auto">
        <p class="text-sm text-slate-500 dark:text-slate-400">Petugas Kasir</p>
        <h1 v-if="user && user.username" class="text-2xl font-bold text-slate-800 dark:text-slate-100 truncate">
            {{ user.username }}
        </h1>
      </div>

      <div class="w-full md:w-auto mt-4 md:mt-0">
        <div class="flex items-center space-x-2 lg:space-x-4 flex-nowrap overflow-x-auto pb-2 -mb-2">

          <button 
            @click="changeView('history')"
            class="flex-shrink-0 flex items-center space-x-2 px-4 py-2.5 rounded-xl bg-blue-50 dark:bg-blue-900/50 border border-blue-200 dark:border-blue-800/50 transition hover:shadow-sm rounded-3xl">
            <i class="las la-history text-lg text-blue-600 dark:text-blue-400"></i>
            <span class="font-semibold text-blue-700 dark:text-blue-300 text-sm">Riwayat Pesanan</span>
          </button>

          <ns-pos-order-type-button class="flex-shrink-0"></ns-pos-order-type-button>
          
          <ns-posregister class="flex-shrink-0"></ns-posregister>

        </div>
      </div>

    </div>
  </div>
</template>

<script>
import Swal from 'sweetalert2';
import { __ } from '~/libraries/lang';
import NsPosOrderTypeButton from '../pos/header-buttons/ns-pos-pending-orders-button.vue';
import NsPosregister from '../pos/header-buttons/ns-pos-registers-button.vue';

export default {
    name: 'ns-pos-subheader',
    components: {
        NsPosOrderTypeButton,
        NsPosregister
    },
    props: {
        activeView: {
            type: String,
            required: true
        },
        user: {
            type: Object,
            default: () => ({})
        }
    },
    // Script tidak ada perubahan
    data() {
        return {}
    },
    methods: {
        changeView(viewName) {
            this.$emit('view-changed', viewName);
        },
        
        voidOrder() {
            Swal.fire({
                title: __( 'Anda Yakin?'),
                text: __( "Anda akan mereset seluruh pesanan di keranjang!"),
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#DC2626',
                cancelButtonColor: '#64748b',
                confirmButtonText: __( 'Ya, Reset Pesanan!'),
                cancelButtonText: __( 'Batal')
            }).then((result) => {
                if (result.isConfirmed) {
                    POS.reset();
                    Swal.fire({
                        title: __( 'Berhasil!'),
                        text: __( 'Pesanan telah berhasil direset.'),
                        icon: 'success',
                        timer: 1500,
                        showConfirmButton: false
                    });
                }
            })
        },
    }
}
</script>