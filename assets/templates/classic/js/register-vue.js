const { createApp } = Vue;

createApp({
    data() {
        return {
            form: {
                name: window.registerFormDefaults?.name || '',
                username: window.registerFormDefaults?.username || '',
                phone: window.registerFormDefaults?.phone || '',
                email: window.registerFormDefaults?.email || '',
                password: '',
                agree_for_term: window.registerFormDefaults?.agree_for_term || false,
            },
            errors: {},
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
        submitForm(event) {
            this.errors = {};

            if (!this.form.name.trim()) {
                this.errors.name = 'Full name is required';
            }
            if (!this.form.username.trim()) {
                this.errors.username = 'Username is required';
            }
            if (!this.form.phone.trim()) {
                this.errors.phone = 'Phone number is required';
            }
            if (!this.form.email.trim()) {
                this.errors.email = 'Email address is required';
            }
            if (!this.form.password) {
                this.errors.password = 'Password is required';
            }
            if (!this.form.agree_for_term) {
                this.errors.agree_for_term = 'You must agree to the terms';
            }

            if (Object.keys(this.errors).length) {
                return;
            }

            event.target.submit();
        },
    },
}).mount('#register-app');
