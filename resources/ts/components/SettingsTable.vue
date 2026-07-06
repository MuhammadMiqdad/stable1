<template>
  <div class="bg-white dark:bg-slate-800 rounded-xl shadow">
    <div class="p-4 sm:p-6 border-b border-slate-200 dark:border-slate-700">
      <h2 class="text-lg font-semibold text-slate-800 dark:text-white">{{ title }}</h2>
    </div>

    <div class="md:hidden p-4 space-y-3">
      <div v-if="items.length === 0" class="text-center py-8 text-slate-500">
        <p>Belum ada data.</p>
      </div>
      <div v-for="item in items" :key="item.id" class="bg-slate-50 dark:bg-slate-700/50 rounded-lg p-4">
        <div class="flex justify-between items-start">
          <p class="font-bold text-slate-900 dark:text-white">{{ item[columns[0].key] }}</p>
          
          <div class="flex-shrink-0 ml-4">
            <button @click="$emit('edit-item', item)" class="mr-2 p-1 text-blue-600 hover:text-blue-800">
              <i class="las la-pencil-alt text-lg"></i>
            </button>
            <button @click="$emit('delete-item', item)" class="p-1 text-red-500 hover:text-red-700">
              <i class="las la-trash text-lg"></i>
            </button>
          </div>
        </div>
        <div class="mt-2 pt-2 border-t border-slate-200 dark:border-slate-600 text-sm space-y-1">
          <div v-for="col in columns.slice(1)" :key="col.key" class="flex justify-between">
            <span class="text-slate-500 dark:text-slate-400">{{ col.label }}:</span>
            <span class="font-medium text-slate-700 dark:text-slate-300 text-right">{{ item[col.key] || '-' }}</span>
          </div>
        </div>
      </div>
    </div>

    <div class="hidden md:block overflow-x-auto">
      <table class="min-w-full w-full text-sm">
        <thead class="bg-slate-50 dark:bg-slate-700/50">
          <tr>
            <th v-for="col in columns" :key="col.key" class="px-6 py-3 text-left text-xs font-medium text-slate-500 dark:text-slate-300 uppercase tracking-wider">
              {{ col.label }}
            </th>
            <th class="px-6 py-3 text-right text-xs font-medium text-slate-500 dark:text-slate-300 uppercase tracking-wider">
              Aksi
            </th>
          </tr>
        </thead>
        <tbody v-if="items.length > 0" class="divide-y divide-slate-200 dark:divide-slate-700">
          <tr v-for="item in items" :key="item.id" class="hover:bg-slate-50 dark:hover:bg-slate-700/50">
            <td v-for="col in columns" :key="col.key" class="px-6 py-4 whitespace-nowrap">
              {{ item[col.key] }}
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
              <button @click="$emit('edit-item', item)" class="text-blue-600 hover:text-blue-900 mr-4">Edit</button>
              <button @click="$emit('delete-item', item)" class="text-red-500 hover:text-red-700">Hapus</button>
            </td>
          </tr>
        </tbody>
        <tbody v-else>
            <tr>
                <td :colspan="columns.length + 1" class="text-center py-12 text-slate-500">
                    Belum ada data untuk ditampilkan.
                </td>
            </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script>
export default {
  name: 'SettingsTable',
  props: {
    title: {
      type: String,
      required: true,
    },
    items: {
      type: Array,
      required: true,
    },
    columns: {
      type: Array,
      required: true,
    },
  },
  emits: ['edit-item', 'delete-item'],
};
</script>