document.addEventListener('DOMContentLoaded', () => {
    const passwordInput = document.getElementById('password');
    const togglePassword = document.getElementById('togglePassword');
    const logo = document.getElementById('logoHome');

    // Show / hide password
    if (togglePassword && passwordInput) {
        togglePassword.addEventListener('click', () => {
            const type =
                passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);

            // 👁️ when hidden, 🙈 when shown (you can style differently if you like)
            togglePassword.textContent = type === 'password' ? '👁️' : '🙈';
        });
    }

    // Click MANiS logo → back to initial palm authentication page
    if (logo) {
        logo.addEventListener('click', () => {
            window.location.href = '1.userLogin.php';
        });
    }
});
