<template>
    <div class="h-screen w-screen bg-slate-100 dark:bg-slate-900 flex items-center justify-center p-4">

        <div id="ns-order-type" class="w-full max-w-2xl bg-white dark:bg-slate-800 rounded-2xl shadow-2xl flex flex-col overflow-hidden" style="height: 600px; max-height: 90vh;">
            
            <div id="header" class="h-20 flex justify-center items-center border-b border-slate-200 dark:border-slate-700 flex-shrink-0">
                <h3 class="font-bold text-2xl text-slate-700 dark:text-slate-200">{{ __( 'Define The Order Type' ) }}</h3>
            </div>

            <div class="flex-grow flex items-center justify-center p-6" v-if="Object.values( types ).length === 0">
                <div class="text-center">
                    <i class="las la-cogs text-8xl text-sky-500 mb-4"></i>
                    <h4 class="text-2xl font-bold text-slate-800 dark:text-slate-100 mb-2">{{ __( 'No Order Types Found' ) }}</h4>
                    <p class="text-slate-500 dark:text-slate-400 max-w-md mx-auto">
                        {{ __( 'It seems no order types are enabled. Please go to your settings to configure which types are available for this POS.' ) }}
                    </p>
                    <div class="flex justify-center mt-8 space-x-4">
                        <ns-link 
                            target="_blank" 
                            type="primary"
                            :href="urls.order_type_url"
                            class="px-6 py-3 rounded-lg font-semibold shadow-lg hover:shadow-xl transition-shadow duration-300">
                            {{ __( 'Configure Now' ) }}
                        </ns-link>
                        <ns-link 
                            target="_blank" 
                            type="info-outline"
                             href="https://my.nexopos.com/en/documentation/components/order-types"
                             class="px-6 py-3 rounded-lg font-semibold transition-colors duration-300">
                             {{ __( 'Read Documentation' ) }}
                        </ns-link>
                    </div>
                </div>
            </div>

            <div class="ns-box-body flex-grow p-4 sm:p-6 grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-6 overflow-y-auto" v-else>
                <div 
                    @click="select( type.identifier )" 
                    :key="type.identifier" 
                    v-for="type of types" 
                    :class="{ 'ring-4 ring-offset-2 ring-sky-500 dark:ring-offset-slate-800 bg-sky-50 dark:bg-sky-950/50': type.selected }"
                    class="relative bg-slate-50 dark:bg-slate-700/50 rounded-xl p-4 flex flex-col items-center justify-center cursor-pointer transition-all duration-300 ease-in-out hover:shadow-lg hover:-translate-y-1.5 hover:bg-white dark:hover:bg-slate-700"
                    role="button"
                    :aria-pressed="type.selected"
                    tabindex="0"
                >
                    <img :src="type.icon" :alt="type.label" class="w-24 h-24 object-contain mb-4">
                    <h4 class="font-semibold text-xl text-slate-800 dark:text-slate-100 text-center">{{ type.label }}</h4>
                    <p v-if="type.description" class="text-sm text-slate-500 dark:text-slate-400 text-center mt-1">{{ type.description }}</p>
                </div>
            </div>

        </div>
    </div>
</template>
<script>
import resolveIfQueued from '~/libraries/popup-resolver';
import { __ } from '~/libraries/lang';
import popupCloser from '~/libraries/popup-closer';
import popupResolver from '~/libraries/popup-resolver';

export default {
    data() {
        return {
            types: [],
            settingsSubscription: null,
            urls: {}
        }
    },
    props: [ 'popup' ],
    mounted() {
        this.settingsSubscription   =   POS.settings.subscribe( settings => {
            this.urls    =   settings.urls;
        });
        
        this.types   =   POS.types.getValue();

        if ( Object.values( this.types ).length === 1 ) {
            /**
             * we'll automatically select the first payment type
             * if only one is provided. 
             */ 
            this.select( Object.keys( this.types )[0] );
        }

        this.popupCloser();
    },
    methods: {
        __,
        popupCloser,
        popupResolver,
        
        resolveIfQueued,

        async select( type ) {
            Object.values( this.types )
                .forEach( _type => _type.selected = false );
            
            this.types[ type ].selected     =   true;
            const selectedType              =   this.types[ type ];

            /**
             * treat all the promises
             * that are registered within 
             * the orderType queue
             */
            try {
                const result    =   await POS.triggerOrderTypeSelection( selectedType );
                POS.types.next( this.types );
                this.resolveIfQueued( selectedType );
            } catch( exception ) {
                throw exception;
                // ...
            }
        }
    }
}
</script>