// Password validation for register form
document.addEventListener('DOMContentLoaded', function() {
    const registerForm = document.querySelector('form[action="register.php"]');
    if (registerForm) {
        registerForm.addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            let message = '';

            if (password.length < 8) {// password should not be less than 8 characters
                message = "Password must be at least 8 characters long.";
            } else if (!/[A-Z]/.test(password)) {// at least one uppercase letter
                message = "Password must contain at least one uppercase letter.";
            } else if (!/[a-z]/.test(password)) {// at least one lowercase letter
                message = "Password must contain at least one lowercase letter.";
            } else if (!/[0-9]/.test(password)) {//should have atleast a number
                message = "Password must contain at least one number.";
            } else if (password !== confirmPassword) {//password and confirm password should be the same
                message = "Passwords do not match.";
            }

            if (message) {
                alert(message);
                e.preventDefault();
            }
        });
    }
});