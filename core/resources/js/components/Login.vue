<template>
    <AuthShell
        :routes="routes"
        :labels="labels"
        :logo-url="logoUrl"
        :logo-alt="labels.logoAlt"
        :direction="direction"
        :show-progress="false"
        :show-back="false"
        variant="minimal"
        :back-href="routes.home"
    >
        <template #title>
            <a :href="routes.home" class="garcon-auth-brand">
                <img :src="logoUrl" :alt="labels.logoAlt" width="28" height="28" />
                گارسون
            </a>
            <span class="garcon-auth-title-text">{{ labels.welcomeBack }}</span>
        </template>


        <div v-if="serverError" class="auth-error auth-error--block">{{ labels.loginFailed }}</div>

        <form @submit.prevent="submitLogin" class="auth-form">
            <div class="auth-field">
                <label class="auth-label" for="login-phone">{{ labels.phoneNumber }}</label>
                <input
                    id="login-phone"
                    type="tel"
                    class="auth-input"
                    v-model="form.phone"
                    :placeholder="labels.phonePlaceholder"
                    autocomplete="tel"
                    inputmode="numeric"
                    maxlength="13"
                    @input="onPhoneInput"
                />
                <span v-if="errors.phone" class="auth-error">{{ errors.phone }}</span>
            </div>

            <div class="auth-field">
                <label class="auth-label" for="login-password">{{ labels.password }}</label>
                <div class="auth-password">
                    <input
                        id="login-password"
                        :type="passwordType"
                        class="auth-input"
                        v-model="form.password"
                        :placeholder="labels.passwordPlaceholder"
                        autocomplete="current-password"
                        @input="clearError('password')"
                    />
                    <button type="button" class="auth-password__toggle" @click="togglePassword" :aria-label="labels.togglePassword">
                        <i :class="passwordIcon"></i>
                    </button>
                </div>
                <span v-if="errors.password" class="auth-error">{{ errors.password }}</span>
            </div>

            <label class="auth-checkbox">
                <input type="checkbox" v-model="form.remember" />
                <span class="auth-checkbox__box"></span>
                <span>{{ labels.rememberMe }}</span>
            </label>

            <button type="submit" class="auth-btn" :disabled="loading">
                <span v-if="loading" class="auth-btn__spinner"></span>
                {{ loading ? labels.pleaseWait : labels.login }}
            </button>

            <nav class="auth-links-stack" aria-label="auth navigation">
                <a :href="routes.passwordRequest" class="auth-links-stack__link">{{ labels.forgotPassword }}</a>
                <a :href="routes.register" class="auth-links-stack__link">{{ labels.dontHaveAccount }}</a>
            </nav>
        </form>
    </AuthShell>
</template>

<script setup>
import axios from 'axios';
import { reactive, ref, computed } from 'vue';
import AuthShell from './AuthShell.vue';
import { isValidIranianMobile, normalizeIranianMobile, sanitizePhoneInput } from '../utils/iranianPhone.js';

const props = defineProps({
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
    csrfToken: { type: String, required: true },
    logoUrl: { type: String, required: true },
    direction: { type: String, default: 'ltr' },
    serverErrors: { type: Object, default: () => ({}) },
    old: { type: Object, default: () => ({}) },
});

const loading = ref(false);
const serverError = ref(false);
const isPasswordVisible = ref(false);

const form = reactive({
    phone: props.old.phone || '',
    password: '',
    remember: props.old.remember !== undefined ? !!props.old.remember : true,
});

const errors = reactive({ phone: '', password: '' });

const passwordType = computed(() => (isPasswordVisible.value ? 'text' : 'password'));
const passwordIcon = computed(() => (isPasswordVisible.value ? 'fa fa-eye-slash' : 'fa fa-eye'));

const togglePassword = () => (isPasswordVisible.value = !isPasswordVisible.value);

const clearError = (field) => {
    errors[field] = '';
    serverError.value = false;
};

const onPhoneInput = () => {
    clearError('phone');
    form.phone = sanitizePhoneInput(form.phone);
};

const submitLogin = async () => {
    errors.phone = '';
    errors.password = '';
    serverError.value = false;

    if (!form.phone.trim()) {
        errors.phone = props.labels.phoneRequired;
        return;
    }
    if (!isValidIranianMobile(form.phone)) {
        errors.phone = props.labels.phoneInvalid;
        return;
    }
    if (!form.password) {
        errors.password = props.labels.passwordRequired;
        return;
    }

    loading.value = true;
    try {
        const res = await axios.post(
            props.routes.login,
            {
                phone: normalizeIranianMobile(form.phone) || form.phone,
                password: form.password,
                remember: form.remember ? 1 : 0,
            },
            {
                headers: {
                    'X-CSRF-TOKEN': props.csrfToken,
                    Accept: 'application/json',
                },
            }
        );
        window.location.href = res.data.redirect || props.routes.home || '/';
    } catch (err) {
        if (err.response?.status === 422 && err.response.data.errors) {
            const se = err.response.data.errors;
            if (se.phone) errors.phone = se.phone[0];
            if (se.password) errors.password = se.password[0];
        } else {
            serverError.value = true;
        }
    } finally {
        loading.value = false;
    }
};

if (props.serverErrors.phone) errors.phone = props.serverErrors.phone[0] || '';
if (props.serverErrors.password) errors.password = props.serverErrors.password[0] || '';
</script>
