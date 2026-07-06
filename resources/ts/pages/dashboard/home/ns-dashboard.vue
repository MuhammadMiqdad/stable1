<template>
    <FixedDashboardLayout></FixedDashboardLayout>
</template>

<script>
import { nsHttpClient } from '~/bootstrap';
import { __ } from '~/libraries/lang';
import { nsCurrency, nsRawCurrency } from '~/filters/currency';

import FixedDashboardLayout from './FixedDashboardLayout.vue'; 

export default {
    name : 'ns-dashboard',

    components: {
        FixedDashboardLayout
    },

    data() {
        return {
            report: {}
        }
    },
    mounted() {
    },
    methods: {
        __,
        nsCurrency,
        nsRawCurrency,
    }
}
</script>