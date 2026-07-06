<template>
    <div class="popup-box-wrap" @click.self="cancelSelection">
        <div class="popup-box p-6 bg-white rounded-2xl shadow-2xl w-full max-w-2xl transform transition-all">
            <header class="flex justify-between items-center pb-4 border-b mb-6">
                <h2 class="text-2xl font-bold text-gray-800">Pilih Meja</h2>
                <button @click="cancelSelection" class="p-2 rounded-full hover:bg-gray-100">
                    <i class="las la-times text-2xl text-gray-600"></i>
                </button>
            </header>

            <div v-if="loading" class="flex justify-center items-center h-48">
                <i class="las la-spinner la-spin text-4xl text-blue-500"></i>
            </div>

            <div v-else class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-5 gap-4">
                <button 
                    v-for="table in tables" 
                    :key="table.id"
                    @click="selectTable(table)"
                    :disabled="table.status === 'occupied'"
                    class="p-3 aspect-square flex flex-col items-center justify-center rounded-xl border-2 transition-all duration-200 focus:outline-none"
                    :class="getTableClass(table)">
                    
                    <span class="text-2xl font-bold mb-1">{{ table.name }}</span>
                    <span class="text-xs font-medium flex items-center">
                        <i class="las la-chair mr-1"></i> {{ table.capacity }} Kursi
                    </span>
                    <span v-if="table.status === 'occupied'" class="absolute top-1 right-1 bg-white p-0.5 rounded-full">
                        <i class="las la-lock text-red-500"></i>
                    </span>
                </button>
            </div>

            <footer class="flex justify-end mt-8 pt-6 border-t">
                <button @click="cancelSelection" class="px-6 py-2.5 bg-gray-200 text-gray-800 rounded-lg font-semibold mr-2">
                    Batal
                </button>
                <button @click="confirmSelection" :disabled="!selectedTable" class="px-6 py-2.5 bg-blue-500 text-white rounded-lg font-semibold disabled:bg-gray-300 disabled:cursor-not-allowed">
                    Oke
                </button>
            </footer>
        </div>
    </div>
</template>

<script>
export default {
    name: 'ns-pos-table-select-popup',
    data() {
        return {
            loading: true,
            tables: [],
            selectedTable: null,
        }
    },
    methods: {
        handleEscKey(e) {
            if (e.key === 'Escape') {
                this.cancelSelection();
            }
        },
        selectTable(table) {
            if (table.status === 'occupied') return;
            
            if (this.selectedTable && this.selectedTable.id === table.id) {
                this.confirmSelection();
            } else {
                this.selectedTable = table;
            }
        },
        confirmSelection() {
            if (this.selectedTable) {
                this.$emit('confirm', this.selectedTable);
            }
        },
        cancelSelection() {
            this.$emit('cancel');
        },
        getTableClass(table) {
            const isSelected = this.selectedTable && this.selectedTable.id === table.id;
            
            if (isSelected) {
                return 'border-blue-500 bg-blue-500 text-white shadow-lg scale-105';
            }
            if (table.status === 'occupied') {
                return 'border-red-200 bg-red-50 text-red-400 cursor-not-allowed opacity-70';
            }
            return 'border-gray-200 bg-gray-50 text-gray-700 hover:border-blue-400 hover:bg-blue-50';
        },
        fetchTables() {
            this.loading = true;
            setTimeout(() => {
                this.tables = [
                    { id: 1, name: 'A1', capacity: 4, status: 'available' },
                    { id: 2, name: 'A2', capacity: 2, status: 'occupied' },
                    { id: 3, name: 'A3', capacity: 4, status: 'available' },
                    { id: 4, name: 'A4', capacity: 6, status: 'available' },
                    { id: 5, name: 'B1', capacity: 2, status: 'available' },
                    { id: 6, name: 'B2', capacity: 4, status: 'occupied' },
                    { id: 7, name: 'C1', capacity: 8, status: 'available' },
                    { id: 8, name: 'C2', capacity: 4, status: 'available' },
                    { id: 9, name: 'VIP', capacity: 10, status: 'available' },
                    { id: 10, name: 'OUT', capacity: 4, status: 'occupied' },
                ];
                this.loading = false;
            }, 500);
        }
    },
    mounted() {
        this.fetchTables();
        document.addEventListener('keydown', this.handleEscKey);
    },
    beforeDestroy() {
        document.removeEventListener('keydown', this.handleEscKey);
    }
}
</script>

<style scoped>
.popup-box-wrap {
  position: fixed; /* WAJIB: Membuat elemen keluar dari alur normal */
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background-color: rgba(0, 0, 0, 0.5); /* Memberi latar belakang semi-transparan */
  display: flex; /* WAJIB: Untuk menengahkan konten popup */
  align-items: center; /* WAJIB: Menengahkan secara vertikal */
  justify-content: center; /* WAJIB: Menengahkan secara horizontal */
  z-index: 9999; /* WAJIB: Memastikan popup di atas segalanya */
}
</style>