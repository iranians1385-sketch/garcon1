<template>
    <AuthShell
        :routes="routes"
        :labels="labels"
        :logo-url="logoUrl"
        :logo-alt="labels.logoAlt"
        :direction="direction"
        :current-step="displayStep"
        :total-steps="3"
        :show-progress="currentStep <= 3"
        variant="minimal"
        :show-back="currentStep < 4"
        :back-href="currentStep === 1 ? routes.home : ''"
        @back="handleTopbarBack"
    >
        <template #title>{{ stepTitle }}</template>

        <!-- Step 1: username + phone -->
        <template v-if="currentStep === 1">
            <form @submit.prevent="submitStep1" class="auth-form">
                <div class="auth-field">
                    <label class="auth-label" for="register-username">{{ labels.username }}</label>
                    <input
                        id="register-username"
                        type="text"
                        class="auth-input"
                        v-model="form.username"
                        autocomplete="username"
                        @input="clearError('username')"
                    />
                    <span v-if="errors.username" class="auth-error">{{ errors.username }}</span>
                </div>

                <div class="auth-field">
                    <label class="auth-label" for="register-phone">{{ labels.phoneNumber }}</label>
                    <input
                        id="register-phone"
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

                <button type="submit" class="auth-btn" :disabled="loading">
                    <span v-if="loading" class="auth-btn__spinner"></span>
                    {{ loading ? labels.pleaseWait : labels.continue }}
                </button>

                <nav class="auth-links-stack" aria-label="auth navigation">
                    <a :href="routes.login" class="auth-links-stack__link">{{ labels.haveAccount }}</a>
                </nav>
            </form>
        </template>

        <!-- Step 2: password + confirm -->
        <template v-if="currentStep === 2">
            <form @submit.prevent="submitStep2" class="auth-form">
                <div class="auth-field">
                    <label class="auth-label" for="register-password">{{ labels.password }}</label>
                    <div class="auth-password">
                        <input
                            id="register-password"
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
                    <label class="auth-label" for="register-password-confirm">{{ labels.passwordConfirm }}</label>
                    <div class="auth-password">
                        <input
                            id="register-password-confirm"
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

                <button type="submit" class="auth-btn" :disabled="loading">
                    <span v-if="loading" class="auth-btn__spinner"></span>
                    {{ loading ? labels.pleaseWait : labels.continue }}
                </button>
            </form>
        </template>

        <!-- Step 3: OTP -->
        <template v-if="currentStep === 3">
            <form @submit.prevent="submitOtp" class="auth-form">
                <div class="auth-field">
                    <label class="auth-label" for="register-otp">{{ labels.otpLabel }}</label>
                    <input
                        id="register-otp"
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
                    <span v-if="devOtp" class="auth-dev-otp">{{ labels.devOtp }}: {{ devOtp }}</span>
                </div>

                <button type="submit" class="auth-btn" :disabled="loading">
                    <span v-if="loading" class="auth-btn__spinner"></span>
                    {{ loading ? labels.pleaseWait : labels.verify }}
                </button>
            </form>

            <button type="button" class="auth-link-btn" @click="resendOtp" :disabled="resendCooldown > 0 || loading">
                {{ resendCooldown > 0 ? labels.resendIn.replace(':seconds', resendCooldown) : labels.resendOtp }}
            </button>
        </template>

        <!-- Step 4: success -->
        <template v-if="currentStep === 4">
            <div class="auth-success">
                <div class="auth-success__icon">✓</div>
                <p class="auth-success__text">{{ labels.step4Title }}</p>
                <a :href="redirectUrl" class="auth-btn">{{ labels.goToDashboard }}</a>
            </div>
        </template>
    </AuthShell>
</template>

<script setup>
import axios from 'axios';
import { reactive, ref, computed, watch, nextTick } from 'vue';
import AuthShell from './AuthShell.vue';
import { isValidIranianMobile, normalizeIranianMobile, sanitizePhoneInput } from '../utils/iranianPhone.js';
import { useOtpAutofill } from '../utils/otpAutofill.js';

const props = defineProps({
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
    csrfToken: { type: String, required: true },
    logoUrl: { type: String, required: true },
    direction: { type: String, default: 'ltr' },
});

const currentStep = ref(1);
const loading = ref(false);
const devOtp = ref('');
const redirectUrl = ref('');
const resendCooldown = ref(0);
const otpInputRef = ref(null);
let resendTimer = null;
let autoSubmittingOtp = false;

const form = reactive({
    username: '',
    phone: '',
    password: '',
    password_confirmation: '',
    otp_code: '',
});

const errors = reactive({
    username: '',
    phone: '',
    password: '',
    password_confirmation: '',
    otp_code: '',
});

const isPasswordVisible = ref(false);
const isConfirmPasswordVisible = ref(false);

const displayStep = computed(() => Math.min(currentStep.value, 3));
const isOtpStep = computed(() => currentStep.value === 3);

const stepTitle = computed(() => {
    if (currentStep.value === 1) return props.labels.title;
    if (currentStep.value === 2) return props.labels.step2Title;
    if (currentStep.value === 3) return props.labels.step3Title;
    return props.labels.step4Title;
});

const passwordType = computed(() => (isPasswordVisible.value ? 'text' : 'password'));
const confirmPasswordType = computed(() => (isConfirmPasswordVisible.value ? 'text' : 'password'));
const passwordIcon = computed(() => (isPasswordVisible.value ? 'fa fa-eye-slash' : 'fa fa-eye'));
const confirmPasswordIcon = computed(() => (isConfirmPasswordVisible.value ? 'fa fa-eye-slash' : 'fa fa-eye'));

const axiosConfig = () => ({
    headers: {
        'X-CSRF-TOKEN': props.csrfToken,
        Accept: 'application/json',
    },
});

const clearError = (field) => {
    errors[field] = '';
};

const onPhoneInput = () => {
    clearError('phone');
    form.phone = sanitizePhoneInput(form.phone);
};

const validatePhone = () => {
    if (!form.phone.trim()) {
        errors.phone = props.labels.phoneRequired;
        return false;
    }
    if (!isValidIranianMobile(form.phone)) {
        errors.phone = props.labels.phoneInvalid;
        return false;
    }
    return true;
};

const togglePassword = () => (isPasswordVisible.value = !isPasswordVisible.value);
const toggleConfirmPassword = () => (isConfirmPasswordVisible.value = !isConfirmPasswordVisible.value);

const goBack = (step) => {
    currentStep.value = step;
};

const handleTopbarBack = () => {
    if (currentStep.value === 2) goBack(1);
    else if (currentStep.value === 3) goBack(2);
};

const applyValidationErrors = (data) => {
    if (!data.errors) return;
    Object.keys(data.errors).forEach((key) => {
        if (key in errors) {
            errors[key] = data.errors[key][0];
        }
    });
};

const startResendCooldown = () => {
    resendCooldown.value = 60;
    clearInterval(resendTimer);
    resendTimer = setInterval(() => {
        resendCooldown.value -= 1;
        if (resendCooldown.value <= 0) {
            clearInterval(resendTimer);
        }
    }, 1000);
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
        void submitOtp().finally(() => {
            autoSubmittingOtp = false;
        });
    }
});

watch(isOtpStep, (active) => {
    if (active) {
        void focusOtpInput();
    }
});

const submitStep1 = async () => {
    errors.username = '';
    errors.phone = '';

    if (!form.username.trim()) errors.username = props.labels.usernameRequired;
    if (!validatePhone()) return;
    if (errors.username) return;

    const normalizedPhone = normalizeIranianMobile(form.phone);
    loading.value = true;
    try {
        await axios.post(
            props.routes.step1,
            { username: form.username, phone: normalizedPhone },
            axiosConfig()
        );
        form.phone = normalizedPhone;
        currentStep.value = 2;
    } catch (err) {
        if (err.response?.status === 422) {
            applyValidationErrors(err.response.data);
        } else {
            alert(err.response?.data?.message || props.labels.genericError);
        }
    } finally {
        loading.value = false;
    }
};

const submitStep2 = async () => {
    errors.password = '';
    errors.password_confirmation = '';

    if (!form.password) errors.password = props.labels.passwordRequired;
    if (!form.password_confirmation) errors.password_confirmation = props.labels.passwordConfirmRequired;
    if (form.password && form.password_confirmation && form.password !== form.password_confirmation) {
        errors.password_confirmation = props.labels.passwordMismatch;
    }
    if (errors.password || errors.password_confirmation) return;

    loading.value = true;
    try {
        const res = await axios.post(
            props.routes.step2,
            {
                password: form.password,
                password_confirmation: form.password_confirmation,
            },
            axiosConfig()
        );
        if (res.data.dev_otp) devOtp.value = res.data.dev_otp;
        currentStep.value = 3;
        startResendCooldown();
    } catch (err) {
        if (err.response?.status === 422) {
            applyValidationErrors(err.response.data);
        } else {
            alert(err.response?.data?.message || props.labels.genericError);
        }
    } finally {
        loading.value = false;
    }
};

const submitOtp = async () => {
    errors.otp_code = '';
    if (form.otp_code.length !== 6) {
        errors.otp_code = props.labels.otpRequired;
        return;
    }

    loading.value = true;
    try {
        const res = await axios.post(
            props.routes.verifyOtp,
            { otp_code: form.otp_code },
            axiosConfig()
        );
        redirectUrl.value = res.data.redirect || props.routes.home || '/';
        currentStep.value = 4;
        setTimeout(() => {
            window.location.href = redirectUrl.value;
        }, 2500);
    } catch (err) {
        if (err.response?.status === 422) {
            applyValidationErrors(err.response.data);
        } else {
            alert(err.response?.data?.message || props.labels.genericError);
        }
    } finally {
        loading.value = false;
    }
};

const resendOtp = async () => {
    if (resendCooldown.value > 0) return;
    loading.value = true;
    try {
        const res = await axios.post(props.routes.resendOtp, {}, axiosConfig());
        if (res.data.dev_otp) devOtp.value = res.data.dev_otp;
        startResendCooldown();
    } catch (err) {
        alert(err.response?.data?.message || props.labels.genericError);
    } finally {
        loading.value = false;
    }
};
</script>
