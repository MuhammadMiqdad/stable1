<template>
  <div v-if="show" class="fixed inset-0 bg-black bg-opacity-60 z-50 flex justify-center items-center p-4" @click.self="close">
    <div class="bg-white dark:bg-slate-800 rounded-lg shadow-xl w-full max-w-lg transform transition-all">
      <div class="flex justify-between items-center p-4 border-b border-slate-200 dark:border-slate-700">
        <h3 class="text-xl font-bold text-slate-900 dark:text-white">{{ title }}</h3>
        <button @click="close" class="text-slate-500 hover:text-slate-800 dark:hover:text-slate-300">
          <i class="las la-times text-2xl"></i>
        </button>
      </div>

      <div class="p-6">
        <slot></slot>
      </div>

      <div class="flex justify-end space-x-3 p-4 bg-slate-50 dark:bg-slate-900/50 rounded-b-lg">
        <button @click="close" class="py-2 px-4 rounded-lg bg-slate-200 hover:bg-slate-300 dark:bg-slate-700 dark:hover:bg-slate-600 text-slate-800 dark:text-slate-200 font-semibold transition-colors">
          Batal
        </button>
        <button @click="$emit('submit')" class="py-2 px-4 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold transition-colors">
          Simpan
        </button>
      </div>
    </div>
  </div>
</template>

<script>
export default {
  name: 'ActionModal',
 
  emits: ['close', 'submit'], 
  props: {
    show: { type: Boolean, default: false },
    title: { type: String, default: 'Modal Title' }
  },
  methods: {
    close() {
      this.$emit('close');
    }
  }
}
</script>