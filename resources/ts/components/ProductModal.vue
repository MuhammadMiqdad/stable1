<template>
  <div v-if="show" @click.self="close" class="fixed inset-0 bg-black bg-opacity-60 z-40 flex justify-center items-center p-4 transition-opacity duration-300" :class="show ? 'opacity-100' : 'opacity-0'">
    <div class="bg-white dark:bg-slate-800 rounded-xl shadow-xl w-full max-w-4xl max-h-[90vh] flex flex-col transform transition-all duration-300" :class="show ? 'scale-100' : 'scale-95'">
      
      <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-700 flex justify-between items-center flex-shrink-0">
        <h3 class="text-xl font-semibold text-slate-900 dark:text-white">{{ isEditMode ? 'Edit Produk' : 'Tambah Produk' }}</h3>
        <button @click="close" class="text-slate-400 hover:text-slate-600 dark:hover:text-white"><i class="las la-times text-2xl"></i></button>
      </div>

      <div class="p-6 flex-1 overflow-y-auto">
        <div v-if="isLoading" class="flex justify-center items-center h-full"><i class="las la-spinner la-spin text-4xl"></i></div>
        
        <div v-else class="grid grid-cols-1 lg:grid-cols-2 gap-8">
          <div class="space-y-5">
            <div class="flex items-start space-x-4">
              <input type="file" ref="fileInput" @change="onFileChange" class="hidden" accept="image/*">
              <div @click="triggerFileInput" class="w-24 h-24 bg-slate-100 dark:bg-slate-700 rounded-lg flex items-center justify-center border-2 border-dashed border-slate-300 dark:border-slate-600 relative cursor-pointer hover:border-blue-500 overflow-hidden">
                <img v-if="formData.image_url" :src="formData.image_url" class="w-full h-full object-cover">
                <div v-else class="text-center text-slate-400">
                  <i class="las la-image text-3xl"></i>
                  <span class="text-xs block">Pilih Gambar</span>
                </div>
                <button type="button" class="absolute -right-2 -top-2 bg-blue-600 text-white w-7 h-7 rounded-full flex items-center justify-center shadow"><i class="las la-pen"></i></button>
              </div>
              <div class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                <p class="font-semibold">Pilih Gambar Produk</p>
                <p>Klik gambar untuk memilih file dari komputer Anda.</p>
              </div>
            </div>
            <div>
              <label class="block text-sm font-medium text-slate-700">Nama Produk <span class="text-red-500">*</span></label>
              <input type="text" v-model="formData.name" placeholder="Ketik nama produk..." class="mt-1 block w-full rounded-md border border-blue-500 shadow-sm">
            </div>

            <div>
              <label class="block text-sm font-medium text-slate-700">Kategori <span class="text-red-500">*</span></label>
              <select v-model="formData.category_id" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm">
                <option disabled value="">Pilih Kategori</option>
                <option v-for="option in categoryOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
              </select>
            </div>
            
            <div class="text-sm space-y-2">
              <div class="flex justify-between"><span class="text-slate-500">SKU</span> <span class="font-mono">{{ formData.sku }}</span></div>
              <div class="flex justify-between"><span class="text-slate-500">Barcode</span> <span class="font-mono">{{ formData.barcode }}</span></div>
            </div>
          </div>
          
          <div>
            <label class="block text-sm font-medium text-slate-700">Harga</label>
            <div class="mt-1 bg-slate-100 rounded-lg p-4 text-right flex justify-between items-center">
              <span class="text-2xl text-slate-500">Rp</span>
              <span class="text-4xl font-bold text-slate-800">{{ formattedPrice }}</span>
            </div>
            <div class="mt-4 grid grid-cols-3 gap-3">
              <button v-for="key in keypad" :key="key" @click="handleKeypad(key)" type="button" class="py-4 rounded-lg text-2xl font-semibold transition-colors bg-slate-100 hover:bg-slate-200">
                <i v-if="key === 'backspace'" class="las la-backspace"></i>
                <span v-else>{{ key }}</span>
              </button>
            </div>
          </div>
        </div>
      </div>

      <div class="bg-slate-50 px-6 py-3 flex justify-end space-x-3 flex-shrink-0">
        <button @click="close" class="bg-white py-2 px-4 border rounded-md">Batal</button>
        <button @click="submitForm" 
                :disabled="!isFormValid"
                :class="{ 'opacity-50 cursor-not-allowed': !isFormValid, 'hover:bg-blue-700': isFormValid }"
                class="bg-blue-600 text-white py-2 px-4 rounded-md transition-opacity">
          {{ isEditMode ? 'Simpan Perubahan' : 'Tambah' }}
        </button>
      </div>
    </div>
  </div>
</template>

<script>
import axios from 'axios';

export default {
    name: 'ProductModal',
    props: {
        show: { type: Boolean, required: true },
        productId: { type: [Number, String], default: null },
    },
    emits: ['close', 'save'],
    data() {
        return {
            isLoading: true,
            formData: this.createFreshFormData(),
            priceInput: '',
            categoryOptions: [],
            keypad: [ '1', '2', '3', '4', '5', '6', '7', '8', '9', '00', '0', 'backspace' ],
            selectedFile: null, // ✅ Data to hold the selected file object
        };
    },
    computed: {
      isEditMode() {
        return !!this.productId;
      },
      formattedPrice() {
        if (!this.priceInput) return '0';
        return parseInt(this.priceInput).toLocaleString('id-ID');
      },
      isFormValid() {
          const isNameValid = this.formData.name && this.formData.name.trim() !== '';
          const isCategoryValid = this.formData.category_id !== '';
          return isNameValid && isCategoryValid;
      }
    },
    watch: {
        show(newValue) {
            if (newValue) {
                this.fetchFormSchema();
            }
        }
    },
    methods: {
        createFreshFormData() {
            return { id: null, name: '', stock_quantity: 0, category_id: '', sku: 'Auto', barcode: 'Auto', sale_price: 0, image_url: null };
        },
        close() { this.$emit('close'); },
        async fetchFormSchema() {
            this.isLoading = true;
            this.formData = this.createFreshFormData(); 
            this.priceInput = '';
            this.selectedFile = null; // ✅ Reset selected file state
            
            const url = this.isEditMode 
                ? `/api/products/form-config/${this.productId}` 
                : '/api/products/form-config';

            try {
                const response = await axios.get(url);
                this.processSchema(response.data);
            } catch (error) {
                console.error("Gagal mengambil skema form:", error);
            } finally {
                this.isLoading = false;
            }
        },
        processSchema(schema) {
            this.formData.name = schema.main?.value || '';
            const identificationTab = schema.variations?.[0]?.tabs?.identification;
            if (identificationTab) {
                const categoryField = identificationTab.fields.find(f => f.name === 'category_id');
                if (categoryField) {
                    this.categoryOptions = categoryField.options;
                    this.formData.category_id = categoryField.value || ''; 
                }
                this.formData.sku = identificationTab.fields.find(f => f.name === 'sku')?.value || 'Auto';
                this.formData.barcode = identificationTab.fields.find(f => f.name === 'barcode')?.value || 'Auto';
            }
            const unitsTab = schema.variations?.[0]?.tabs?.units;
            if (unitsTab) {
                const sellingGroup = unitsTab.fields.find(f => f.name === 'selling_group');
                const firstUnit = sellingGroup?.groups?.[0]?.fields;
                if (firstUnit) {
                    this.priceInput = String(firstUnit.find(f => f.name === 'sale_price_edit')?.value || '0');
                    this.formData.stock_quantity = firstUnit.find(f => f.name === 'quantity')?.value || 0;
                }
            }
            const imagesGroup = schema.variations?.[0]?.tabs?.images?.groups;
            if (imagesGroup && imagesGroup.length > 0) {
                this.formData.image_url = imagesGroup[0][0]?.value || null;
            }
        },
        // ✅ NEW METHOD: Trigger hidden file input click
        triggerFileInput() {
            this.$refs.fileInput.click();
        },
        // ✅ NEW METHOD: Handle file selection
        onFileChange(event) {
            const file = event.target.files[0];
            if (!file) {
                return;
            }
            this.selectedFile = file;
            // Create a temporary local URL for previewing the image
            this.formData.image_url = URL.createObjectURL(file);
        },
        handleKeypad(key) {
            if (key === 'backspace') {
                this.priceInput = this.priceInput.slice(0, -1);
            } else {
                this.priceInput += key;
            }
        },
        // ✅ MODIFIED METHOD: Submit form with FormData
        submitForm() {
            const formData = new FormData();
            
            formData.append('name', this.formData.name);
            formData.append('category_id', this.formData.category_id);
            formData.append('sale_price', parseInt(this.priceInput) || 0);
            
            // Only append the image file if a new one has been selected
            if (this.selectedFile) {
                formData.append('image', this.selectedFile);
            }
            
            this.$emit('save', formData);
        }
    }
}
</script>