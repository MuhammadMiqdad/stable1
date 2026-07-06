<template>
    <button 
        @click="openDiscountPopup( order, 'cart' )" 
        id="discount-button" 
        class="flex items-center justify-center px-4 py-2 font-semibold text-gray-700 transition-colors duration-200 border-r border-gray-200 cursor-pointer text-sm hover:bg-gray-100 active:bg-gray-200">
        
        <i class="mr-2 text-xl las la-tags"></i> 
        <span class="hidden md:inline">{{ __( 'Diskon' ) }}</span>
    </button>
</template>
<script>
import nsPosDiscountPopupVue from '~/popups/ns-pos-discount-popup.vue';
export default {
    props: [ 'order', 'settings' ],
    methods: {
        __,
        openDiscountPopup( reference, type, productIndex = null ) {
            if ( ! this.settings.products_discount && type === 'product' ) {
                return nsSnackBar.error( __( `You're not allowed to add a discount on the product.` ) ).subscribe();
            }

            if ( ! this.settings.cart_discount && type === 'cart' ) {
                return nsSnackBar.error( __( `You're not allowed to add a discount on the cart.` ) ).subscribe();
            }

            Popup.show( nsPosDiscountPopupVue, { 
                reference,
                type,
                onSubmit( response ) {
                    if ( type === 'product' ) {
                        POS.updateProduct( reference, response, productIndex );
                    } else if ( type === 'cart' ) {
                        POS.updateCart( reference, response );
                    }
                }
            }, {
                popupClass: 'bg-white h:2/3 shadow-lg xl:w-1/4 lg:w-2/5 md:w-2/3 w-full'
            })
        },
    }
}
</script>