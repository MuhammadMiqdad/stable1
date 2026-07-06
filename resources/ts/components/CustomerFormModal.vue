<template>
  <div v-if="show" @click.self="close" class="fixed inset-0 bg-black bg-opacity-60 z-40 flex justify-center items-center p-4">
    <div class="bg-white dark:bg-slate-800 rounded-xl shadow-xl w-full max-w-4xl max-h-[90vh] flex flex-col">
      
      <div class="px-6 py-4 border-b border-slate-200 flex justify-between items-center flex-shrink-0">
        <h3 class="text-xl font-semibold">{{ isEditMode ? 'Edit Pelanggan' : 'Tambah Pelanggan' }}</h3>
        <button @click="close" class="text-slate-400 hover:text-slate-600"><i class="las la-times text-2xl"></i></button>
      </div>

      <div class="p-6 flex-1 overflow-y-auto">
        <div v-if="isLoading" class="flex justify-center items-center h-full"><i class="las la-spinner la-spin text-4xl"></i></div>
        
        <div v-else-if="formSchema">
          <h2 class="text-lg font-semibold text-slate-800 mb-4">Form Pelanggan</h2>
          
          <div v-if="formSchema.main" class="mb-6">
            <label class="block text-sm font-medium text-slate-700">
              {{ formSchema.main.label }}
              <span v-if="formSchema.main.validation === 'required'" class="text-red-500">*</span>
            </label>
            <input 
              type="text"
              v-model="formData.general[formSchema.main.name]"
              :placeholder="formSchema.main.description"
              class="mt-1 block w-full rounded-md border-slate-300 shadow-sm">
          </div>

          <nav class="-mb-px flex space-x-6 border-b border-slate-200 mb-6">
            <button v-for="(tab, tabKey) in formSchema.tabs" :key="tabKey" @click="activeTab = tabKey"
                    :class="activeTab === tabKey ? 'border-blue-500 text-blue-600' : 'border-transparent text-slate-500'"
                    class="whitespace-nowrap py-3 px-1 border-b-2 font-medium text-sm">
              {{ tab.label }}
            </button>
          </nav>

          <div class="mt-6">
            <template v-for="(tab, tabKey) in formSchema.tabs" :key="tabKey">
                <div v-if="activeTab === tabKey" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <div v-for="field in tab.fields" :key="field.name">
                         <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">
                          {{ field.label }} 
                          <span v-if="field.validation === 'required'" class="text-red-500">*</span>
                        </label>
                        
                        <input v-if="['text', 'email', 'number', 'datetime'].includes(field.type)"
                               :type="field.type === 'datetime' ? 'date' : field.type"
                               v-model="formData[tabKey][field.name]"
                               :placeholder="field.description"
                               class="mt-1 block w-full rounded-md border-slate-300 dark:border-slate-600 dark:bg-slate-700 shadow-sm">
                        
                        <select v-else-if="['select', 'search-select'].includes(field.type)" 
                                v-model="formData[tabKey][field.name]" 
                                class="mt-1 block w-full rounded-md border-slate-300 dark:border-slate-600 dark:bg-slate-700 shadow-sm">
                          <option disabled value="">Pilih Opsi</option>
                          <option v-for="option in field.options" :key="option.value" :value="option.value">{{ option.label }}</option>
                        </select>
                    </div>
                </div>
            </template>
          </div>
        </div>
      </div>

      <div class="bg-slate-50 px-6 py-3 flex justify-end space-x-3 flex-shrink-0">
        <button @click="close" class="bg-white py-2 px-4 border rounded-md">Batal</button>
        <button @click="submitForm" class="bg-blue-600 text-white py-2 px-4 rounded-md">Simpan</button>
      </div>

    </div>
  </div>
</template>

<script>
import axios from 'axios';

export default {
    name: 'CustomerFormModal',
    props: {
        show: { type: Boolean, required: true },
        customerId: { type: [Number, String], default: null }
    },
    emits: ['close', 'save'],
    data() {
        return {
            isLoading: true,
            formSchema: {},
            formData: {},
            activeTab: 'general',
        };
    },
    computed: {
        isEditMode() {
            return !!this.customerId;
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
        close() { this.$emit('close'); },
        async fetchFormSchema() {
            this.isLoading = true;
            const url = this.isEditMode 
                ? `/api/customers/form-config/${this.customerId}` 
                // Diubah untuk konsistensi
                : '/api/customers/form-config';
            
            try {
                const response = await axios.get(url);
                this.formSchema = response.data;
                this.initializeFormData(response.data);
                if (response.data.tabs) {
                    this.activeTab = Object.keys(response.data.tabs)[0] || 'general';
                }
            } catch (error) {
                console.error("Gagal mengambil skema form pelanggan:", error);
                alert("Gagal memuat form.");
            } finally {
                this.isLoading = false;
            }
        },
        initializeFormData(schema) {
            const data = {};
            if (schema.tabs) {
                for (const tabKey in schema.tabs) {
                    const tab = schema.tabs[tabKey];
                    data[tabKey] = {};
                    if (tab.fields) {
                        tab.fields.forEach(field => {
                            data[tabKey][field.name] = field.value;
                        });
                    }
                }
            }
            if (schema.main) {
                if (!data.general) data.general = {};
                data.general[schema.main.name] = schema.main.value;
            }
            this.formData = data;
        },
        submitForm() {
            let payload = {};
            for (const tabKey in this.formData) {
                payload = { ...payload, ...this.formData[tabKey] };
            }
          this.$emit('save', payload);
        }
    }
}
</script>