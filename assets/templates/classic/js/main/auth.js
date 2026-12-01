const passwordField = document.getElementById("Rpassword")

const handleMouseMove = event => {
    if (!document.querySelector("#password:is(:focus)") && !document.querySelector("#password:is(:user-invalid)")) {
        const eyes = document.getElementsByClassName('eye')

        for (let eye of eyes) {
            const x = eye.getBoundingClientRect().left + 10;
            const y = eye.getBoundingClientRect().top + 10;
            const rad = Math.atan2(event.pageX - x, event.pageY - y);
            const rot = (rad * (180 / Math.PI) * -1) + 180;

            eye.style.transform = `rotate(${rot}deg)`;
        }
    }
}

const handleFocusPassword = event => {
    const face = document.getElementById('face')
    if (face) face.style.transform = 'translateX(30px)'
    const eyes = document.getElementsByClassName('eye')

    for (let eye of eyes) {
        eye.style.transform = `rotate(100deg)`;
    }
}

const handleFocusOutPassword = event => {
    const face = document.getElementById('face')
    if (face) face.style.transform = 'translateX(0)'
    const ball = document.getElementById('ball')
    if (ball) ball.classList.toggle('sad')
    if (!event.target.checkValidity()) {
        const eyes = document.getElementsByClassName('eye')

        for (let eye of eyes) {
            eye.style.transform = `rotate(215deg)`;
        }
    }
}

document.addEventListener("mousemove", event => handleMouseMove(event))

if (passwordField) {
    passwordField.addEventListener('focus', event => handleFocusPassword(event))
    passwordField.addEventListener('focusout', event => handleFocusOutPassword(event))
}

const submitBtn = document.getElementById('submit-btn')
if (submitBtn) {
    submitBtn.addEventListener("mouseover", () => document.getElementById('ball')?.classList.toggle('look_at'))
    submitBtn.addEventListener("mouseout", () => document.getElementById('ball')?.classList.toggle('look_at'))
}

const togglePasswordButton = document.getElementById('togglePassword')
if (togglePasswordButton && passwordField) {
    togglePasswordButton.addEventListener('click', function () {
        const type = passwordField.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordField.setAttribute('type', type);

        const icon = this.querySelector('i');
        if (type === 'password') {
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        } else {
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        }
    });
}
