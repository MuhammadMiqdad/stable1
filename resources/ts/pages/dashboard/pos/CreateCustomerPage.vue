<template>
  <div class="p-4 sm:p-6 lg:p-8 flex-1 flex flex-col">
    <div class="flex-shrink-0 mb-6">
      <nav class="text-sm font-medium mb-2" aria-label="Breadcrumb">
        <ol class="list-none p-0 inline-flex space-x-2 items-center text-slate-600 dark:text-slate-400">
          <li><a href="#" class="hover:text-blue-600"><i class="las la-home text-lg"></i></a></li>
          <li><i class="las la-angle-right text-sm"></i></li>
          <li><a href="#" class="hover:text-blue-600">POS</a></li>
          <li><i class="las la-angle-right text-sm"></i></li>
          <li><a href="#" class="hover:text-blue-600">Pelanggan</a></li>
          <li><i class="las la-angle-right text-sm"></i></li>
          <li><span class="text-slate-500 dark:text-slate-500">Tambah Pelanggan</span></li>
        </ol>
      </nav>
      <h1 class="text-3xl font-bold text-slate-900 dark:text-white">Tambah Pelanggan</h1>
    </div>

    <div class="bg-white dark:bg-slate-800 rounded-xl shadow p-6 flex-1 flex flex-col">
      <h2 class="text-lg font-semibold text-slate-800 dark:text-white mb-4">Form Pelanggan</h2>
      
      <div class="border-b border-slate-200 dark:border-slate-700 mb-6">
        <nav class="-mb-px flex space-x-6">
          <button v-for="(step, index) in steps" :key="step.key" @click="currentStep = index + 1"
                  :class="currentStep === index + 1 ? 'border-blue-500 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300'"
                  class="whitespace-nowrap py-3 px-1 border-b-2 font-medium text-sm transition-colors">
            {{ step.label }}
          </button>
        </nav>
      </div>

      <div class="flex-1">
        <div v-show="currentStep === 1" class="grid grid-cols-1 md:grid-cols-3 gap-6">
          <InputField label="Nama Depan" required v-model="formData.general.first_name" placeholder="Ketik nama depan.."/>
          <InputField label="Nama Belakang" required v-model="formData.general.last_name" placeholder="Ketik nama belakang.."/>
          <InputField label="Nomor Telepon" required v-model="formData.general.phone" placeholder="Placeholder.." addon="+62" />
          <InputField label="Alamat Email" v-model="formData.general.email" placeholder="Ketik email.." type="email"/>
          <InputField label="Tanggal Lahir" v-model="formData.general.birth_date" type="date" />
          <SelectField label="Jenis Kelamin" required v-model="formData.general.gender" :options="['Laki-laki', 'Perempuan']" placeholder="Pilih jenis kelamin.."/>
          <InputField label="Batas Kredit" required v-model="formData.general.credit_limit" addon="Rp" type="number"/>
          <SelectField label="Grup Pelanggan" required v-model="formData.general.group_id" :options="['Tetap', 'Baru']" placeholder="Pilih grup pelanggan.."/>
        </div>

        <div v-show="currentStep === 2" class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <InputField label="Nama Depan" required v-model="formData.billing.first_name" placeholder="Ketik nama depan.."/>
            <InputField label="Nama Belakang" required v-model="formData.billing.last_name" placeholder="Ketik nama belakang.."/>
            <InputField label="Nomor Telepon" required v-model="formData.billing.phone" placeholder="Placeholder.." addon="+62" />
            <InputField label="Alamat 1" required v-model="formData.billing.address_1" placeholder="Ketik alamat 1.."/>
            <InputField label="Alamat 2" v-model="formData.billing.address_2" placeholder="Ketik alamat 2.."/>
            <InputField label="Kota" required v-model="formData.billing.city" placeholder="Ketik kota.."/>
            <SelectField label="Negara" required v-model="formData.billing.country" :options="['Indonesia', 'Singapura', 'Malaysia', 'Thailand']" placeholder="Pilih negara.."/>
            <InputField label="PO Box" v-model="formData.billing.pobox" placeholder="Ketik PO Box.."/>
            <InputField label="Perusahaan" required v-model="formData.billing.company" placeholder="Ketik perusahaan.."/>
        </div>

        <div v-show="currentStep === 3" class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <InputField label="Nama Depan" required v-model="formData.shipping.first_name" placeholder="Ketik nama depan.."/>
            <InputField label="Nama Belakang" required v-model="formData.shipping.last_name" placeholder="Ketik nama belakang.."/>
            <InputField label="Nomor Telepon" required v-model="formData.shipping.phone" placeholder="Placeholder.." addon="+62" />
            <InputField label="Alamat 1" required v-model="formData.shipping.address_1" placeholder="Ketik alamat 1.."/>
            <InputField label="Alamat 2" v-model="formData.shipping.address_2" placeholder="Ketik alamat 2.."/>
            <InputField label="Kota" required v-model="formData.shipping.city" placeholder="Ketik kota.."/>
            <SelectField label="Negara" required v-model="formData.shipping.country" :options="['Indonesia', 'Singapura', 'Malaysia', 'Thailand']" placeholder="Pilih negara.."/>
            <InputField label="PO Box" v-model="formData.shipping.pobox" placeholder="Ketik PO Box.."/>
            <InputField label="Perusahaan" required v-model="formData.shipping.company" placeholder="Ketik perusahaan.."/>
        </div>
      </div>

      <div class="mt-8 pt-6 border-t border-slate-200 dark:border-slate-700 flex justify-end space-x-3">
        <button v-if="currentStep > 1" @click="prevStep" class="bg-slate-100 hover:bg-slate-200 text-slate-700 py-2 px-4 rounded-lg font-medium">Sebelumnya</button>
        <button v-if="currentStep < steps.length" @click="nextStep" class="bg-blue-100 hover:bg-blue-200 text-blue-700 py-2 px-4 rounded-lg font-medium">Selanjutnya</button>
        <button @click="openConfirmModal" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg shadow-md transition-colors">Simpan</button>
      </div>
    </div>

    <div v-if="showConfirmModal" @click.self="showConfirmModal = false" class="fixed inset-0 bg-black bg-opacity-50 z-50 flex justify-center items-center p-4">
      <div class="bg-white rounded-lg shadow-xl w-full max-w-md p-6 text-center">
        <h3 class="text-lg font-medium text-slate-900">Apakah Kamu yakin ingin tambah pelanggan?</h3>
        <p class="mt-2 text-sm text-slate-500">
          Pelanggan baru akan ditambahkan ke sistem. Pastikan semua informasi yang diisi sudah benar sebelum melanjutkan.
        </p>
        <div class="mt-6 flex justify-center space-x-4">
          <button @click="showConfirmModal = false" class="py-2 px-4 border border-slate-300 rounded-md text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</button>
          <button @click="saveCustomer" class="py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700">Iya, Tambah</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import axios from 'axios';
// Untuk membuat komponen lebih rapi, kita bisa pecah InputField dan SelectField ke file terpisah
// Tapi untuk contoh ini, kita buat inline
const InputField = {
  props: ['modelValue', 'label', 'required', 'placeholder', 'type', 'addon'],
  template: `<div>
    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">{{ label }} <span v-if="required" class="text-red-500">*</span></label>
    <div class="relative mt-1">
      <span v-if="addon" class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-500">{{ addon }}</span>
      <input :type="type || 'text'" :value="modelValue" @input="$emit('update:modelValue', $event.target.value)" :placeholder="placeholder" :class="{ 'pl-10': addon }" class="block w-full rounded-md border-slate-300 dark:border-slate-600 dark:bg-slate-700 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
    </div>
  </div>`,
};

const SelectField = {
  props: ['modelValue', 'label', 'required', 'options', 'placeholder'],
  template: `<div>
    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">{{ label }} <span v-if="required" class="text-red-500">*</span></label>
    <select :value="modelValue" @input="$emit('update:modelValue', $event.target.value)" class="mt-1 block w-full rounded-md border-slate-300 dark:border-slate-600 dark:bg-slate-700 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
      <option disabled value="">{{ placeholder }}</option>
      <option v-for="option in options" :key="option" :value="option">{{ option }}</option>
    </select>
  </div>`
};

export default {
    name: 'CreateCustomerPage',
    components: { InputField, SelectField },
    data() {
        return {
            currentStep: 1,
            showConfirmModal: false,
            steps: [
                { key: 'umum', label: 'Umum' },
                { key: 'penagihan', label: 'Alamat Penagihan' },
                { key: 'pengiriman', label: 'Alamat Pengiriman' },
            ],
            formData: {
                general: {
                    first_name: '', last_name: '', phone: '', email: '', birth_date: '',
                    gender: '', credit_limit: 0, group_id: '',
                },
                billing: {
                    first_name: '', last_name: '', phone: '', address_1: '', address_2: '',
                    city: '', country: '', pobox: '', company: ''
                },
                shipping: {
                    first_name: '', last_name: '', phone: '', address_1: '', address_2: '',
                    city: '', country: '', pobox: '', company: ''
                }
            }
        };
    },
    methods: {
        nextStep() {
            if (this.currentStep < this.steps.length) this.currentStep++;
        },
        prevStep() {
            if (this.currentStep > 1) this.currentStep--;
        },
        openConfirmModal() {
            // Di sini Anda bisa menambahkan validasi sebelum membuka modal
            this.showConfirmModal = true;
        },
        async saveCustomer() {
            this.showConfirmModal = false;
            console.log('Mengirim data pelanggan:', this.formData);
            try {
                // Sesuaikan struktur payload ini dengan apa yang diharapkan oleh backend Anda.
                // Controller Anda mengharapkan data yang flat, jadi kita perlu menggabungkannya.
                const payload = {
                    ...this.formData.general,
                    // Tambahkan juga data alamat jika service backend Anda bisa menanganinya
                    // 'billing_address': this.formData.billing,
                    // 'shipping_address': this.formData.shipping
                };
                
                await axios.post('/api/customers', payload);
                alert('Pelanggan berhasil ditambahkan!');
                // Arahkan pengguna kembali ke daftar pelanggan
                // this.$router.push('/pelanggan');
            } catch (error) {
                console.error("Gagal menambah pelanggan:", error);
                alert("Terjadi kesalahan. Silakan periksa konsol untuk detail.");
            }
        }
    }
}
</script>