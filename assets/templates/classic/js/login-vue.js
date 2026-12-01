const { createApp } = Vue;

createApp({
    data() {
        return {
            form: {
                phone: document.querySelector('input[name="phone"]')?.value || '',
                password: '',
                remember: true,
            },
            errors: {},
            serverError: false,
            isPasswordVisible: false,
        };
    },
    computed: {
        passwordType() {
            return this.isPasswordVisible ? 'text' : 'password';
        },
        passwordIcon() {
            return this.isPasswordVisible ? 'fa fa-eye-slash' : 'fa fa-eye';
        },
    },
    methods: {
        togglePassword() {
            this.isPasswordVisible = !this.isPasswordVisible;
        },
        clearError(field) {
            if (this.errors[field]) {
                this.errors[field] = null;
            }
            this.serverError = false;
        },
        submitForm(event) {
            this.errors = {};
            this.serverError = false;

            if (!this.form.phone) {
                this.errors.phone = 'Phone number is required';
            }
            if (!this.form.password) {
                this.errors.password = 'Password is required';
            }

            if (Object.keys(this.errors).length) {
                return;
            }

            event.target.submit();
        },
    },
}).mount('#login-app');
