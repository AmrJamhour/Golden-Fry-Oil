const API_BASE_URL = 'http://localhost:5500'; // عدّل حسب مسار backend

// Toggle between login and signup forms
    function toggleForms() {
      const loginForm = document.getElementById('loginForm');
      const signupForm = document.getElementById('signupForm');
      if (loginForm.style.display === "none") {
        loginForm.style.display = "block";
        signupForm.style.display = "none";
      } else {
        loginForm.style.display = "none";
        signupForm.style.display = "block";
      }
      
      // Clear error messages when switching forms
      const errorMessages = document.querySelectorAll('.error-message');
      errorMessages.forEach(msg => msg.style.display = 'none');
    }

// Toggle password visibility
    function togglePassword(id) {
      const input = document.getElementById(id);
      if (input.type === "password") {
        input.type = "text";
      } else {
        input.type = "password";
      }
    }
// Login function
async function handleLogin() {
  const username = document.querySelector('#loginForm input[name="username"]').value;
  const password = document.querySelector('#loginPassword').value;

  showLoading();

  if (!username || !password) {
    showMessage('Please enter both username and password', 'error');
    hideLoading();
    return;
  }

  try {
    const response = await fetch(`${API_BASE_URL}/login.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams({ username, password })
    });

    const result = await response.json();

    if (!response.ok || result.error) {
      showMessage(result.error || 'Login failed', 'error');
    } else {
      showMessage('Login successful!', 'success');
      localStorage.setItem('token', result.token); // Optional: store JWT
      setTimeout(() => {
        const role = result.user?.role || '';
        if (role === 'customer') {
          window.location.href = 'customer_dashboard.html';
        } else if (role === 'sales_rep') {
          window.location.href = 'sales_dashboard.html';
        } else {
          window.location.href = 'dashboard.html';
        }
      }, 1500);
    }
  } catch (error) {
    console.error(error);
    showMessage('Network error', 'error');
  }

  hideLoading();
}

// Signup function
async function handleSignup() {
  const formData = {
    username: document.querySelector('#signupForm input[name="username"]').value,
    email: document.querySelector('#signupForm input[name="email"]').value,
    phone: document.querySelector('#signupForm input[name="phone"]').value,
    territory: document.querySelector('#signupForm input[name="territory"]').value,
    password: document.querySelector('#signupPassword').value,
    confirmPassword: document.querySelector('#confirmPassword').value,
    role: document.querySelector('#signupForm select').value
  };

  showLoading();

  if (Object.values(formData).some(x => !x)) {
    showMessage('Please fill all fields', 'error');
    hideLoading();
    return;
  }

  if (formData.password !== formData.confirmPassword) {
    showMessage('Passwords do not match', 'error');
    hideLoading();
    return;
  }

  try {
    const response = await fetch(`${API_BASE_URL}/signup.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams(formData)
    });

    const result = await response.json();

    if (!response.ok || result.error) {
      showMessage(result.error || 'Signup failed', 'error');
    } else {
      showMessage('Registration successful!', 'success');
      setTimeout(toggleForms, 1500);
    }
  } catch (error) {
    console.error(error);
    showMessage('Network error', 'error');
  }

  hideLoading();
}

// Show loading spinner
function showLoading() {
  document.getElementById('loadingIndicator').style.display = 'flex';
}

// Hide loading spinner
function hideLoading() {
  document.getElementById('loadingIndicator').style.display = 'none';
}

// Show feedback message
function showMessage(text, type) {
  const messageDiv = document.createElement('div');
  messageDiv.className = `${type}-message`;
  messageDiv.textContent = text;

  const form = type === 'error' ?
    document.querySelector('#loginForm') :
    document.querySelector('#signupForm');

  const oldMessage = form.querySelector('.error-message, .success-message');
  if (oldMessage) oldMessage.remove();

  form.insertBefore(messageDiv, form.firstChild);
}

// Attach event listeners
document.querySelector('#loginForm button').addEventListener('click', handleLogin);
document.querySelector('#signupForm button').addEventListener('click', handleSignup);

