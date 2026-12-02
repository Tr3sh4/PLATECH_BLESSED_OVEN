// Login Attempts & Lockout
let loginAttempts = 0;
let lockCount = 0;
const maxAttempts = 3;
const maxLockouts = 3;
const lockDurations = [0.5, 1];

const loginBtn = document.querySelector('button[type="submit"]');
const loginPassword = document.getElementById('login-password');

// Disable Login button after too many failed attempts
function disableLogin(durationMinutes) {
    loginBtn.disabled = true;
    loginBtn.style.backgroundColor = 'gray';
    alert(`Too many failed attempts. Try again in ${durationMinutes} minute(s).`);

    setTimeout(() => {
        loginBtn.disabled = false;
        loginBtn.style.backgroundColor = '';
        loginAttempts = 0;
    }, durationMinutes * 60 * 1000);
}

// Login functionality
document.querySelector('form').addEventListener('submit', function (e) {
    e.preventDefault();

    const username = document.getElementById('login-username').value;
    const password = loginPassword.value;

    if (loginBtn.disabled) {
        alert('Login is temporarily disabled. Please wait.');
        return;
    }

    if (username === 'admin' && password === 'admin123') {
        alert('Login successful!');
        lockCount = 0;
        loginAttempts = 0;
        window.location.href = 'AdminDashboard.php';
    } else {
        loginAttempts++;

        // Reset password field
        loginPassword.type = 'password';
        loginPassword.value = '';

        if (loginAttempts >= maxAttempts) {
            lockCount++;
            loginAttempts = 0; // Reset current cycle attempts

            if (lockCount >= maxLockouts) {
                loginBtn.disabled = true;
                loginBtn.style.backgroundColor = 'gray';
                alert('Your account is permanently locked. Please contact admin.');
                return;
            }

            const lockTime = lockDurations[lockCount - 1] || 10;
            disableLogin(lockTime);
        } else {
            alert(`Incorrect username or password. Attempts left: ${maxAttempts - loginAttempts}`);
        }
    }
});
