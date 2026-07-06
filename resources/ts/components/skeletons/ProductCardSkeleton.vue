<template>
    <div class="w-full bg-white dark:bg-slate-700/50 rounded-lg border border-slate-200 dark:border-slate-700 overflow-hidden flex flex-col animate-pulse">
        <div class="aspect-square w-full bg-slate-200 dark:bg-slate-700"></div>
        <div class="p-3 text-center flex-grow flex flex-col justify-center space-y-2">
            <div class="h-4 bg-slate-200 dark:bg-slate-600 rounded w-3/4 mx-auto"></div>
            <div class="h-5 bg-slate-200 dark:bg-slate-600 rounded w-1/2 mx-auto"></div>
        </div>
    </div>
</template>

<script>
export default {
    name: 'ProductCardSkeleton'
}
</script>