<script>
import { nsHttpClient, nsSnackBar } from '../bootstrap';
import FormValidation from '~/libraries/form-validation';
import nsPosCashRegistersActionPopupVue from './ns-pos-cash-registers-action-popup.vue';
import popupResolver from '~/libraries/popup-resolver';
import { __ } from '~/libraries/lang';

export default {
    name: 'ns-pos-cash-registers-popup',
    props: ['popup'],
    data() {
        return {
            registers: [],
            priorVerification: false,
            hasLoadedRegisters: false,
            validation: new FormValidation,
            settings: null,
            settingsSubscription: null,
            selectedRegisterId: null,
            isOpening: false, // Flag untuk mencegah double open
        }
    },
    mounted() {
        this.checkUsedRegister();

        this.settingsSubscription = POS.settings.subscribe(settings => {
            this.settings = settings;
        });
    },
    beforeDestroy() {
        this.settingsSubscription.unsubscribe();
    },
    methods: {
        __,
        popupResolver,

        /**
         * Logika asli untuk membuka register, dipanggil oleh tombol "Selanjutnya"
         */
        async openSelectedRegister() {
            // Cegah double execution
            if (this.isOpening) return;
            
            if (!this.selectedRegisterId) {
                return nsSnackBar.error(__('Silakan pilih kasir terlebih dahulu.')).subscribe();
            }

            const register = this.registers.find(r => r.id === this.selectedRegisterId);

            if (!register) {
                return nsSnackBar.error(__('Kasir yang dipilih tidak valid.')).subscribe();
            }

            if (register.status !== 'closed') {
                return nsSnackBar.error(__('Hanya kasir yang berstatus "Tutup" yang bisa dibuka.')).subscribe();
            }

            this.isOpening = true;

            try {
                const response = await new Promise((resolve, reject) => {
                    const title = __('Buka Kasir: %s').replace('%s', register.name);
                    const action = 'open';
                    const register_id = register.id;
                    const identifier = 'ns.cash-registers-opening';
                    Popup.show(nsPosCashRegistersActionPopupVue, { 
                        resolve, 
                        reject, 
                        title, 
                        identifier, 
                        register, 
                        action, 
                        register_id,
                        preventKeyboard: true // Flag khusus
                    })
                });

                this.popupResolver(response);
            } catch (exception) {
                // Reset flag jika ada error atau user cancel
                this.isOpening = false;
            }
        },
        
        /**
         * Memeriksa apakah ada register yang sedang digunakan
         */
        checkUsedRegister() {
            this.priorVerification = false;
            nsHttpClient.get(`/api/cash-registers/used`)
                .subscribe({
                    next: result => {
                        this.popup.params.resolve(result);
                        this.popup.close();
                    },
                    error: (error) => {
                        this.priorVerification = true;
                        this.loadRegisters();
                    }
                });
        },
        
        /**
         * Memuat daftar semua register yang tersedia
         */
        loadRegisters() {
            this.hasLoadedRegisters = false;
            nsHttpClient.get(`/api/cash-registers`)
                .subscribe(result => {
                    this.registers = result;
                    this.hasLoadedRegisters = true;
                })
        },

        /**
         * Menutup popup
         */
        goBack() {
            this.popup.close();
        }
    }
}
</script>
<template>
    <div>
        <div v-if="priorVerification === false" class="h-full w-full py-10 flex justify-center items-center">
            <ns-spinner size="24" border="8"></ns-spinner>
        </div>

        <div v-if="priorVerification"
            id="ns-pos-cash-registers-popup"
            class="w-full max-w-lg bg-slate-50 dark:bg-slate-800 rounded-lg shadow-xl flex flex-col overflow-hidden">
            
            <div class="p-6">
                <h3 class="text-2xl font-bold text-slate-800 dark:text-slate-100">{{ __('Pilih Kasir Terdaftar') }}</h3>
                <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">
                    {{ __('Silakan pilih kasir yang sudah terdaftar untuk memulai operasional. Kasir yang dipilih akan digunakan sebagai referensi selama transaksi berlangsung.') }}
                </p>
            </div>

            <div class="px-6 pb-6 flex-auto overflow-y-auto">
                <div v-if="!hasLoadedRegisters" class="py-10 flex items-center justify-center">
                    <ns-spinner size="16" border="4"></ns-spinner>
                </div>
                
                <div v-if="hasLoadedRegisters" class="space-y-3">
                    <button 
                        v-for="(register, index) of registers" 
                        :key="index" 
                        @click="selectedRegisterId = register.id"
                        :class="[
                            'w-full text-left p-4 rounded-lg border-2 transition-all duration-200 flex items-center',
                            selectedRegisterId === register.id
                                ? 'border-blue-500 bg-blue-50 dark:bg-slate-700 shadow-md'
                                : 'border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 hover:border-slate-400 dark:hover:border-slate-500'
                        ]">
                        <span class="font-semibold text-slate-800 dark:text-slate-200">{{ register.name }}</span>
                        <span v-if="selectedRegisterId === register.id" class="ml-auto text-xs font-semibold bg-blue-100 text-blue-600 dark:bg-blue-600 dark:text-white px-2 py-1 rounded-full">
                            {{ register.status === 'closed' ? __('Kasir Baru') : register.status_label }}
                        </span>
                    </button>
                </div>

                <div v-if="hasLoadedRegisters && registers.length === 0" class="p-4 rounded-lg bg-yellow-50 border border-yellow-200 text-yellow-800 text-sm">
                    {{ __('Sepertinya belum ada kasir yang terdaftar.') }} 
                    <a v-if="settings" class="font-bold underline" :href="settings.urls.registers_url">{{ __('Buat Kasir Baru') }}</a>
                </div>
            </div>

            <div class="p-6 bg-slate-100 dark:bg-slate-900/50 border-t border-slate-200 dark:border-slate-700 grid grid-cols-2 gap-3">
                <button @click="goBack" class="px-4 py-3 rounded-lg bg-white dark:bg-slate-700 border border-slate-300 dark:border-slate-600 font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-600 transition">
                    {{ __('Kembali') }}
                </button>
                <button 
                    @click="openSelectedRegister" 
                    :disabled="!selectedRegisterId || isOpening"
                    class="px-4 py-3 rounded-lg bg-blue-600 font-semibold text-white hover:bg-blue-700 transition disabled:bg-slate-300 dark:disabled:bg-slate-600 disabled:cursor-not-allowed">
                    <span v-if="isOpening">{{ __('Membuka...') }}</span>
                    <span v-else>{{ __('Selanjutnya') }}</span>
                </button>
            </div>
        </div>
    </div>
</template>