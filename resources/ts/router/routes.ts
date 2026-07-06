// Di bagian atas, impor komponen yang diperlukan
import NsPos from '../pages/dashboard/pos/ns-pos.vue';
// ... impor lain yang sudah ada

const routes = [
    // ... rute-rute lain yang sudah ada

    // ▼ Tambahkan rute untuk halaman kasir Anda di sini
    {
        path: '/pos',
        name: 'ns.pos', // nama unik untuk rute
        component: NsPos,
        meta: {
            title: 'Kasir',
        }
    },
    // ▼ Tambahkan rute lain jika perlu
    // {
    //     path: '/stok-produk',
    //     name: 'ns.stock',
    //     component: NsStokProduk, // ganti dengan komponen halaman stok
    // }
];

export default routes;