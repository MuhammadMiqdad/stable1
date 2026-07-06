<script lang="ts">
import { nsSnackBar } from '~/bootstrap';
import { Popup } from '~/libraries/popup';
import { __ } from '~/libraries/lang';
import CashPayment from "~/pages/dashboard/pos/payments/cash-payment.vue";
import CreditCardPayment from "~/pages/dashboard/pos/payments/creditcard-payment.vue";
import BankPayment from '~/pages/dashboard/pos/payments/bank-payment.vue';
import AccountPayment from '~/pages/dashboard/pos/payments/account-payment.vue';
import nsPosLoadingPopupVue from './ns-pos-loading-popup.vue';
import samplePaymentVue from '~/pages/dashboard/pos/payments/sample-payment.vue';
import { nsCurrency } from '~/filters/currency';
import { ref } from 'vue';

declare const POS, nsHooks, nsCloseButton, nsButton, shallowRef;

export default {
    name: 'ns-pos-payment',
    props: [ 'popup' ],
    data() {
        return {
            paymentTypesSubscription: null,
            paymentsType: [],
            activePayment: null,
            order: null,
            orderSubscription: null,
            currentPaymentComponent: null,
            activePaymentSubscription: null,
            inputAmount: '0', // Default ke 0, bukan total harga
            showAccountConfirmation: false, // Untuk state konfirmasi pembayaran saldo
        }
    },
    computed: {
        formattedInput() {
            if (!this.inputAmount) return '0';
            return parseFloat(this.inputAmount).toLocaleString('id-ID');
        },

        tenderedAmount() {
            return parseFloat(this.inputAmount) || 0;
        },

        // Hitung kembalian
        changeAmount() {
            if (!this.isCashPayment || !this.order) return 0;
            const change = this.tenderedAmount - this.remainingAmount;
            return change > 0 ? change : 0;
        },

        // Hitung total pembayaran yang sudah dibayar
        totalPaidAmount() {
            if (!this.order || !this.order.payments) return 0;
            return this.order.payments.reduce((total, payment) => total + payment.value, 0);
        },

        // Hitung sisa pembayaran yang harus dibayar
        remainingAmount() {
            if (!this.order) return 0;
            return Math.max(0, this.order.total - this.totalPaidAmount);
        },

        isCashPayment() {
            return this.activePayment && this.activePayment.identifier === 'cash-payment';
        },
        canCompletePayment() {
            if (!this.activePayment) {
                return false;
            }
            
            // Jika tidak ada sisa pembayaran, tidak perlu bayar lagi
            if (this.remainingAmount <= 0) {
                return false;
            }
            
            // Untuk pembayaran cash, cek apakah ada input amount yang valid
            // ALLOW overpayment untuk cash payment (kembalian)
            if (this.isCashPayment) {
                return this.tenderedAmount > 0;
            }
            
            // Untuk pembayaran non-cash, hanya bisa bayar maksimal sisa pembayaran
            return true;
        },
        nonCashInstruction() {
            if (this.isCashPayment || !this.activePayment) return '';
            const paymentLabel = this.activePayment.label;
            if (paymentLabel.toLowerCase().includes('qris')) {
                return `Pindai kode pada layar atau EDC untuk menyelesaikan pembayaran dengan ${paymentLabel}.`;
            }
            if (paymentLabel.toLowerCase().includes('kredit') || paymentLabel.toLowerCase().includes('debit')) {
                return `Silakan gunakan mesin EDC untuk pembayaran dengan ${paymentLabel}.`;
            }
            return `Lanjutkan proses pembayaran menggunakan ${paymentLabel}.`;
        },

        suggestedAmounts() {
            if (!this.isCashPayment || !this.order || this.remainingAmount <= 0) {
                return [];
            }

            const total = this.remainingAmount;
            const suggestions = [];

            // 1. Sisa pembayaran yang harus dibayar
            suggestions.push(total);

            // 2. Pembulatan ke atas dengan logika yang lebih smart
            let roundedUp;
            if (total <= 5000) {
                // Untuk nominal kecil, bulatkan ke 5000 terdekat ke atas
                roundedUp = Math.ceil(total / 5000) * 5000;
            } else if (total <= 20000) {
                // Untuk nominal menengah, bulatkan ke 10000 terdekat ke atas
                roundedUp = Math.ceil(total / 10000) * 10000;
            } else if (total <= 50000) {
                // Untuk nominal menengah-besar, bulatkan ke 20000 terdekat ke atas
                roundedUp = Math.ceil(total / 20000) * 20000;
            } else {
                // Untuk nominal besar, bulatkan ke 50000 terdekat ke atas
                roundedUp = Math.ceil(total / 5000) * 5000;
            }

            // Pastikan roundedUp lebih besar dari total
            if (roundedUp <= total) {
                if (total <= 5000) {
                    roundedUp += 5000;
                } else if (total <= 20000) {
                    roundedUp += 10000;
                } else if (total <= 50000) {
                    roundedUp += 20000;
                } else {
                    roundedUp += 50000;
                }
            }

            suggestions.push(roundedUp);

            // 3. Hasil bulatan ke atas + 5000
            suggestions.push(roundedUp + 5000);

            return suggestions;
        },

        // Add this computed property
        isBankPayment() {
            return this.activePayment && this.activePayment.identifier === 'bank-payment';
        },

        showNumpad() {
            return this.isCashPayment || this.isBankPayment;
        }
    },
    mounted() {
        this.orderSubscription = POS.order.subscribe( order => {
            this.order = ref(order);
        });

        this.activePaymentSubscription = POS.selectedPaymentType.subscribe( activePayment => {
            this.activePayment = activePayment;
            if (activePayment) {
                this.loadPaymentComponent(activePayment);
                // Tidak lagi set inputAmount ke order.total, tetap 0
                // this.inputAmount = String(this.order.total);
            }
        });

        this.paymentTypesSubscription = POS.paymentsType.subscribe( paymentsType => {
            this.paymentsType = paymentsType;
            if (!this.activePayment && paymentsType.length > 0) {
                const defaultPayment = paymentsType.find(p => p.identifier === 'cash-payment') || paymentsType[0];
                POS.selectedPaymentType.next(defaultPayment);
            }
        });

        nsHooks.doAction('ns-pos-payment-mounted', this);

        // Keyboard handler (digits, backspace, enter, escape) — works for physical keyboard and numpad keys
        this._onGlobalKeydown = (e) => this.handleGlobalKeydown(e);
        window.addEventListener('keydown', this._onGlobalKeydown);
    },
    unmounted() {
        this.activePaymentSubscription.unsubscribe();
        this.paymentTypesSubscription.unsubscribe();
        this.orderSubscription.unsubscribe();
        nsHooks.doAction('ns-pos-payment-destroyed', this);

        // Remove global listener
        if (this._onGlobalKeydown) {
            window.removeEventListener('keydown', this._onGlobalKeydown);
            this._onGlobalKeydown = null;
        }
    },    
    methods: {
        __, 
        nsCurrency,
        // Global keyboard handler: hanya aktif saat showNumpad true dan fokus bukan pada input/textarea/contenteditable
        handleGlobalKeydown(event) {
            try {
                const target = event.target;
                const tag = target && target.tagName ? target.tagName.toUpperCase() : null;
                const isEditable = target && (target.isContentEditable || tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT');
                if (isEditable) return; // biarkan input fokus default

                if (!this.showNumpad) return;

                const key = event.key;
                // digits 0-9 (top row and numpad)
                if (/^[0-9]$/.test(key)) {
                    event.preventDefault();
                    this.pressKey(key);
                    return;
                }
                if (key === 'Backspace') {
                    event.preventDefault();
                    this.backspace();
                    return;
                }
                if (key === 'Enter') {
                    event.preventDefault();
                    if (this.canCompletePayment) {
                        this.completePayment();
                    }
                    return;
                }
                if (key === 'Escape') {
                    event.preventDefault();
                    this.closePopup();
                    return;
                }
            } catch (err) {
                console.debug('handleGlobalKeydown error', err);
            }
        },
        
        pressKey(key) {
            // Update to allow bank payment
            if (!this.showNumpad) return;
            
            const currentValue = this.inputAmount === '0' ? '' : this.inputAmount;
            this.inputAmount = currentValue + String(key);
        },

        backspace() {
            // Update to allow bank payment
            if (!this.showNumpad) return;

            if (this.inputAmount.length > 1) {  // Fixed missing parenthesis here
                this.inputAmount = this.inputAmount.slice(0, -1);
            } else {
                this.inputAmount = '0';
            }
        },

        loadPaymentComponent(payment) {
            switch(payment.identifier) {
                case 'creditcard-payment': 
                    this.currentPaymentComponent = shallowRef(CreditCardPayment); 
                    break;
                case 'bank-payment':
                    this.currentPaymentComponent = shallowRef(BankPayment);
                    break;
                default: 
                    this.currentPaymentComponent = null; 
                    break;
            }
        },

        select(payment) {
            POS.setPaymentActive(payment);
        },

        closePopup() {
            this.popup.close();
            POS.selectedPaymentType.next(null);
        },

        async completePayment() {
            // Validasi dasar dulu sebelum show loading
            const amountToPay = this.isCashPayment ? this.tenderedAmount : this.remainingAmount;
            
            console.log('=== PAYMENT START ===');
            console.log('Starting payment process:', {
                amountToPay,
                remainingAmount: this.remainingAmount,
                isCashPayment: this.isCashPayment,
                activePayment: this.activePayment,
                orderTotal: this.order.total,
                currentPayments: this.order.payments
            });
            
            if (amountToPay <= 0) {
                nsSnackBar.error(__('Jumlah pembayaran harus lebih dari 0')).subscribe();
                return;
            }

            // REMOVED: Jangan batasi overpayment untuk cash payment
            // if (amountToPay > this.remainingAmount) {
            //     nsSnackBar.error(__('Jumlah pembayaran tidak boleh melebihi sisa tagihan')).subscribe();
            //     return;
            // }

            const popup = Popup.show(nsPosLoadingPopupVue, {
                title: __('Memproses Pembayaran'),
                message: __('Mohon tunggu...'),
            });

            // Safety timeout to ensure popup closes
            const safetyTimeout = setTimeout(() => {
                console.warn('=== PAYMENT TIMEOUT ===');
                popup.close();
                nsSnackBar.error(__('Proses pembayaran timeout. Silakan coba lagi.')).subscribe();
            }, 15000); // 15 seconds timeout

            try {
                // Tambahkan pembayaran terlebih dahulu
                console.log('Adding payment...');
                await new Promise((resolve) => {
                    // Untuk cash payment, tambahkan jumlah yang dimasukkan user (termasuk overpayment untuk kembalian)
                    // Untuk non-cash payment, batasi maksimal sisa pembayaran
                    const actualPayment = this.isCashPayment ? 
                        amountToPay : 
                        Math.min(amountToPay, this.remainingAmount);
                    
                    console.log('Payment details:', {
                        amountToPay,
                        remainingAmount: this.remainingAmount,
                        actualPayment,
                        isCashPayment: this.isCashPayment
                    });
                    
                    POS.addPayment({
                        identifier: this.activePayment.identifier,
                        value: actualPayment,
                    });
                    // Give time for payment to be processed
                    setTimeout(resolve, 200);
                });

                // Get updated order and recalculate remaining amount
                const updatedOrder = POS.order.getValue();
                const newTotalPaid = updatedOrder.payments.reduce((total, payment) => total + payment.value, 0);
                const newRemainingAmount = updatedOrder.total - newTotalPaid;
                const isFullyPaid = newRemainingAmount <= 0;

                console.log('After payment calculation:', {
                    orderTotal: updatedOrder.total,
                    newTotalPaid,
                    newRemainingAmount,
                    isFullyPaid
                });

                if (isFullyPaid) {
                    console.log('=== FULL PAYMENT PROCESSING ===');
                    
                    try {
                        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                        
                        console.log('Submitting order with:', {
                            orderData: updatedOrder,
                            hasToken: !!token,
                            paymentsCount: updatedOrder.payments.length,
                            totalPaid: newTotalPaid
                        });
                        
                        // Use promise instead of await to avoid potential blocking
                        POS.submitOrder({
                            ...updatedOrder,
                            _token: token
                        }).then((result) => {
                            console.log('=== ORDER SUBMISSION SUCCESS ===', result);
                            
                            clearTimeout(safetyTimeout);
                            popup.close();
                            nsSnackBar.success(result.message || __('Pembayaran berhasil!')).subscribe();
                            
                            if (result.data && result.data.order) {
                                POS.printOrderReceipt(result.data.order, 'silent');
                            }
                            
                            this.popup.close();
                        }).catch((submitError) => {
                            console.error('=== ORDER SUBMISSION FAILED ===', submitError);
                            clearTimeout(safetyTimeout);
                            popup.close();
                            
                            // Remove the last payment that was added
                            const revertOrder = POS.order.getValue();
                            if (revertOrder.payments.length > 0) {
                                revertOrder.payments.pop();
                                POS.order.next({ ...revertOrder });
                            }
                            
                            nsSnackBar.error(submitError.message || __('Gagal memproses pembayaran. Silakan coba lagi.')).subscribe();
                        });
                        
                    } catch (submitError) {
                        console.error('=== SUBMIT ORDER IMMEDIATE ERROR ===', submitError);
                        clearTimeout(safetyTimeout);
                        popup.close();
                        
                        // Remove the last payment that was added
                        const revertOrder = POS.order.getValue();
                        if (revertOrder.payments.length > 0) {
                            revertOrder.payments.pop();
                            POS.order.next({ ...revertOrder });
                        }
                        
                        throw submitError; // Re-throw to be caught by outer catch
                    }
                } else {
                    console.log('Processing partial payment - no order submission');
                    
                    // Tutup loading popup dulu
                    clearTimeout(safetyTimeout);
                    popup.close();
                    
                    // Tampilkan notifikasi sukses
                    nsSnackBar.success(__('Pembayaran parsial berhasil disimpan. Sisa pembayaran: {amount}')
                        .replace('{amount}', this.nsCurrency(Math.abs(newRemainingAmount)))).subscribe();
                    
                    // Reset input amount untuk pembayaran berikutnya
                    this.inputAmount = '0';
                    
                    // Force update order state untuk trigger reactive updates
                    setTimeout(() => {
                        POS.order.next({ ...updatedOrder });
                    }, 50);
                    
                    console.log('=== PARTIAL PAYMENT SUCCESS ===');
                }

            } catch (exception) {
                console.error('=== PAYMENT ERROR ===');
                console.error('Error details:', {
                    message: exception.message,
                    stack: exception.stack,
                    exception
                });
                
                clearTimeout(safetyTimeout);
                popup.close();
                nsSnackBar.error(exception.message || __('Terjadi kesalahan saat memproses pembayaran. Silakan coba lagi.')).subscribe();
                
                // Hanya reset payments jika terjadi error
                try {
                    const currentOrder = POS.order.getValue();
                    const lastPaymentIndex = currentOrder.payments.length - 1;
                    if (lastPaymentIndex >= 0) {
                        console.log('Reverting payment at index:', lastPaymentIndex);
                        currentOrder.payments.splice(lastPaymentIndex, 1);
                        POS.order.next({ ...currentOrder });
                    }
                    POS.refreshCart();
                } catch (resetError) {
                    console.error('Error resetting payment:', resetError);
                }
            }
        },

        applySuggestedAmount(amount) {
            if (!this.isCashPayment) return;
            this.inputAmount = String(amount);
        },

        handleAccountPayment(value) {
            // Validasi customer
            if (!this.order?.customer) {
                return nsSnackBar.error(__('Silakan pilih pelanggan terlebih dahulu.')).subscribe();
            }

            // Validasi jumlah pembayaran
            if (value <= 0) {
                return nsSnackBar.error(__('Jumlah pembayaran tidak valid.')).subscribe();
            }

            // Validasi pembayaran ganda
            const payments = this.order.payments;
            if (payments.filter(p => p.identifier === 'account-payment').length > 0) {
                return nsSnackBar.error(__('Pembayaran dengan saldo akun hanya dapat dilakukan sekali per transaksi.')).subscribe();
            }

            // Validasi saldo mencukupi
            if (value > this.order.customer.account_amount) {
                return nsSnackBar.error(
                    __('Saldo tidak mencukupi untuk pembayaran {amount}. Saldo tersedia: {balance}')
                        .replace('{amount}', this.nsCurrency(value))
                        .replace('{balance}', this.nsCurrency(this.order.customer.account_amount))
                ).subscribe();
            }

            // Validasi tidak melebihi sisa pembayaran
            if (value > this.remainingAmount) {
                return nsSnackBar.error(
                    __('Jumlah pembayaran tidak boleh melebihi sisa pembayaran {remaining}')
                        .replace('{remaining}', this.nsCurrency(this.remainingAmount))
                ).subscribe();
            }

            // Proses pembayaran
            try {
                // Tambahkan pembayaran ke order
                POS.addPayment({
                    value,
                    identifier: 'account-payment',
                    selected: false,
                    label: this.activePayment.label,
                    readonly: false,
                });

                // Update saldo customer
                this.order.customer.account_amount -= value;
                POS.selectCustomer(this.order.customer);

                // Tampilkan notifikasi sukses tanpa menutup popup
                nsSnackBar.success(__('Pembayaran saldo berhasil ditambahkan.')).subscribe();
                
                // Reset input amount
                this.inputAmount = '0';
                
                // Force update order state
                const currentOrder = POS.order.getValue();
                POS.order.next({ ...currentOrder });
                
            } catch (error) {
                nsSnackBar.error(__('Terjadi kesalahan saat memproses pembayaran.')).subscribe();
            }
        },

        handleFullAccountPayment() {
            if (!this.order?.customer) {
                return nsSnackBar.error(__('Silakan pilih pelanggan terlebih dahulu.')).subscribe();
            }

            // Tambahkan pembayaran dengan saldo
            POS.addPayment({
                value: this.remainingAmount,
                identifier: 'account-payment',
                selected: false,
                label: this.activePayment.label,
                readonly: false,
            });

            // Update saldo customer
            this.order.customer.account_amount -= this.remainingAmount;
            POS.selectCustomer(this.order.customer);
            
            // Set flag konfirmasi dan update input
            this.showAccountConfirmation = true;
            this.inputAmount = String(this.remainingAmount);
            
            // Tampilkan notifikasi tanpa menutup popup
            nsSnackBar.success(__('Pembayaran saldo penuh berhasil ditambahkan.')).subscribe();
            
            // Force update order state
            const currentOrder = POS.order.getValue();
            POS.order.next({ ...currentOrder });
        },

        async savePartialAndClose() {
            // Simpan order sebagai partially paid dan tutup popup
            if (this.totalPaidAmount <= 0) {
                nsSnackBar.error(__('Tidak ada pembayaran yang bisa disimpan.')).subscribe();
                return;
            }

            const popup = Popup.show(nsPosLoadingPopupVue, {
                title: __('Menyimpan Pembayaran'),
                message: __('Mohon tunggu...'),
            });

            try {
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                const currentOrder = POS.order.getValue();

                console.log('Saving partial payment order:', {
                    orderTotal: currentOrder.total,
                    totalPaid: this.totalPaidAmount,
                    remainingAmount: this.remainingAmount,
                    paymentsCount: currentOrder.payments.length
                });

                // Try to submit order with partial payment status
                // Some POS systems might support this directly
                let result;
                try {
                    result = await POS.submitOrder({
                        ...currentOrder,
                        payment_status: 'partially-paid',
                        _token: token
                    });
                } catch (submitError) {
                    // Fallback: Submit as hold order or use different approach
                    console.log('Trying fallback approach for partial payment...');
                    
                    // Alternative approach: Save as hold order
                    result = await POS.holdOrder({
                        ...currentOrder,
                        note: 'Pembayaran Parsial - Sudah dibayar: ' + this.nsCurrency(this.totalPaidAmount),
                        _token: token
                    });
                }

                popup.close();
                
                // Tampilkan notifikasi sukses
                nsSnackBar.success(__('Order berhasil disimpan sebagai pembayaran parsial.')).subscribe();
                
                // Print receipt untuk partial payment jika ada
                if (result.data && result.data.order) {
                    POS.printOrderReceipt(result.data.order, 'silent');
                }
                
                // Reset cart dan tutup popup
                POS.reset();
                this.popup.close();
                POS.selectedPaymentType.next(null);

            } catch (error) {
                popup.close();
                console.error('Error saving partial payment:', error);
                nsSnackBar.error(error.message || __('Gagal menyimpan pembayaran parsial. Silakan coba lagi.')).subscribe();
            }
        },
    }
}
</script>
<template>
        <!-- Main Popup Container -->
    <div id="ns-payment-popup-perfected" class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm flex items-center justify-center p-4 z-[60]" v-if="order">
        <div class="bg-white rounded-2xl shadow-lg w-full max-w-sm mx-auto flex flex-col overflow-hidden">
            
            <div class="p-5 text-center relative">
                <h2 class="text-lg font-bold text-gray-800">Pembayaran Pesanan</h2>
                <button @click="closePopup()" class="absolute top-3 right-3 text-gray-400 hover:text-gray-700 transition-colors rounded-full w-8 h-8 flex items-center justify-center">
                    <i class="las la-times text-2xl"></i>
                </button>
            </div>
            <div class="px-5 pb-5 flex-grow">
                <p class="text-center text-sm text-gray-500 mb-5">
                    <span v-if="totalPaidAmount === 0">
                        Total tagihan Anda adalah <strong class="text-black">{{ nsCurrency(order.total) }}</strong>.
                    </span>
                    <span v-else>
                        <span class="text-orange-600">Pembayaran Parsial:</span> Sudah dibayar <strong class="text-orange-700">{{ nsCurrency(totalPaidAmount) }}</strong> dari total <strong class="text-black">{{ nsCurrency(order.total) }}</strong>.
                    </span>
                </p>

                <!-- Informasi pembayaran untuk partial payment -->
                <div v-if="totalPaidAmount > 0" class="bg-orange-50 rounded-xl p-3 mb-4">
                    <div class="text-center space-y-1">
                        <p class="text-sm text-orange-600">Sudah Dibayar</p>
                        <p class="text-lg font-bold text-orange-700">{{ nsCurrency(totalPaidAmount) }}</p>
                        <p class="text-sm text-orange-600">Sisa Pembayaran</p>
                        <p class="text-lg font-bold text-orange-700">{{ nsCurrency(remainingAmount) }}</p>
                    </div>
                </div>

                <div class="bg-blue-50/70 rounded-xl p-4 flex justify-between items-center text-3xl font-bold text-gray-900 mb-5"
                    :class="{'bg-emerald-50/70': activePayment?.identifier === 'account-payment' && showAccountConfirmation}">
                    <span class="text-gray-500 text-2xl">Rp</span>
                    <span class="truncate">{{ formattedInput }}</span>
                </div>

                <!-- Div baru untuk kembalian -->
                <div v-if="isCashPayment && changeAmount > 0" class="bg-green-50 rounded-xl p-3 mb-4">
                    <div class="text-center">
                        <p class="text-sm text-green-600 mb-1">Kembalian</p>
                        <p class="text-lg font-bold text-green-700">{{ nsCurrency(changeAmount) }}</p>
                    </div>
                </div>

                <!-- Compact Modern Account Payment Interface -->
                <div v-if="activePayment?.identifier === 'account-payment'" class="mt-4">
                    <!-- Main Card -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                        <!-- Header - Total Tagihan -->
                        <div class="p-4 bg-gradient-to-r from-blue-500 to-blue-600">
                            <div class="flex items-center justify-between">
                                <div class="text-white">
                                    <p class="text-blue-100 text-sm">{{ __('Sisa Pembayaran') }}</p>
                                    <p class="text-2xl font-bold text-white">{{ nsCurrency(remainingAmount) }}</p>
                                    <p class="text-blue-200 text-xs">Total: {{ nsCurrency(order.total) }} | Sudah Bayar: {{ nsCurrency(totalPaidAmount) }}</p>
                                </div>
                                <div class="w-10 h-10 rounded-full bg-white/10 flex items-center justify-center">
                                    <i class="las la-receipt text-xl text-white"></i>
                                </div>
                            </div>
                        </div>

                        <!-- Saldo Info -->
                        <div class="border-b border-gray-100">
                            <div class="p-4 flex items-center gap-3">
                                <div class="w-10 h-10 rounded-full bg-emerald-100 flex items-center justify-center flex-shrink-0">
                                    <i class="las la-wallet text-xl text-emerald-600"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm text-gray-500">{{ __('Saldo Member') }}</p>
                                    <p class="text-lg font-bold text-gray-900 truncate">{{ nsCurrency(order.customer?.account_amount || 0) }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Payment Action Section -->
                        <div class="p-4">
                            <div v-if="order?.customer">
                                <!-- Can Pay State -->
                                                                <div v-if="order.customer.account_amount >= remainingAmount" class="space-y-3">
                                    <!-- Sebelum Konfirmasi -->
                                    <div v-if="!showAccountConfirmation">
                                        <button 
                                            @click="handleFullAccountPayment"
                                            class="w-full h-12 bg-blue-600 text-white rounded-lg font-medium 
                                                   hover:bg-blue-700 transition-all duration-200 
                                                   flex items-center justify-center gap-2 shadow-sm">
                                            <i class="las la-wallet text-xl"></i>
                                            {{ __('Konfirmasi Pembayaran Saldo') }}
                                        </button>
                                    </div>
                                    
                                    <!-- Setelah Konfirmasi -->
                                    <div v-else>
                                        <div class="space-y-3">
                                            <div class="flex items-center gap-2 px-4 py-3 bg-emerald-50 rounded-lg border border-emerald-100">
                                                <i class="las la-piggy-bank text-xl text-emerald-500"></i>
                                                <div class="flex-1">
                                                    <p class="text-sm text-emerald-600">{{ __('Sisa Saldo Setelah Pembayaran') }}</p>
                                                    <p class="text-lg font-bold text-emerald-700">{{ nsCurrency(Math.max(0, order.customer.account_amount)) }}</p>
                                                </div>
                                            </div>
                                            <div class="text-center py-2">
                                                <p class="text-sm text-gray-600">{{ __('Klik tombol "Pembayaran Selesai" di bawah untuk menyelesaikan transaksi') }}</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Insufficient Balance State -->
                                <div v-else class="text-center space-y-2">
                                    <div class="inline-flex items-center gap-2 px-4 py-2 bg-red-50 rounded-lg text-red-600">
                                        <i class="las la-exclamation-circle text-lg"></i>
                                        <p class="text-sm font-medium">{{ __('Saldo Tidak Mencukupi') }}</p>
                                    </div>
                                </div>
                            </div>

                            <!-- No Customer State -->
                            <div v-else class="text-center">
                                <div class="inline-flex items-center gap-2 px-4 py-2 bg-amber-50 rounded-lg text-amber-600">
                                    <i class="las la-user-circle text-lg"></i>
                                    <p class="text-sm font-medium">{{ __('Pilih Pelanggan') }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Regular Payment Interface -->
                <div v-else class="h-56">
                    <div v-if="showNumpad" class="grid grid-cols-3 gap-3 h-full">
                        <button v-for="i in 9" :key="i" @click="pressKey(i)" class="numpad-key">{{ i }}</button>
                        <button @click="backspace()" class="numpad-key text-2xl"><i class="las la-backspace"></i></button>
                        <button @click="pressKey(0)" class="numpad-key">0</button>
                        <!-- Empty space where enter button was -->
                        <div></div>
                    </div>
                    <div v-else class="flex items-center justify-center h-full bg-gray-50 rounded-xl p-4 text-center">
                        <p class="text-gray-600 text-sm leading-relaxed">{{ nonCashInstruction }}</p>
                    </div>
                </div>

            </div>

            <div class="p-5 bg-gray-50/80 border-t border-gray-200">
                <div v-if="showNumpad" class="mb-5 grid grid-cols-3 gap-2">
                    <button
                        v-for="amount in suggestedAmounts"
                        :key="amount"
                        @click="applySuggestedAmount(amount)"
                        class="bg-gray-100 rounded-xl text-sm font-semibold text-gray-700 py-2 px-4 flex items-center justify-center transition-all duration-150 hover:bg-gray-200">
                        {{ nsCurrency(amount) }}
                    </button>
                </div>
                <div class="mb-5 overflow-x-auto">
                    <select 
                        v-model="activePayment"
                        @change="select(activePayment)"
                        class="w-full px-4 py-2 border rounded-xl text-sm font-semibold text-gray-600 bg-white"
                        :disabled="!paymentsType.length">
                        <option value="" disabled>Pilih menu pembayaran</option>
                        <option 
                            v-for="payment in paymentsType" 
                            :key="payment.identifier"
                            :value="payment"
                            :selected="payment.identifier === paymentsType[0]?.identifier">
                            {{ payment.label }}
                        </option>
                    </select>
                </div>

              
                
                <button 
                    @click="completePayment()" 
                    :disabled="!canCompletePayment"
                    class="w-full h-12 bg-blue-600 text-white rounded-xl text-base font-bold flex items-center justify-center transition-all duration-200 mb-3"
                    :class="{ 'opacity-50 cursor-not-allowed': !canCompletePayment, 'hover:bg-blue-700 shadow-lg shadow-blue-500/50': canCompletePayment }">
                    <i class="las la-check-circle text-xl mr-2"></i>
                    <span v-if="isCashPayment && tenderedAmount > remainingAmount">
                        Bayar & Kembalian ({{ nsCurrency(changeAmount) }})
                    </span>
                    <span v-else-if="isCashPayment && tenderedAmount < remainingAmount">
                        Bayar Sebagian ({{ nsCurrency(tenderedAmount) }})
                    </span>
                    <span v-else-if="remainingAmount < order.total">
                        Selesaikan Pembayaran
                    </span>
                    <span v-else>
                        Pembayaran Selesai
                    </span>
                </button>

                <!-- Tombol simpan dan tutup untuk pembayaran parsial -->
                <button 
                    v-if="totalPaidAmount > 0 && remainingAmount > 0"
                    @click="savePartialAndClose()" 
                    class="w-full h-10 bg-gray-600 text-white rounded-xl text-sm font-medium flex items-center justify-center transition-all duration-200 hover:bg-gray-700">
                    <i class="las la-save text-lg mr-2"></i>
                    Simpan Pembayaran Parsial & Tutup
                </button>
            </div>
        </div>
    </div>

    
</template>

<style scoped>
.numpad-key {
    height: 100%;
    width: 100%;
    background-color: #f3f4f6;
    border-radius: 0.75rem;
    font-size: 1.25rem;
    font-weight: 600;
    color: #374151;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.15s;
}

.numpad-key:hover {
    background-color: #e5e7eb;
}

.numpad-key:active {
    background-color: #d1d5db;
}
</style>