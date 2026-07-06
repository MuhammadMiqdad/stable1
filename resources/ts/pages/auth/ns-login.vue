<template>
    <div class="space-y-6" @keyup.enter="signIn()">
        <div class="flex items-center justify-center py-10" v-if="fields.length === 0">
            <ns-spinner border="4" size="16"></ns-spinner>
        </div>

        <div v-if="fields.length > 0" class="space-y-4 fade-in-entrance anim-duration-300">
            <div v-for="(field, index) of fields" :key="index">
                <ns-field :field="field"></ns-field>
            </div>
        </div>

        <div class="flex items-center justify-between">
            <div class="flex items-center">
                <input id="remember-me" name="remember-me" type="checkbox" class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 rounded">
                <label for="remember-me" class="ml-2 block text-sm text-gray-900"> Remember me </label>
            </div>
            <div class="text-sm">
                <a href="/password-lost" class="font-medium">
                    {{ __( 'Lupa password?' ) }}
                </a>
            </div>
        </div>

        <div>
            <button @click="signIn()" :disabled="isSubitting"
                class="ns-login-button w-full flex justify-center py-3 px-4 border border-transparent rounded-lg shadow-sm text-sm font-bold text-white focus:outline-none focus:ring-2 focus:ring-offset-2 transition-colors duration-200 disabled:opacity-70 disabled:cursor-not-allowed">
                <ns-spinner class="mr-2" v-if="isSubitting" size="6"></ns-spinner>
                <span>{{ __( 'Log In' ) }}</span>
            </button>
        </div>

        <div v-if="showRegisterButton" class="text-center !mt-8">
             <p class="text-sm text-gray-500">
                Belum punya akun?
                <a href="/sign-up" class="font-semibold">Daftar di sini</a>
            </p>
        </div>
    </div>
</template>

<script>
/**
 * =================================================
 * BAGIAN SCRIPT TIDAK DIUBAH SAMA SEKALI
 * =================================================
 */
import { forkJoin } from 'rxjs';
import FormValidation from '~/libraries/form-validation';
import { nsHooks, nsHttpClient, nsSnackBar } from '~/bootstrap';
import { __ } from '~/libraries/lang';
export default {
    name: 'ns-login',
    props: {
        showRecoveryLink: {
            type: Boolean,
            default: true
        },
        showRegisterButton: {
            type: Boolean,
            default: false
        }
    },
    data() {
        return {
            fields: [],
            xXsrfToken: null,
            validation: new FormValidation,
            isSubitting: false,
        }
    },
    mounted() {
        forkJoin({
            login: nsHttpClient.get( '/api/fields/ns.login' ),
            csrf: nsHttpClient.get( '/sanctum/csrf-cookie' ),
        })
        .subscribe({
            next: result => {
                this.fields         =   this.validation.createFields( result.login );
                this.xXsrfToken     =   nsHttpClient.response.config.headers[ 'X-XSRF-TOKEN' ];
                setTimeout( () => nsHooks.doAction( 'ns-login-mounted', this ), 100 );
            },
            error: ( error ) => {
                nsSnackBar.error( error.message || __( 'An unexpected error occurred.' ), __( 'OK' ), { duration: 0 }).subscribe();
            }
        });
    },
    methods: {
        __,
        signIn() {
            const isValid   =   this.validation.validateFields( this.fields );

            if ( ! isValid ) {
                return nsSnackBar.error( __( 'Unable to proceed the form is not valid.' ) ).subscribe();
            }

            this.validation.disableFields( this.fields );

            if ( nsHooks.applyFilters( 'ns-login-submit', true ) ) {
                this.isSubitting    =   true;
                nsHttpClient.post( '/auth/sign-in', this.validation.getValue( this.fields ), {
                    headers: {
                        'X-XSRF-TOKEN'  : this.xXsrfToken
                    }
                }).subscribe({
                    next: (result) => {
                        document.location   =   result.data.redirectTo;
                    },
                    error: ( error ) => {
                        this.isSubitting    =   false;
                        this.validation.enableFields( this.fields );

                        if ( error.data ) {
                            this.validation.triggerFieldsErrors( this.fields, error.data );
                        }

                    nsSnackBar.error( error.message || __( 'An unexpected error occured.' ) ).subscribe();
                    }
                })
            }
        }
    }
}
</script>

<style scoped>
/**
 * =================================================
 * STYLING KOMPONEN VUE (TIDAK ADA PERUBAHAN DARI SEBELUMNYA)
 * =================================================
 */

:deep(input[type="text"]),
:deep(input[type="password"]),
:deep(input[type="email"]) {
    background-color: #ffffff !important;
    border: 1px solid #d1d5db !important;
    color: #111827 !important;
    width: 100%;
    border-radius: 0.5rem !important;
    padding: 0.75rem !important;
    transition: border-color 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
}

:deep(input[type="text"]:focus),
:deep(input[type="password"]:focus),
:deep(input[type="email"]:focus) {
    outline: none !important;
    border-color: #2563eb !important;
    box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.4) !important;
}

:deep(input::placeholder) {
    color: #9ca3af !important;
}

:deep(.ns-field-label) {
    display: block;
    font-weight: 500;
    color: #374151 !important;
    margin-bottom: 0.5rem !important;
}

:deep(.ns-field-error) {
    color: #ef4444 !important;
    font-size: 0.875rem !important;
    margin-top: 0.5rem !important;
}

.ns-login-button {
    background-color: #015BB0;
}

.ns-login-button:hover {
    background-color: #015BB0;
}

.ns-login-button:focus {
    --tw-ring-color: rgba(30, 64, 175, 0.5);
    --tw-ring-offset-color: #ffffff; 
}

.ns-login-button:disabled {
    background-color: #1e3a8a;
}

a {
    color: #1d4ed8;
    transition: color 0.2s;
}

a:hover {
    color: #1e40af;
}

:deep(input[type="checkbox"]) {
    border-radius: 0.25rem;
    color: #1d4ed8;
    border-color: #d1d5db;
}

:deep(label[for="remember-me"]) {
    color: #374151;
}
</style>