<template>
  <div class="p-4 sm:p-6 lg:p-8 flex-1 flex flex-col space-y-6 overflow-y-auto">
    <div class="flex-shrink-0">
      <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center">
        <div>
          <nav class="text-sm font-medium mb-2" aria-label="Breadcrumb">
            <ol class="list-none p-0 inline-flex space-x-2 items-center text-slate-600 dark:text-slate-400">
              <li><a href="#" class="hover:text-blue-600"><i class="las la-home text-lg"></i></a></li>
              <li><i class="las la-angle-right text-sm"></i></li>
              <li><a href="#" class="hover:text-blue-600">POS</a></li>
              <li><i class="las la-angle-right text-sm"></i></li>
              <li><span class="text-slate-500 dark:text-slate-500">Atur Pajak & Kupon</span></li>
            </ol>
          </nav>
          <h1 class="text-3xl font-bold text-slate-900 dark:text-white">Atur Pajak & Kupon</h1>
        </div>
        
        <div class="relative mt-4 sm:mt-0">
          <button @click="isDropdownOpen = !isDropdownOpen" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg shadow-md transition-colors flex items-center justify-center w-full sm:w-auto">
            <i class="las la-plus text-xl mr-2"></i>
            <span>Tambah Pengaturan</span>
            <i class="las la-angle-down text-xl ml-2 transition-transform" :class="{'rotate-180': isDropdownOpen}"></i>
          </button>
          
          <transition name="fade">
            <div v-if="isDropdownOpen" class="absolute right-0 mt-2 w-48 bg-white dark:bg-slate-800 rounded-md shadow-lg z-20 border border-slate-200 dark:border-slate-700">
              <a @click="openModal('tax')" href="#" class="block px-4 py-2 text-sm text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700">Tambah Pajak</a>
              <a @click="openModal('coupon')" href="#" class="block px-4 py-2 text-sm text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700">Tambah Kupon</a>
            </div>
          </transition>
        </div>
      </div>
    </div>

    <SettingsTable 
      title="Pajak" 
      :items="taxItems"
      :columns="taxColumns"
      @edit-item="handleEditItem($event, 'tax')"
      @delete-item="handleDeleteItem($event, 'tax')"
    />
    <SettingsTable 
      title="Kupon" 
      :items="couponItems"
      :columns="couponColumns"
      @edit-item="handleEditItem($event, 'coupon')"
      @delete-item="handleDeleteItem($event, 'coupon')"
    />
  </div>

  <ActionModal :show="isModalVisible" :title="modalTitle" @close="closeModal" @submit="handleFormSubmit">
    <div v-if="isLoadingForm">Memuat konfigurasi form...</div>
    <div v-if="!isLoadingForm && activeFormStructure" class="space-y-4">
      <div v-for="field in formFields" :key="field.name">
        <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">{{ field.label }}</label>
        <input v-if="['text', 'date', 'number', 'time'].includes(field.type)" :type="field.type" v-model="activeFormData[field.name]" :placeholder="field.description" class="mt-1 block w-full rounded-md border dark:border-slate-600 shadow-sm">
        <select v-if="field.type === 'select'" v-model="activeFormData[field.name]" class="mt-1 block w-full rounded-md border dark:border-slate-600 shadow-sm">
          <option disabled value="">Pilih salah satu</option>
          <option v-for="option in field.options" :key="option.value" :value="option.value">{{ option.label }}</option>
        </select>
        <textarea v-if="field.type === 'textarea'" v-model="activeFormData[field.name]" :placeholder="field.description" rows="3" class="mt-1 block w-full rounded-md border dark:border-slate-600 shadow-sm"></textarea>
      </div>
    </div>
    <div v-if="modalType === 'discount' && !isLoadingForm">
        <p>Form untuk menambah diskon akan ditampilkan di sini.</p>
    </div>
  </ActionModal>
</template>

<script>
import SettingsTable from '~/components/SettingsTable.vue';
import ActionModal from '~/components/ActionModal.vue';
import axios from 'axios';

export default {
    name: 'NsSettingsPage',
    components: { SettingsTable, ActionModal },
    data() {
        return {
            isDropdownOpen: false,
            isModalVisible: false,
            isLoadingForm: false,
            modalTitle: '',
            modalType: null,
            activeFormStructure: null, 
            activeFormData: {},
            editingItemId: null,
            taxItems: [],
            couponItems: [],
          taxColumns: [
                { key: 'name', label: 'Nama Pajak' },
                { key: 'amount', label: 'Rate' }, // 'Jumlah' diubah menjadi 'Rate'
                { key: 'applies_to', label: 'Grup Pajak' }, // Disesuaikan
                // { key: 'status', label: 'Status' },
                { key: 'date', label: 'Dibuat Pada' }, // 'Tanggal Dibuat' diubah
            ],
            couponColumns: [
                { key: 'name', label: 'Nama Kupon' },
                { key: 'applies_to', label: 'Kode' }, // 'Berlaku Untuk' diubah menjadi 'Kode'
                { key: 'type', label: 'Tipe' },
                { key: 'amount', label: 'Nilai Diskon' }, // 'Jumlah' diubah
                // { key: 'status', label: 'Status' },
                { key: 'date', label: 'Dibuat Pada' },
            ],
        }
    },
    computed: {
        formFields() {
            if (!this.activeFormStructure) return [];
            let allFields = [];
            if (this.activeFormStructure.main) allFields.push({ ...this.activeFormStructure.main });
            if (this.activeFormStructure.tabs?.general?.fields) allFields.push(...this.activeFormStructure.tabs.general.fields);
            
            return allFields.map(field => {
                const newField = { ...field };
                if (!newField.type) newField.type = 'text';
                if (newField.type === 'datetime') newField.type = newField.name.includes('hours') ? 'time' : 'date';
                return newField;
            });
        }
    },
    methods: {
        openModal(type, entityId = null) {
            this.modalType = type;
            this.isModalVisible = true;
            this.isDropdownOpen = false;
            this.editingItemId = entityId;

            const titles = {
                tax: entityId ? 'Edit Pajak' : 'Tambah Pajak Baru',
                discount: 'Tambah Diskon Baru',
                coupon: entityId ? 'Edit Kupon' : 'Tambah Kupon Baru',
            };
            this.modalTitle = titles[type];

            if (type === 'tax' || type === 'coupon') {
                this.fetchFormStructure(type, entityId);
            }
        },
        closeModal() {
            this.isModalVisible = false;
            this.activeFormStructure = null;
            this.activeFormData = {};
            this.editingItemId = null;
        },
        handleEditItem(item, type) {
            this.openModal(type, item.id);
        },
        async handleDeleteItem(item, type) {
            if (confirm(`Apakah Anda yakin ingin menghapus "${item.name}"?`)) {
                const urlType = type === 'tax' ? 'taxes' : 'coupons';
                try {
                    await axios.delete(`/api/${urlType}/${item.id}`);
                    alert('Data berhasil dihapus.');
                    if (type === 'tax') this.fetchTaxes();
                    if (type === 'coupon') this.fetchCoupons();
                } catch (error) {
                    console.error('Gagal menghapus:', error);
                    alert('Gagal menghapus data.');
                }
            }
        },
//     async fetchFormStructure(type, entityId = null) {
//     this.isLoadingForm = true;

//    let url;
//     if (type === 'tax') {
//         url = entityId ? `/api/taxes/form/${entityId}` : `/api/taxes/form`;
//     } else if (type === 'coupon') {
//         // Ganti URL ke endpoint yang baru
//         url = `/api/coupons/form-simple`; 
//     }
//     try {
//         const response = await axios.get(url);
//         this.activeFormStructure = response.data;

//         // Inisialisasi form data dari field
//         this.activeFormData = this.formFields.reduce((acc, field) => {
//             acc[field.name] = field.value !== undefined ? field.value : '';
//             return acc;
//         }, {});

       
//         if (type === 'coupon') {
//             this.activeFormData.valid_until =
//                 this.activeFormData.valid_until ||
//                 new Date(Date.now() + 7 * 24 * 60 * 60 * 1000)
//                     .toISOString()
//                     .split('T')[0]; // format YYYY-MM-DD

//             this.activeFormData.valid_hours_start =
//                 this.activeFormData.valid_hours_start || '00:00';

//             this.activeFormData.valid_hours_end =
//                 this.activeFormData.valid_hours_end || '23:59';
//         }

//     } catch (error) {
//         console.error(`Gagal memuat form ${type}:`, error);
//         alert('Gagal memuat konfigurasi form. Pastikan backend & API sudah benar.');
//         this.closeModal();
//     } finally {
//         this.isLoadingForm = false;
//     }
// },
    

async fetchFormStructure(type, entityId = null) {
    this.isLoadingForm = true;

    let url;
    if (type === 'tax') {
        url = entityId
            ? `/api/taxes/form/${entityId}`
            : `/api/taxes/form`;
    } else if (type === 'coupon') {
        url = `/api/coupons/form-simple`;
    }

    try {
        // Kalau kupon dan edit, pastikan list sudah ada
        if (type === 'coupon' && entityId && (!Array.isArray(this.coupons) || !this.coupons.length)) {
            try {
                const listRes = await axios.get('/api/couponsss');
                this.coupons = listRes.data.data || listRes.data;
            } catch (err) {
                console.warn('Gagal memuat daftar kupon untuk edit:', err);
            }
        }

        // Ambil struktur form
        const response = await axios.get(url);
        this.activeFormStructure = response.data;

        // Inisialisasi form data
        this.activeFormData = this.formFields.reduce((acc, field) => {
            acc[field.name] = field.value !== undefined ? field.value : '';
            return acc;
        }, {});

        // Kalau edit kupon → ambil dari list
        if (type === 'coupon' && entityId) {
            const existingCoupon = Array.isArray(this.coupons)
                ? this.coupons.find(c => c.id === entityId)
                : null;

            if (existingCoupon) {
                for (let field of this.formFields) {
                    if (existingCoupon[field.name] !== undefined) {
                        this.activeFormData[field.name] = existingCoupon[field.name];
                    }
                }
            }
        }

        // Default value untuk tambah kupon
        if (type === 'coupon' && !entityId) {
            this.activeFormData.valid_until =
                this.activeFormData.valid_until ||
                new Date(Date.now() + 7 * 24 * 60 * 60 * 1000)
                    .toISOString()
                    .split('T')[0];

            this.activeFormData.valid_hours_start =
                this.activeFormData.valid_hours_start || '00:00';
            this.activeFormData.valid_hours_end =
                this.activeFormData.valid_hours_end || '23:59';
        }

        // Kalau edit pajak → ambil dari API detail pajak
        if (type === 'tax' && entityId) {
            const detailRes = await axios.get(`/api/taxes/${entityId}`);
            const detailData = detailRes.data;
            for (let field of this.formFields) {
                if (detailData[field.name] !== undefined) {
                    this.activeFormData[field.name] = detailData[field.name];
                }
            }
        }

    } catch (error) {
        console.error(`Gagal memuat form ${type}:`, error);
        alert('Gagal memuat konfigurasi form. Pastikan backend & API sudah benar.');
        this.closeModal();
    } finally {
        this.isLoadingForm = false;
    }
},


async fetchTaxes() {
            try {
                const response = await axios.get('/api/taxes');
                this.taxItems = response.data.map(tax => ({
                    id: tax.id, name: tax.name, type: 'Persentase', amount: `${tax.rate}%`, applies_to: tax.parent_name || 'Tidak Ditentukan', status: 'Aktif', date: new Date(tax.created_at).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' })
                }));
            } catch (error) { console.error("Gagal mengambil data pajak:", error); }
        },
        async fetchCoupons() {
             try {
                const response = await axios.get('/api/couponsss');
                this.couponItems = response.data.map(coupon => ({
                    id: coupon.id, name: coupon.name, type: coupon.type === 'percentage_discount' ? 'Persentase' : 'Flat', amount: coupon.type === 'percentage_discount' ? `${coupon.discount_value}%` : `Rp${coupon.discount_value}`, applies_to: coupon.code, status: new Date(coupon.valid_until) > new Date() || !coupon.valid_until ? 'Aktif' : 'Kadaluarsa', date: new Date(coupon.created_at).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' })
                }));
            } catch (error) { console.error("Gagal mengambil data kupon:", error); }
        },
        handleFormSubmit() {
            if (this.modalType === 'tax') this.saveTax();
            if (this.modalType === 'coupon') this.saveCoupon();
        },
        async saveTax() {
            try {
                const isEditing = !!this.editingItemId;
                const url = isEditing ? `/api/taxes/${this.editingItemId}` : '/api/taxes';
                const method = isEditing ? 'put' : 'post';
                const response = await axios[method](url, this.activeFormData);
                alert(response.data.message);
                this.closeModal();
                this.fetchTaxes();
            } catch (error) { this.handleFormError(error); }
        },
        async saveCoupon() {
            try {
                const isEditing = !!this.editingItemId;
                const url = isEditing ? `/api/coupons/${this.editingItemId}` : '/api/coupons';
                const method = isEditing ? 'put' : 'post';
                const response = await axios[method](url, this.activeFormData);
                alert(response.data.message);
                this.closeModal();
                this.fetchCoupons();
            } catch (error) { this.handleFormError(error); }
        },
        handleFormError(error) {
            if (error.response?.status === 422) {
                const errors = error.response.data.errors;
                let errorMessage = 'Terdapat kesalahan validasi:\n';
                for (const key in errors) { errorMessage += `- ${errors[key][0]}\n`; }
                alert(errorMessage);
            } else {
                console.error("Gagal menyimpan:", error);
                alert('Terjadi kesalahan pada server.');
            }
        }
    },
    mounted() {
        this.fetchTaxes();
        this.fetchCoupons();
    }
}
</script>

<style scoped>
.fade-enter-active, .fade-leave-active {
  transition: opacity 0.2s ease, transform 0.2s ease;
  transform-origin: top right;
}
.fade-enter-from, .fade-leave-to {
  opacity: 0;
  transform: scale(0.95);
}
</style>