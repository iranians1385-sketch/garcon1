<template>
    <AuthShell
        :routes="routes"
        :labels="labels"
        :logo-url="logoUrl"
        :logo-alt="labels.logoAlt"
        :direction="direction"
        :current-step="currentStep"
        :total-steps="3"
        :show-progress="true"
        variant="minimal"
        :back-href="backHref"
    >
        <template #title>{{ pageTitle }}</template>

        <div v-if="statusMessage" class="auth-status auth-status--success">{{ statusMessage }}</div>

        <form @submit.prevent="submit" class="auth-form">
            <!-- Step 1: phone -->
            <template v-if="step === 'request'">
                <div class="auth-field">
                    <label class="auth-label" for="reset-phone">{{ labels.phoneNumber }}</label>
                    <input
                        id="reset-phone"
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
            </template>

            <!-- Step 2: OTP -->
            <template v-if="step === 'otp'">
                <div v-if="phone" class="auth-status auth-status--info">
                    <strong>{{ labels.phoneNumber }}:</strong> {{ phone }}
                </div>

                <div class="auth-field">
                    <label class="auth-label" for="reset-otp">{{ labels.otpLabel }}</label>
                    <input
                        id="reset-otp"
                        ref="otpInputRef"
                        type="text"
                        class="auth-input auth-input--otp"
                        v-model="form.otp_code"
                        :placeholder="labels.otpPlaceholder"
                        maxlength="6"
                        inputmode="numeric"
                        pattern="[0-9]*"
                        autocomplete="one-time-code"
                        @input="onOtpInput"
                    />
                    <p class="auth-field-hint">{{ labels.otpHint }}</p>
                    <span v-if="errors.otp_code" class="auth-error">{{ errors.otp_code }}</span>
                </div>
            </template>

            <!-- Step 3: new password -->
            <template v-if="step === 'reset'">
                <div v-if="phone" class="auth-status auth-status--info">
                    <strong>{{ labels.phoneNumber }}:</strong> {{ phone }}
                </div>

                <div class="auth-field">
                    <label class="auth-label" for="reset-password">{{ labels.password }}</label>
                    <div class="auth-password">
                        <input
                            id="reset-password"
                            :type="passwordType"
                            class="auth-input"
                            v-model="form.password"
                            autocomplete="new-password"
                            @input="clearError('password')"
                        />
                        <button type="button" class="auth-password__toggle" @click="togglePassword" :aria-label="labels.togglePassword">
                            <i :class="passwordIcon"></i>
                        </button>
                    </div>
                    <span v-if="errors.password" class="auth-error">{{ errors.password }}</span>
                </div>

                <div class="auth-field">
                    <label class="auth-label" for="reset-password-confirm">{{ labels.passwordConfirm }}</label>
                    <div class="auth-password">
                        <input
                            id="reset-password-confirm"
                            :type="confirmPasswordType"
                            class="auth-input"
                            v-model="form.password_confirmation"
                            autocomplete="new-password"
                            @input="clearError('password_confirmation')"
                        />
                        <button type="button" class="auth-password__toggle" @click="toggleConfirmPassword" :aria-label="labels.togglePassword">
                            <i :class="confirmPasswordIcon"></i>
                        </button>
                    </div>
                    <span v-if="errors.password_confirmation" class="auth-error">{{ errors.password_confirmation }}</span>
                </div>
            </template>

            <div v-if="captchaHtml" class="auth-captcha" v-html="captchaHtml"></div>
            <span v-if="errors['g-recaptcha-response']" class="auth-error">{{ errors['g-recaptcha-response'] }}</span>

            <button type="submit" class="auth-btn" :disabled="loading">
                <span v-if="loading" class="auth-btn__spinner"></span>
                {{ loading ? labels.pleaseWait : submitLabel }}
            </button>


        </form>
    </AuthShell>
</template>

<script setup>
import axios from 'axios';
import { reactive, ref, computed, onMounted, nextTick, watch } from 'vue';
import AuthShell from './AuthShell.vue';
import { isValidIranianMobile, normalizeIranianMobile, sanitizePhoneInput } from '../utils/iranianPhone.js';
import { useOtpAutofill } from '../utils/otpAutofill.js';

const props = defineProps({
    step: { type: String, required: true },
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
    csrfToken: { type: String, required: true },
    logoUrl: { type: String, required: true },
    direction: { type: String, default: 'ltr' },
    phone: { type: String, default: '' },
    statusMessage: { type: String, default: '' },
    captchaHtml: { type: String, default: '' },
    old: { type: Object, default: () => ({}) },
    serverErrors: { type: Object, default: () => ({}) },
});

const loading = ref(false);
const isPasswordVisible = ref(false);
const isConfirmPasswordVisible = ref(false);
const otpInputRef = ref(null);
let autoSubmittingOtp = false;

const form = reactive({
    phone: props.old.phone || '',
    otp_code: '',
    password: '',
    password_confirmation: '',
});

const errors = reactive({
    phone: '',
    otp_code: '',
    password: '',
    password_confirmation: '',
    'g-recaptcha-response': '',
});

const currentStep = computed(() => {
    if (props.step === 'request') return 1;
    if (props.step === 'otp') return 2;
    return 3;
});

const isOtpStep = computed(() => props.step === 'otp');

const pageTitle = computed(() => {
    if (props.step === 'request') return props.labels.title;
    if (props.step === 'otp') return props.labels.otpTitle;
    return props.labels.resetTitle;
});

const submitLabel = computed(() => {
    if (props.step === 'request') return props.labels.reset;
    if (props.step === 'otp') return props.labels.verify;
    return props.labels.reset;
});

const backHref = computed(() => {
    if (props.step === 'request') return props.routes.login;
    if (props.step === 'otp') return props.routes.request;
    return props.routes.login;
});

const passwordType = computed(() => (isPasswordVisible.value ? 'text' : 'password'));
const confirmPasswordType = computed(() => (isConfirmPasswordVisible.value ? 'text' : 'password'));
const passwordIcon = computed(() => (isPasswordVisible.value ? 'fa fa-eye-slash' : 'fa fa-eye'));
const confirmPasswordIcon = computed(() => (isConfirmPasswordVisible.value ? 'fa fa-eye-slash' : 'fa fa-eye'));

const togglePassword = () => (isPasswordVisible.value = !isPasswordVisible.value);
const toggleConfirmPassword = () => (isConfirmPasswordVisible.value = !isConfirmPasswordVisible.value);

const clearError = (field) => {
    errors[field] = '';
};

const onPhoneInput = () => {
    clearError('phone');
    form.phone = sanitizePhoneInput(form.phone);
};

const onOtpInput = () => {
    clearError('otp_code');
    form.otp_code = form.otp_code.replace(/\D/g, '').slice(0, 6);
};

const focusOtpInput = async () => {
    await nextTick();
    const el = otpInputRef.value;
    if (el && typeof el.focus === 'function') {
        el.focus();
    }
};

useOtpAutofill(isOtpStep, (code) => {
    form.otp_code = code;
    if (code.length === 6 && !loading.value && !autoSubmittingOtp) {
        autoSubmittingOtp = true;
        void submit().finally(() => {
            autoSubmittingOtp = false;
        });
    }
});

watch(isOtpStep, (active) => {
    if (active) {
        void focusOtpInput();
    }
}, { immediate: true });

const getCaptchaToken = () => {
    const input = document.querySelector('textarea[name="g-recaptcha-response"]');
    if (input?.value) return input.value;
    if (typeof window.grecaptcha !== 'undefined') {
        try {
            return window.grecaptcha.getResponse() || '';
        } catch {
            return '';
        }
    }
    return '';
};

const applyValidationErrors = (data) => {
    if (!data.errors) return;
    Object.keys(data.errors).forEach((key) => {
        if (key in errors) {
            errors[key] = data.errors[key][0];
        }
    });
};

const axiosConfig = () => ({
    headers: {
        'X-CSRF-TOKEN': props.csrfToken,
        Accept: 'application/json',
    },
});

const submit = async () => {
    Object.keys(errors).forEach((key) => {
        errors[key] = '';
    });

    loading.value = true;
    try {
        if (props.step === 'request') {
            if (!form.phone.trim()) {
                errors.phone = props.labels.phoneRequired;
                return;
            }
            if (!isValidIranianMobile(form.phone)) {
                errors.phone = props.labels.phoneInvalid;
                return;
            }

            const res = await axios.post(
                props.routes.email,
                {
                    phone: normalizeIranianMobile(form.phone) || form.phone,
                    'g-recaptcha-response': getCaptchaToken(),
                },
                axiosConfig()
            );
            if (!res.data?.redirect) {
                throw new Error('invalid_response');
            }
            window.location.href = res.data.redirect;
            return;
        }

        if (props.step === 'otp') {
            if (form.otp_code.length !== 6) {
                errors.otp_code = props.labels.otpRequired;
                return;
            }

            const res = await axios.post(
                props.routes.verifyOtp,
                {
                    otp_code: form.otp_code,
                    'g-recaptcha-response': getCaptchaToken(),
                },
                axiosConfig()
            );
            if (!res.data?.redirect) {
                throw new Error('invalid_response');
            }
            window.location.href = res.data.redirect;
            return;
        }

        if (!form.password) {
            errors.password = props.labels.passwordRequired;
            return;
        }
        if (!form.password_confirmation) {
            errors.password_confirmation = props.labels.passwordConfirmRequired;
            return;
        }
        if (form.password !== form.password_confirmation) {
            errors.password_confirmation = props.labels.passwordMismatch;
            return;
        }

        const res = await axios.post(
            props.routes.update,
            {
                phone: props.phone,
                password: form.password,
                password_confirmation: form.password_confirmation,
                'g-recaptcha-response': getCaptchaToken(),
            },
            axiosConfig()
        );
        if (!res.data?.redirect) {
            throw new Error('invalid_response');
        }
        window.location.href = res.data.redirect;
    } catch (err) {
        if (err.response?.status === 422 && err.response.data.errors) {
            applyValidationErrors(err.response.data);
        } else {
            alert(err.response?.data?.message || props.labels.genericError);
        }
    } finally {
        loading.value = false;
    }
};

if (props.serverErrors.phone) errors.phone = props.serverErrors.phone[0] || '';
if (props.serverErrors.otp_code) errors.otp_code = props.serverErrors.otp_code[0] || '';
if (props.serverErrors.password) errors.password = props.serverErrors.password[0] || '';
if (props.serverErrors['g-recaptcha-response']) {
    errors['g-recaptcha-response'] = props.serverErrors['g-recaptcha-response'][0] || '';
}

onMounted(async () => {
    if (!props.captchaHtml) return;
    await nextTick();
    const widget = document.querySelector('.auth-captcha .g-recaptcha');
    if (!widget || typeof window.grecaptcha === 'undefined') return;
    if (widget.querySelector('iframe')) return;
    try {
        window.grecaptcha.render(widget);
    } catch {
        // Widget may already be rendered by the captcha script.
    }
});
</script>
