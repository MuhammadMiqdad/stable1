<template>
    <div id="app-container" class="flex h-screen bg-slate-50 dark:bg-slate-900 overflow-hidden ">
      <NsSidebar 
        :isOpen="isSidebarOpen" 
        :activePage="currentPage"
        @close="toggleSidebar"
        @navigate="handleNavigation" 
      />
  
      <main class="flex-1 flex flex-col h-screen">
        <NsHeader 
          :title="headerTitle" 
          :userInitials="userInitials" 
          :is-visible="isSidebarOpen"
          @toggle-sidebar="toggleSidebar" 
        />
        
        <div v-if="!isUserLoaded" class="flex-1 flex items-center justify-center">
          <div class="text-center">
            <svg class="animate-spin h-8 w-8 text-blue-500 mx-auto" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" />
            </svg>
            <p class="mt-2 text-slate-600 dark:text-slate-300">Memuat data...</p>
          </div>
        </div>
  
        <div id="page-content-wrapper" v-else class="flex-1 flex flex-col min-h-0">
            <template v-if="currentPage === 'kasir'">
                <ns-pos-subheader 
                :class="{ 'hidden md:block': visibleSection === 'cart' }"
                :activeView="activeView"
                :user="user"    
                @view-changed="handleViewChange"
                />
                  <template v-if="activeView === 'history'">
                      <div class="flex-1 min-h-[70vh] overflow-auto p-5">
                          <NsOrderHistory @close-view="kembaliKeMenu" />
                      </div>
                  </template>
                <div class="flex-1 min-h-0 grid grid-cols-1 md:grid-cols-5 lg:grid-cols-3  dark:bg-slate-900 p-2  ">
                    <template v-if="activeView === 'menu'">
                        <div class="transition-all overflow-hidden duration-300 md:col-span-3 lg:col-span-2" :class="{ 'hidden md:block': visibleSection === 'cart' }">
                            <ns-pos-grid />
                        </div>
                        <div 
                            class="flex-1 min-h-0 flex flex-col md:col-span-2 lg:col-span-1"
                            :class="{ 'hidden md:flex': visibleSection === 'grid' }"
                        >
                            <ns-pos-cart 
                              ref="cartComponent"
                              @show-table-selector="openTablePopup"
                              @show-print-popup="handleShowPrintPopup"
                            />
                        </div>
                        <button v-if="visibleSection === 'grid'" @click="switchToCart" class="md:hidden fixed bottom-6 right-6 z-30 h-16 w-16 rounded-full shadow-lg text-white flex items-center justify-center transition-transform hover:scale-110 active:scale-100 bg-blue-500">
                            <i class="las la-shopping-bag text-3xl"></i>
                            <span v-if="cartItemCount > 0" class="absolute -top-1 -right-1 flex items-center justify-center w-6 h-6 text-xs font-bold bg-red-500 rounded-full">
                                {{ cartItemCount }}
                            </span>
                        </button>
                    </template>
                
                </div>
            </template>
            <NsStokProduk v-if="currentPage === 'stok-produk'" />
            <NsPelangganPage v-if="currentPage === 'pelanggan'" customerId="1" />
            <CreateCustomerPage v-if="currentPage === 'tambah-pelanggan'" />
            <NsSettingsPage v-if="currentPage === 'pengaturan'" />
        </div>
  
        <ns-pos-table-select-popup 
            v-if="showTablePopup"
            @confirm="handleTableSelected"
            @cancel="handleTableSelectionCancel"
        />
  
        <transition name="fade">
          <div v-if="showPrintConfirmPopup" class="fixed inset-0 bg-black bg-opacity-60 backdrop-blur-sm flex items-center justify-center z-50 p-4 md:p-6">
              <transition name="scale">
                  <div v-if="showPrintConfirmPopup" class="bg-white dark:bg-slate-800 rounded-2xl p-6 md:p-8 w-full md:max-w-md text-center shadow-2xl">
                      <div class="mx-auto flex items-center justify-center h-16 w-16 rounded-full bg-blue-100 dark:bg-blue-900/50 mb-5">
                          <i class="las la-print text-4xl text-blue-600 dark:text-blue-400"></i>
                      </div>
                      <h3 class="text-xl md:text-2xl font-bold text-gray-800 dark:text-slate-100 mb-2">Cetak Struk Transaksi</h3>
                      <p class="text-sm md:text-base text-gray-600 dark:text-slate-300 mb-8">
                          Transaksi berhasil. Apakah Anda ingin mencetak struk sekarang?
                      </p>
                      <div class="flex flex-col sm:flex-row-reverse gap-3">
                          <button ref="confirmPrintBtn" @click="handlePrintReceipt" class="w-full flex items-center justify-center px-4 py-3 bg-indigo-600 text-white rounded-lg font-semibold hover:bg-indigo-700 transition-colors duration-200 shadow-md">
                              <i class="las la-check mr-2"></i>
                              Ya, Cetak Struk
                          </button>
                          <button @click="handleClosePrintPopup" class="w-full px-4 py-3 bg-gray-200 dark:bg-slate-700 text-gray-700 dark:text-slate-200 rounded-lg font-semibold hover:bg-gray-300 dark:hover:bg-slate-600 transition-colors duration-200">
                              Lewati
                          </button>
                      </div>
                  </div>
              </transition>
          </div>
        </transition>
  
      </main>
    </div>
  </template>
  
  <script>
  import axios from 'axios';
  import { nsSnackBar } from '~/bootstrap';
  import nsPosCart from './ns-pos-cart.vue';
  import nsPosGrid from './ns-pos-grid.vue';
  import nsPosSubheader from './ns-pos-subheader.vue';
  import NsOrderHistory from './NsOrderHistory.vue';
  import NsSidebar from './NsSidebar.vue';
  import NsHeader from './NsHeader.vue';
  import NsStokProduk from './NsStokProduk.vue'; 
  import NsPelangganPage from './NsPelangganPage.vue';
  import NsSettingsPage from './NsSettingsPage.vue';
  import CreateCustomerPage from './CreateCustomerPage.vue';
  import switchTo from '~/libraries/pos-section-switch'; 
  import nsPosTableSelectPopup from '~/popups/ns-pos-table-select-popup.vue';
  
  export default {
      name: 'ns-pos',
      components: {
          nsPosCart,
          nsPosGrid,
          nsPosSubheader, 
          NsOrderHistory,
          NsSidebar,
          NsHeader,
          NsStokProduk, 
          NsPelangganPage,
          NsSettingsPage,
          CreateCustomerPage,
          nsPosTableSelectPopup,
      },
      data() {
          return {
              _isMounted: false,
              currentPage: 'kasir', 
              isUserLoaded: false,
              activeView: 'menu',
              isSidebarOpen: false,
              user: null,
              visibleSection: 'grid',
              cartItemCount: 0,
              orderSubscription: null,
              visibleSectionSubscriber: null,
              showTablePopup: false,
              showPrintConfirmPopup: false,
              lastOrderForPrinting: null,
              lastReferenceIdForPrinting: null,
              originalPrintProcess: null,
             // handler ref and option for Enter->Print behavior
             _enterKeyHandler: null,
             printWithEnter: true,
             shortcuts: {}, // Tambahkan properti shortcuts
             _shortcutHandler: null, // Handler untuk event listener shortcuts
             _escKeyHandler: null, // Tambahkan handler untuk ESC
          }
      },
      computed: {
          userInitials() {
              if (this.user && this.user.username) {
                  return this.user.username.substring(0, 2).toUpperCase();
              }
              return '';
          },
          headerTitle() {
              const titles = {
                  'kasir': 'Kasir',
                  'stok-produk': 'Stok Produk',
                  'pelanggan': 'Pelanggan',
                  'tambah-pelanggan': 'Tambah Pelanggan',
                  'pengaturan': 'Atur Pajak & Kupon'
              };
              return titles[this.currentPage] || 'BizeraPOS';
          }
      },
      methods: {
          handleShowPrintPopup({ order, referenceId }) {
              this.lastOrderForPrinting = order;
              this.lastReferenceIdForPrinting = referenceId;
              this.showPrintConfirmPopup = true;
          },
  
          handlePrintReceipt() {
              if (!this.lastOrderForPrinting) {
                  nsSnackBar.error('Tidak ada data order untuk dicetak.').subscribe();
                  this.handleClosePrintPopup();
                  return;
              }
              
              const dataStruk = {
                  title: 'Struk Pembelian',
                  order: this.lastOrderForPrinting,
                  waktu: new Date().toLocaleString('id-ID', { dateStyle: 'long', timeStyle: 'short' })
              };
  
              const htmlStruk = this.convertToHTML(dataStruk);
  
              if (window.PrintData && typeof window.PrintData.postMessage === 'function') {
                  window.PrintData.postMessage(JSON.stringify({ type: 'html', data: htmlStruk }));
              } else if (window.PrintData && typeof window.PrintData === 'function') {
                  window.PrintData(JSON.stringify({ type: 'html', data: htmlStruk }));
              } else if (window.AndroidPrinter && typeof window.AndroidPrinter.sendToPrinter === 'function') {
                  window.AndroidPrinter.sendToPrinter(htmlStruk);
              } else {
                  console.warn("[DEBUG] Tidak ada channel native. Menggunakan metode cetak standar.");
                  if (this.originalPrintProcess && this.lastReferenceIdForPrinting) {
                      this.originalPrintProcess.call(POS.print, this.lastReferenceIdForPrinting, 'sale', 'aloud');
                      nsSnackBar.info('Mencetak menggunakan metode standar.').subscribe();
                  } else {
                      nsSnackBar.error('Gagal memproses cetak: Tidak ada channel atau metode cetak standar yang tersedia.').subscribe();
                  }
              }
  
              this.handleClosePrintPopup();
          },
  
          convertToHTML(data) {
              const orderArray = Array.isArray(data.order) ? data.order : [data.order]; 
              // Implementasi ini tetap sama, tidak perlu diubah.
              return `
                  <html>
                      <head>
                          <style>
                              body { font-family: 'Courier New', monospace; font-size: 12px; }
                              .center { text-align: center; }
                              .item { display: flex; justify-content: space-between; }
                              hr { border: none; border-top: 1px dashed black; }
                          </style>
                      </head>
                      <body>
                          <h2 class="center">${data.title}</h2>
                          <p class="center">${data.waktu}</p>
                          <hr>
                          ${orderArray.map(item => `
                              <div>
                                  <div>${item.name}</div>
                                  <div class="item">
                                      <span>${item.quantity} x ${item.price}</span>
                                      <span>${item.total}</span>
                                  </div>
                              </div>
                          `).join('<br>')}
                          <hr>
                          <p class="center">Terima kasih!</p>
                      </body>
                  </html>
              `;
          },
  
          handleClosePrintPopup() {
              this.showPrintConfirmPopup = false;
              this.lastOrderForPrinting = null;
              this.lastReferenceIdForPrinting = null;
          },
  
          openTablePopup() {
              this.showTablePopup = true;
          },
          handleTableSelected(table) {
              POS.order.next({ ...POS.order.value, table: table });
              nsSnackBar.success(`Meja ${table.name} dipilih.`).subscribe();
              this.showTablePopup = false; 
          },
          handleTableSelectionCancel() {
              this.showTablePopup = false;
          },
          kembaliKeMenu() {
             this.activeView = 'menu';
          },
          handleNavigation(pageKey) {
             this.currentPage = pageKey; 
          },
          handleViewChange(newView) {
             this.activeView = newView;
          },
          toggleSidebar() {
             this.isSidebarOpen = !this.isSidebarOpen;
          },
          switchToCart() {
              switchTo('cart');
          },
          setupMobileWebViewOptimizations() {
              // Detect device types
              const userAgent = navigator.userAgent;
              const isMobile = /Android|iPhone|iPod|BlackBerry|IEMobile/i.test(userAgent);
              const isTablet = /iPad|Android(?!.*Mobile)/i.test(userAgent) || (navigator.maxTouchPoints > 1 && /Macintosh/.test(userAgent));
              const isWebView = window.location !== window.parent.location || window.navigator.standalone === true;
              
              // Hanya apply zoom out di tablet dengan scale yang lebih besar
              if (isTablet || (isWebView && !isMobile)) {
                  console.log('[Tablet WebView] Applying zoom out optimization...');
                  
                  // Force zoom out untuk tablet POS page dengan scale 0.75 (75%) agar tidak terlalu kecil
                  const viewport = document.querySelector('meta[name="viewport"]');
                  if (viewport) {
                      viewport.content = 'width=device-width, initial-scale=0.8, minimum-scale=0.5, maximum-scale=2.0, user-scalable=yes, viewport-fit=cover';
                  }
                  
                  console.log('[Tablet WebView] POS zoom out applied successfully');
              } else {
                  console.log('[Mobile/Desktop] Keeping default zoom level');
                  
                  // Untuk mobile dan desktop, gunakan viewport normal
                  const viewport = document.querySelector('meta[name="viewport"]');
                  if (viewport) {
                      viewport.content = 'width=device-width, initial-scale=1.0, minimum-scale=1.0, maximum-scale=2.0, user-scalable=yes, viewport-fit=cover';
                  }
              }
              
              // Apply optimizations untuk semua device (mobile, tablet, webview)
              if (isMobile || isTablet || isWebView) {
                  console.log('[Device Optimization] Applying general optimizations...');
                  
                  // Prevent zoom on double tap (since we allow manual zoom)
                  let lastTouchEnd = 0;
                  document.addEventListener('touchend', function (event) {
                      const now = (new Date()).getTime();
                      if (now - lastTouchEnd <= 300) {
                          event.preventDefault();
                      }
                      lastTouchEnd = now;
                  }, false);
                  
                  // Force hardware acceleration
                  const appContainer = document.getElementById('app-container');
                  if (appContainer) {
                      appContainer.style.transform = 'translate3d(0,0,0)';
                      appContainer.style.webkitTransform = 'translate3d(0,0,0)';
                  }
                  
                  // Optimize scrolling
                  document.body.style.webkitOverflowScrolling = 'touch';
                  document.body.style.overscrollBehavior = 'none';
                  
                  // Add safe area CSS custom properties
                  document.documentElement.style.setProperty('--safe-area-inset-top', 'env(safe-area-inset-top)');
                  document.documentElement.style.setProperty('--safe-area-inset-bottom', 'env(safe-area-inset-bottom)');
              }
          },
          // Fungsi baru: Load shortcuts (diperbaiki tanpa optional chaining)
          loadShortcuts() {
            const nsOptions = window.NS_OPTIONS || {};
            this.shortcuts = {
                cancelOrder: (nsOptions.ns_pos_keyboard_cancel_order && Array.isArray(nsOptions.ns_pos_keyboard_cancel_order)) ? nsOptions.ns_pos_keyboard_cancel_order : [],
                holdOrder: (nsOptions.ns_pos_keyboard_hold_order && Array.isArray(nsOptions.ns_pos_keyboard_hold_order)) ? nsOptions.ns_pos_keyboard_hold_order : [],
                createCustomer: (nsOptions.ns_pos_keyboard_create_customer && Array.isArray(nsOptions.ns_pos_keyboard_create_customer)) ? nsOptions.ns_pos_keyboard_create_customer : [],
                payment: (nsOptions.ns_pos_keyboard_payment && Array.isArray(nsOptions.ns_pos_keyboard_payment)) ? nsOptions.ns_pos_keyboard_payment : [],
                shipping: (nsOptions.ns_pos_keyboard_shipping && Array.isArray(nsOptions.ns_pos_keyboard_shipping)) ? nsOptions.ns_pos_keyboard_shipping : [],
                note: (nsOptions.ns_pos_keyboard_note && Array.isArray(nsOptions.ns_pos_keyboard_note)) ? nsOptions.ns_pos_keyboard_note : [],
                orderType: (nsOptions.ns_pos_keyboard_order_type && Array.isArray(nsOptions.ns_pos_keyboard_order_type)) ? nsOptions.ns_pos_keyboard_order_type : [],
                fullscreen: (nsOptions.ns_pos_keyboard_fullscreen && Array.isArray(nsOptions.ns_pos_keyboard_fullscreen)) ? nsOptions.ns_pos_keyboard_fullscreen : [],
                quickSearch: (nsOptions.ns_pos_keyboard_quick_search && Array.isArray(nsOptions.ns_pos_keyboard_quick_search)) ? nsOptions.ns_pos_keyboard_quick_search : [],
                toggleMerge: (nsOptions.ns_pos_keyboard_toggle_merge && Array.isArray(nsOptions.ns_pos_keyboard_toggle_merge)) ? nsOptions.ns_pos_keyboard_toggle_merge : [],
                amountShortcut: (typeof nsOptions.ns_pos_amount_shortcut === 'string') ? nsOptions.ns_pos_amount_shortcut : '',
            };
        },

        // Fungsi baru: Deteksi kombinasi keys
        matchesShortcut(event, shortcutArray) {
            if (!shortcutArray || shortcutArray.length === 0) return false;

            const modifiers = {
                ctrl: event.ctrlKey || event.metaKey, // MetaKey untuk Mac (Cmd)
                alt: event.altKey,
                shift: event.shiftKey,
            };

            const keyMap = {
                'backspace': 'Backspace',
                'tab': 'Tab',
                'enter': 'Enter',
                'shift': 'Shift',
                'ctrl': 'Control',
                'alt': 'Alt',
                'pause': 'Pause',
                'capital': 'CapsLock',
                'escape': 'Escape',
                'pageup': 'PageUp',
                'pagedown': 'PageDown',
                'end': 'End',
                'home': 'Home',
                'left': 'ArrowLeft',
                'up': 'ArrowUp',
                'right': 'ArrowRight',
                'down': 'ArrowDown',
                'insert': 'Insert',
                'delete': 'Delete',
                '0': '0', '1': '1', '2': '2', '3': '3', '4': '4', '5': '5', '6': '6', '7': '7', '8': '8', '9': '9',
                'a': 'a', 'b': 'b', 'c': 'c', 'd': 'd', 'e': 'e', 'f': 'f', 'g': 'g', 'h': 'h', 'i': 'i', 'j': 'j', 'k': 'k', 'l': 'l', 'm': 'm', 'n': 'n', 'o': 'o', 'p': 'p', 'q': 'q', 'r': 'r', 's': 's', 't': 't', 'u': 'u', 'v': 'v', 'w': 'w', 'x': 'x', 'y': 'y', 'z': 'z',
                'num_0': '0', 'num_1': '1', 'num_2': '2', 'num_3': '3', 'num_4': '4', 'num_5': '5', 'num_6': '6', 'num_7': '7', 'num_8': '8', 'num_9': '9',
                'num_multiply': '*', 'num_add': '+', 'num_enter': 'Enter', 'num_subtract': '-', 'num_decimal': '.', 'num_divide': '/',
                '⌘': 'Meta', // Untuk Mac
                'f1': 'F1', 'f2': 'F2', 'f3': 'F3', 'f4': 'F4', 'f5': 'F5', 'f6': 'F6', 'f7': 'F7', 'f8': 'F8', 'f9': 'F9', 'f10': 'F10', 'f11': 'F11', 'f12': 'F12',
            };

            const requiredModifiers = [];
            let mainKey = null;

            shortcutArray.forEach(key => {
                const lowerKey = key.toLowerCase();
                if (['ctrl', 'alt', 'shift', '⌘'].includes(lowerKey)) {
                    requiredModifiers.push(lowerKey === '⌘' ? 'ctrl' : lowerKey); // Map ⌘ ke ctrl
                } else {
                    mainKey = keyMap[lowerKey] || key;
                }
            });

            // Cek modifiers
            for (const mod of requiredModifiers) {
                if (!modifiers[mod]) return false;
            }

            // Cek main key
            return event.key === mainKey;
        },

        // Fungsi baru: Handle shortcut actions (diperbaiki untuk createCustomer)
        handleShortcut(action) {
            console.log('Shortcut triggered:', action); // Debug log
            switch (action) {
                case 'cancelOrder':
                    if (this.$refs.cartComponent) {
                        this.$refs.cartComponent.voidOrder();
                    }
                    break;
                case 'holdOrder':
                    console.log('Memproses holdOrder shortcut');
                    const hasProducts = this.cartItemCount > 0;
                    console.log('Ada produk di cart:', hasProducts, 'Jumlah:', this.cartItemCount);
                    if (!hasProducts) {
                        nsSnackBar.info('Tidak ada order untuk di-hold.').subscribe();
                        break;
                    }
                    // Panggil triggerHold yang ada di ns-pos-cart (lebih andal daripada klik dari parent)
                    if (this.$refs.cartComponent && typeof this.$refs.cartComponent.triggerHold === 'function') {
                        this.$refs.cartComponent.triggerHold();
                        console.log('triggerHold dipanggil pada cart component');
                    } else if (this.$refs.cartComponent && typeof this.$refs.cartComponent.holdOrder === 'function') {
                        // fallback lama
                        this.$refs.cartComponent.holdOrder();
                        console.log('fallback: holdOrder dipanggil pada cart component');
                    } else {
                        nsSnackBar.error('Hold Order gagal: Method tidak tersedia.').subscribe();
                    }
                    break;

                case 'payment':
                    // Panggil triggerPay di cart component
                    if (this.$refs.cartComponent && typeof this.$refs.cartComponent.triggerPay === 'function') {
                        this.$refs.cartComponent.triggerPay();
                        console.log('triggerPay dipanggil pada cart component');
                    } else if (this.$refs.cartComponent && this.$refs.cartComponent.$refs && this.$refs.cartComponent.$refs.payButton && this.$refs.cartComponent.$refs.payButton.$el) {
                        try { this.$refs.cartComponent.$refs.payButton.$el.click(); } catch(e){ console.warn(e); }
                    } else {
                        nsSnackBar.info('Pay button tidak tersedia.').subscribe();
                    }
                    break;
                case 'shipping':
                    if (this.$refs.cartComponent) {
                        this.$refs.cartComponent.openShipping();
                    } else {
                        nsSnackBar.info('Shipping shortcut belum diimplementasikan.').subscribe();
                    }
                    break;
                case 'note':
                    if (this.$refs.cartComponent) {
                        this.$refs.cartComponent.openNote();
                    } else {
                        nsSnackBar.info('Note shortcut belum diimplementasikan.').subscribe();
                    }
                    break;
                case 'orderType':
                    // prefer cart's triggerOrderType if available
                    if (this.$refs.cartComponent && typeof this.$refs.cartComponent.triggerOrderType === 'function') {
                        this.$refs.cartComponent.triggerOrderType();
                        console.log('triggerOrderType dipanggil pada cart component');
                    } else if (this.$refs.cartComponent && typeof this.$refs.cartComponent.openOrderType === 'function') {
                        this.$refs.cartComponent.openOrderType();
                        console.log('fallback: openOrderType dipanggil pada cart component');
                    } else {
                        nsSnackBar.info('Order Type tidak tersedia.').subscribe();
                    }
                    break;
                case 'fullscreen':
                    if (document.fullscreenElement) {
                        document.exitFullscreen();
                    } else {
                        document.documentElement.requestFullscreen();
                    }
                    break;
                case 'quickSearch':
                    nsSnackBar.info('Quick Search shortcut belum diimplementasikan.').subscribe();
                    break;
                case 'toggleMerge':
                    // Toggle merge setting (diperbaiki dengan pengecekan ns dan fallback)
                    if (typeof window !== 'undefined' && window.ns && window.ns.option) {
                        const currentMerge = window.ns.option.get('ns_pos_items_merge', 'no');
                        window.ns.option.set('ns_pos_items_merge', currentMerge === 'yes' ? 'no' : 'yes');
                        nsSnackBar.success('Product merge toggled.').subscribe();
                    } else {
                        // Fallback ke localStorage
                        const currentMerge = localStorage.getItem('ns_pos_items_merge') || 'no';
                        const newMerge = currentMerge === 'yes' ? 'no' : 'yes';
                        localStorage.setItem('ns_pos_items_merge', newMerge);
                        nsSnackBar.success('Product merge toggled (fallback).').subscribe();
                    }
                    break;
                case 'createCustomer':
                    // Navigasi ke halaman Tambah Pelanggan
                    console.log('Navigasi ke halaman Tambah Pelanggan'); // Debug log
                     this.handleNavigation('pelanggan');
                    nsSnackBar.info('Membuka halaman Tambah Pelanggan.').subscribe();
                    break;
                default:
                    nsSnackBar.error('Shortcut tidak dikenali.').subscribe();
            }
        },

        // Fungsi baru: Fallback untuk holdOrder (panggil method di ns-pos-cart.vue)
        fallbackHoldOrder() {
            console.log('Menggunakan fallback holdOrder'); // Debug log
            if (this.$refs.cartComponent && this.$refs.cartComponent.holdOrder) {
                this.$refs.cartComponent.holdOrder();
                console.log('Method holdOrder di cart component dipanggil'); // Debug log
            } else {
                console.error('Method holdOrder tidak tersedia di cart component'); // Debug log
                nsSnackBar.error('Hold Order gagal: Method tidak tersedia.').subscribe();
            }
        },

        // Fungsi baru: Handle amount shortcut
        handleAmountShortcut(event) {
            const amountShortcuts = this.shortcuts.amountShortcut.split('|').map(s => s.trim());
            const key = event.key;
            if (amountShortcuts.includes(key)) {
                // Asumsikan ada input amount di payment popup
                nsSnackBar.info(`Amount shortcut: ${key} belum diimplementasikan.`).subscribe();
            }
        },

        // Fungsi baru: Main shortcut handler
        onKeyDown(event) {
            // Skip jika di input field
            if (event.target.tagName === 'INPUT' || event.target.tagName === 'TEXTAREA') return;

            // Cek shortcuts
            for (const [action, shortcut] of Object.entries(this.shortcuts)) {
                if (action === 'amountShortcut') continue;
                if (this.matchesShortcut(event, shortcut)) {
                    event.preventDefault();
                    this.handleShortcut(action);
                    return;
                }
            }

            // Cek amount shortcut
            this.handleAmountShortcut(event);
        },
      },
      async mounted() {
          this._isMounted = true; 

          // Mobile WebView optimization
          this.setupMobileWebViewOptimizations();

          try {
              const response = await axios.get('/api/user');
              this.user = response.data;
          } catch (error) {
              console.error("Gagal mengambil data user:", error);
          } finally {
              this.isUserLoaded = true;
              const loader = document.getElementById('loader');
              if (loader) {
                  loader.classList.add('fade-out-exit');
                  setTimeout(() => {
                      loader.remove();
                      if (typeof POS !== 'undefined') {
                          POS.reset();
                      }
                  }, 300);
              }
          }
  
          if (POS && POS.print && POS.print.process) {
              this.originalPrintProcess = POS.print.process;
          }

          // baca opsi global jika tersedia (fallback 'yes')
          try {
              const opt = (window.NS_OPTIONS && window.NS_OPTIONS.ns_pos_print_with_enter)
                        || (window.__ns_options__ && window.__ns_options__.ns_pos_print_with_enter)
                        || (window.ns_pos_print_with_enter)
                        || 'yes';
              this.printWithEnter = (opt === 'yes' || opt === true || opt === '1' || opt === 1);
          } catch (e) {
              this.printWithEnter = true;
          }

          // tambahkan listener Enter yang mensimulasikan klik tombol "Ya, Cetak Struk"
          this._enterKeyHandler = (e) => {
              if (e.key === 'Enter' || e.keyCode === 13) {
                  // hanya jika popup cetak terbuka dan opsi diaktifkan
                  if (this.showPrintConfirmPopup && this.printWithEnter) {
                      const btn = this.$refs.confirmPrintBtn;
                      if (btn && typeof btn.click === 'function') {
                          btn.click();
                      } else {
                          // fallback: panggil langsung
                          this.handlePrintReceipt();
                      }
                      // cegah aksi default form submit jika ada
                      e.preventDefault();
                  }
              }
          };
          document.addEventListener('keydown', this._enterKeyHandler);

          // tambahkan listener ESC untuk menutup popup cetak
          this._escKeyHandler = (e) => {
            if (e.key === 'Escape' || e.keyCode === 27) {
                if (this.showPrintConfirmPopup) {
                    this.handleClosePrintPopup();
                    e.preventDefault();
                }
            }
          };
          document.addEventListener('keydown', this._escKeyHandler);

          this.visibleSectionSubscriber = POS.visibleSection.subscribe(section => {
              if (this._isMounted) { 
                  this.visibleSection = section;
              }
          });

          this.orderSubscription = POS.order.subscribe(order => {
              if (this._isMounted) {
                  this.cartItemCount = order.products ? order.products.length : 0;
              }
          });

          // Panggil loadShortcuts saat komponen dimuat
          this.loadShortcuts();

          // Tambahkan event listener untuk shortcuts
          this._shortcutHandler = this.onKeyDown.bind(this);
          document.addEventListener('keydown', this._shortcutHandler);
      },
      beforeUnmount() { // Menggunakan beforeUnmount untuk Vue 3
          this._isMounted = false; 
          if (this.visibleSectionSubscriber) this.visibleSectionSubscriber.unsubscribe();
          if (this.orderSubscription) this.orderSubscription.unsubscribe();
          if (this._enterKeyHandler) {
              document.removeEventListener('keydown', this._enterKeyHandler);
              this._enterKeyHandler = null;
          }
          if (this._escKeyHandler) {
            document.removeEventListener('keydown', this._escKeyHandler);
            this._escKeyHandler = null;
          }
          if (this._shortcutHandler) {
              document.removeEventListener('keydown', this._shortcutHandler);
              this._shortcutHandler = null;
          }
      }
  }
  </script>
  
  <style>
  /* Add any component-specific styles here */
  </style>