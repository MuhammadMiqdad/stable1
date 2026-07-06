<template>
    <div id="numpad" class="grid grid-flow-row divide-x divide-y border-r border-b border-input-edge grid-cols-3 grid-rows-3">
        <div 
            @click="inputValue( key )"
            :key="index"
            v-for="(key,index) of keys" 
            :class="[
                index === 0 ? 'border-l border-t' : '',
                // Add specific classes for the bottom row icons if needed for styling
                key.identifier === 'backspace' ? 'bg-slate-100 dark:bg-slate-900' : '',
                key.identifier === 'next' ? 'bg-slate-100 dark:bg-slate-700' : ''
            ]"
            class="select-none ns-numpad-key h-16 sm:h-26 md:h-26 text-lg sm:text-xl md:text-2xl font-bold flex items-center justify-center cursor-pointer text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-600 transition-colors duration-200">
            <span v-if="'value' in key">{{ key.value }}</span>
            <i v-if="key.icon" class="las" :class="key.icon"></i>
        </div>
    </div>
    <slot name="numpad-footer"></slot>
</template>
<script lang="ts">
import { __ } from '~/libraries/lang';

declare const ns, nsHotPress, nsState;

export default {
    name: 'ns-numpad',
    props: [ 'value', 'currency', 'floating', 'limit' ],
    data() {
        return {
            number: parseInt( 
                1 +  new Array( parseInt( ns.currency.ns_currency_precision ) )
                .fill('')
                .map(() => '0' )
                .join('') 
            ),
            screenValue: '0',
            order: null,
            popupSubscription: null,
            cursor: parseInt( ns.currency.ns_currency_precision ),
            orderSubscription: null,
            allSelected: true,
            keys: [
                ...([7,8,9].map( key => ({ identifier: key, value: key }))),
                ...([4,5,6].map( key => ({ identifier: key, value: key }))),
                ...([1,2,3].map( key => ({ identifier: key, value: key }))),
                // Modified these two lines for icons as per the image
                { identifier: 'backspace', icon : 'la-arrow-left' }, // Changed icon to la-arrow-left
                { identifier: 0, value: 0 },
                { identifier: 'dot', value : '.' },
            ] as Array<{ identifier: number; value: number; icon?: string } | { identifier: string; icon: string; value?: number }>
        }
    },
    unmounted() {
        if ( this.popupSubscription ) {
            this.popupSubscription.unsubscribe();
        }
    },
    mounted() {
        if( this.floating && this.value > 0 ) {
            this.screenValue = ((Number(this.value) || 0) * this.number).toString();
;
        } else {
            this.screenValue    =   this.value || 0;
        }

        /**
         * will bind keyboard event listening
         */
        const numbers   =   ( new Array(10) ).fill('').map( ( v,i ) => i );

        // will trigger if any state changes occurs on nsState
        this.popupSubscription  =   nsState.subscribe( state => {
            setTimeout( () => {
                const isInPopup     =   this.$el.closest('.is-popup');
                this.numpadKeyboardWorking = ( isInPopup && isInPopup.getAttribute('focused') === 'true' );
            }, 100 );
        });


        /**
         * We'll no check if the popup is focused 
         * or if it's active
         */        
        nsHotPress
            .create( 'numpad-keys' )
            .whenVisible([ '.is-popup' ])
            .whenPressed( numbers, ( event, value ) => {
                if ( this.numpadKeyboardWorking ) {
                    this.inputValue({ value });
                }
            })

        nsHotPress
            .create( 'numpad-backspace' )
            .whenVisible([ '.is-popup' ])
            .whenPressed( 'backspace', () => {
                if ( this.numpadKeyboardWorking ) {
                    this.inputValue({ identifier: 'backspace' });
                }
            })

        nsHotPress
            .create( 'numpad-increase' )
            .whenVisible([ '.is-popup' ])
            .whenPressed( '+', () => {
                if ( this.numpadKeyboardWorking ) {
                    this.increaseBy({ value: 1 });
                }
            })
        
         nsHotPress
            .create( 'numpad-dot' )
            .whenVisible([ '.is-popup' ])
            .whenPressed( '.', () => this.inputValue({ identifier: '.' }))

        nsHotPress
            .create( 'numpad-reduce' )
            .whenVisible([ '.is-popup' ])
            .whenPressed( '-', () => {
                if ( this.numpadKeyboardWorking ) {
                    this.increaseBy({ value: -1 });
                }
            })

        nsHotPress
            .create( 'numpad-save' )
            .whenVisible([ '.is-popup' ])
            .whenPressed( 'enter', () => {
                if ( this.numpadKeyboardWorking ) {
                    this.inputValue({ identifier: 'next' });
                }
            });
    },
    watch: {
        value: {
            handler(newValue) {
                this.screenValue = (newValue !== null && newValue.toString().length > 0)
                    ? newValue.toString()
                    : '0';
            },
            immediate: true
        }
    },
    beforeUnmount() { // Changed from beforeDestroy to beforeUnmount for Vue 3 compatibility
        nsHotPress.destroy( 'numpad-backspace' );
        nsHotPress.destroy( 'numpad-increase' );
        nsHotPress.destroy( 'numpad-reduce' );
        nsHotPress.destroy( 'numpad-save' );
        nsHotPress.destroy( 'numpad-dot' );
    },
    methods: {
        increaseBy( key ) {
            let number    =   parseInt( 
                1 + ( new Array( this.cursor ) )
                .fill('')
                .map( _ => 0 )
                .join('') 
            );

            this.screenValue      =   (( parseFloat( key.value ) * number ) + ( parseFloat( this.screenValue ) || 0 ) ).toString();
            this.allSelected    =   false;
        },

        inputValue(key) {
        if (typeof this.screenValue !== 'string') {
            this.screenValue = this.screenValue.toString();
        }

        if (key.identifier === 'backspace') {
            if (this.allSelected) {
                this.screenValue = '0';
                this.allSelected = false;
            } else {
                this.screenValue = this.screenValue.substr(0, this.screenValue.length - 1);
                if (this.screenValue === '') {
                    this.screenValue = '0';
                }
            }
        } else if (key.identifier === 'dot' || key.value === '.') {
            // Cegah lebih dari 1 titik
            if (!this.screenValue.includes('.')) {
                if (this.allSelected || this.screenValue === '' || this.screenValue === '0') {
                    this.screenValue = '0.';
                } else {
                    this.screenValue += '.';
                }
                this.allSelected = false;
            }
        } else if (key.value !== undefined && key.value.toString().match(/^\d+$/)) {
            if (this.limit > 0 && this.screenValue.length >= this.limit) {
                return;
            }
            if (this.allSelected || this.screenValue === '0') {
                this.screenValue = key.value.toString();
                this.allSelected = false;
            } else {
                this.screenValue += key.value.toString();
            }

            // Handle mode persentase jika ada
            if (this.mode === 'percentage') {
                let val = parseInt(this.screenValue);
                if (val > 100) val = 100;
                this.screenValue = val.toString();
            }
        }

        // Emit sebagai angka float, bukan integer
        const emitted = this.screenValue === '' ? 0 : parseFloat(this.screenValue);
        this.$nextTick(() => {
            this.$emit('changed', this.screenValue);
        });
    }

    }
}
</script>