<template>
    <transition name="fade">
        <header v-if="isVisibleRef" class="flex-shrink-0 bg-[#015BB0] dark:bg-slate-900 border-b border-slate-200 dark:border-slate-700 z-40 relative">
            <div class="flex justify-between items-center px-4 md:px-6 py-3">
                <div class="flex items-center space-x-4">
                    <button @click="toggle" class="p-2 rounded-full text-white hover:bg-white/20">
                        <i class="las la-bars text-2xl"></i>
                    </button>
                    </div>
                <div class="flex items-center space-x-4">
                    <button class="p-2 rounded-full text-white hover:bg-white/20">
                        <i class="las la-bell text-2xl"></i>
                    </button>
                    <div v-if="userInitials" class="w-10 h-10 rounded-full bg-blue-600 text-white flex items-center justify-center font-bold text-sm">
                        {{ userInitials }}
                    </div>
                    <div v-else class="w-10 h-10 rounded-full bg-slate-200 dark:bg-slate-700 animate-pulse"></div>
                </div>
            </div>
        </header>
    </transition>

    <div v-if="!isVisibleRef">
        <button
            @click="toggle"
            class="block md:hidden fixed top-4 right-4 z-50 w-12 h-12 bg-[#015BB0] text-white rounded-full shadow-lg flex items-center justify-center hover:bg-blue-700 transition-transform transform hover:scale-110"
        >
            <i class="las la-bars text-2xl"></i>
        </button>

        <button
            @click="toggle"
            class="hidden md:flex items-center justify-center fixed top-0 left-1/2 z-50 px-6 py-2 bg-[#015BB0] text-white rounded-b-xl shadow-lg hover:bg-blue-700 transition-transform transform hover:scale-105 -translate-x-1/2"
        >
            <i class="las la-bars mr-2"></i>
            <span class="text-sm font-medium">Tampilkan Navbar</span>
        </button>
    </div>
</template>

<script setup>
import { ref, watch } from 'vue';

// Mendefinisikan props yang diterima dari komponen induk
const props = defineProps({
    title: {
        type: String,
        default: 'Halaman'
    },
    userInitials: {
        type: String,
        default: ''
    },
    // Prop baru untuk mengontrol visibilitas dari luar
    isVisible: {
        type: Boolean,
        default: true
    }
});

// Mendefinisikan event yang akan di-emit ke komponen induk
const emit = defineEmits(['toggle-sidebar']);

// State reaktif lokal untuk visibilitas, diinisialisasi berdasarkan prop
const isVisibleRef = ref(props.isVisible);

// Watcher untuk meng-update state lokal jika prop dari induk berubah
watch(() => props.isVisible, (newValue) => {
    isVisibleRef.value = newValue;
});

// Satu fungsi untuk memberi tahu induk agar mengubah state
const toggle = () => {
    emit('toggle-sidebar');
};
</script>

<style scoped>
/* Kelas ini menentukan durasi dan easing untuk animasi masuk dan keluar */
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.3s ease, transform 0.3s ease;
}

/* Kelas ini adalah kondisi awal saat header masuk dan kondisi akhir saat header keluar */
.fade-enter-from,
.fade-leave-to {
    opacity: 0;
    transform: translateY(-100%);
}
</style>