<template>
    <div class="bg-white p-4 rounded shadow">
        <h3 class="text-lg font-bold mb-4">Customer Growth</h3>
        <canvas ref="chart"></canvas>
    </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import Chart from 'chart.js/auto';

const chart = ref(null);

onMounted(() => {
    fetch('/api/customers/stats')  // Mengambil data dari API
        .then(res => res.json())
        .then(data => {
            new Chart(chart.value, {
                type: 'line',  // Jenis chart yang digunakan
                data: {
                    labels: data.labels,  // Label untuk x-axis (bulan)
                    datasets: [{
                        label: 'New Customers',
                        data: data.values,  // Data jumlah customer
                        borderColor: 'rgba(54, 162, 235, 1)',
                        backgroundColor: 'rgba(54, 162, 235, 0.2)',
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        });
});
</script>
