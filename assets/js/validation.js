// Client-side form validation (mirrored server-side in PHP)

const PHONE_FIELDS = 'input[name="phone"], input[name="contact"], input[name="emergency"]';
const DATE_FIELDS = 'input[type="date"], input[name="booking_date"]';
const LETTERS_ONLY = /^[a-zA-Z\s\-]+$/;
const EMAIL_FORMAT = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
const BLOCKED_EMAIL_DOMAINS = [
  'example.com', 'example.org', 'example.net', 'test.com', 'localhost',
  'mailinator.com', 'tempmail.com', 'yopmail.com', 'guerrillamail.com',
  '10minutemail.com', 'trashmail.com',
];
const MAX_FILE_BYTES = 5 * 1024 * 1024;

document.addEventListener('DOMContentLoaded', () => {
  setupPasswordToggles();
  setupDateFields();
  setupEmailFields();
  setupPhoneFields();
  setupCategoryNameField();
  setupFileFields();
  setupSubmitCheck();
});

// Local YYYY-MM-DD (avoids UTC offset shifting early mornings to yesterday)
function today() {
  const now = new Date();
  const y = now.getFullYear();
  const m = String(now.getMonth() + 1).padStart(2, '0');
  const d = String(now.getDate()).padStart(2, '0');
  return `${y}-${m}-${d}`;
}

function errorParent(input) {
  const wrapper = input.closest('.password-field-wrapper');
  return wrapper ? wrapper.parentNode : input.parentNode;
}

function showFieldError(input, message) {
  clearFieldError(input);
  input.classList.add('border-red-500');
  input.style.borderColor = '#ba1a1a';

  const error = document.createElement('div');
  error.className = 'field-validation-error';
  error.textContent = message;
  errorParent(input).appendChild(error);
}

function clearFieldError(input) {
  input.classList.remove('border-red-500');
  input.style.borderColor = '';

  const error = errorParent(input).querySelector('.field-validation-error');
  if (error) error.remove();
}

function setupPasswordToggles() {
  document.querySelectorAll('input[type="password"], input[name="password"], input[name="new_password"]').forEach((input) => {
    let wrapper = input.closest('.password-field-wrapper');
    if (!wrapper) {
      wrapper = document.createElement('div');
      wrapper.className = 'password-field-wrapper';
      input.parentNode.insertBefore(wrapper, input);
      wrapper.appendChild(input);
    }

    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'password-toggle-btn';
    button.setAttribute('aria-label', 'Toggle password visibility');
    button.setAttribute('tabindex', '-1');
    button.textContent = 'Show';
    wrapper.appendChild(button);

    button.addEventListener('click', (e) => {
      e.preventDefault();
      const wasHidden = input.type === 'password';
      input.type = wasHidden ? 'text' : 'password';
      button.textContent = wasHidden ? 'Hide' : 'Show';
    });
  });
}

function setupDateFields() {
  document.querySelectorAll(DATE_FIELDS).forEach((input) => {
    input.setAttribute('min', today());

    input.addEventListener('change', () => {
      if (input.value && input.value < today()) {
        showFieldError(input, 'Booking date cannot be in the past.');
        input.value = today();
      } else {
        clearFieldError(input);
      }
    });
  });
}

function checkEmailValue(value) {
  if (!value) return null;
  if (!EMAIL_FORMAT.test(value)) {
    return 'Please enter a valid email address.';
  }
  if (window.location.pathname.includes('signup') || window.location.pathname.includes('profile')) {
    const domain = value.split('@')[1].toLowerCase();
    if (BLOCKED_EMAIL_DOMAINS.includes(domain) || /\.(test|example|invalid|localhost|local)$/.test(domain)) {
      return 'Please use a real email domain.';
    }
  }
  return null;
}

function setupEmailFields() {
  document.querySelectorAll('input[type="email"]').forEach((input) => {
    input.addEventListener('blur', () => {
      const err = checkEmailValue(input.value.trim());
      if (err) {
        showFieldError(input, err);
      } else {
        clearFieldError(input);
      }
    });
  });
}

function setupPhoneFields() {
  document.querySelectorAll(PHONE_FIELDS).forEach((input) => {
    input.setAttribute('maxlength', '10');

    const check = () => {
      const digits = input.value.trim().replace(/[^0-9]/g, '');
      if (input.value.trim() !== digits) {
        input.value = digits;
      }

      if (digits && digits.length !== 10) {
        showFieldError(input, 'Phone number must be exactly 10 digits.');
      } else {
        clearFieldError(input);
      }

      checkEmergencyNumber();
    };

    input.addEventListener('input', check);
    input.addEventListener('blur', check);
  });
}

function checkEmergencyNumber() {
  const phone = document.querySelector('input[name="phone"]');
  const emergency = document.querySelector('input[name="emergency"]');
  if (!phone || !emergency) return;

  const phoneValue = phone.value.trim();
  const emergencyValue = emergency.value.trim();

  if (phoneValue && emergencyValue && phoneValue === emergencyValue) {
    showFieldError(emergency, 'Emergency contact should be different from your primary phone.');
  }
}

function setupCategoryNameField() {
  if (!/add-bed|edit-bed|manage-beds/.test(window.location.pathname)) return;

  document.querySelectorAll('.main input[name="name"]').forEach((input) => {
    input.setAttribute('pattern', '[A-Za-z\\s\\-]+');
    input.setAttribute('title', 'Category name must contain only letters and spaces.');

    input.addEventListener('input', () => {
      const value = input.value.trim();
      if (value && !LETTERS_ONLY.test(value)) {
        showFieldError(input, 'Category name must contain only letters and spaces (no numbers).');
      } else if (value && value.length < 2) {
        showFieldError(input, 'Category name must be at least 2 characters long.');
      } else {
        clearFieldError(input);
      }
    });
  });
}

function setupFileFields() {
  document.querySelectorAll('input[type="file"]').forEach((input) => {
    input.addEventListener('change', () => {
      const file = input.files[0];
      if (!file) return;

      if (file.size > MAX_FILE_BYTES) {
        const sizeMb = (file.size / (1024 * 1024)).toFixed(1);
        showFieldError(input, `File size is ${sizeMb}MB. Maximum allowed is 5MB.`);
        input.value = '';
        return;
      }

      const accept = input.getAttribute('accept');
      if (accept) {
        const allowed = accept.split(',').map((ext) => ext.trim().toLowerCase().replace('.', ''));
        const fileExt = file.name.split('.').pop().toLowerCase();

        if (!allowed.includes(fileExt)) {
          showFieldError(input, `Invalid file type (.${fileExt}). Allowed: ${accept}`);
          input.value = '';
          return;
        }
      }

      clearFieldError(input);
    });
  });
}

function findFormProblem(form) {
  const emailInput = form.querySelector('input[type="email"]');
  if (emailInput) {
    const err = checkEmailValue(emailInput.value.trim());
    if (err) {
      return { input: emailInput, message: err };
    }
  }

  const dateInput = form.querySelector(DATE_FIELDS);
  if (dateInput && dateInput.value && dateInput.value < today()) {
    return { input: dateInput, message: 'Booking date cannot be in the past.' };
  }

  for (const phoneInput of form.querySelectorAll(PHONE_FIELDS)) {
    const value = phoneInput.value.trim();
    if (value && value.length !== 10) {
      return { input: phoneInput, message: 'Phone number must be exactly 10 digits.' };
    }
  }

  const nameInput = form.querySelector('input[name="name"]');
  const isCategoryForm = form.querySelector('input[name="action"][value="update_details"]')
    || window.location.pathname.includes('add-bed');

  if (nameInput && isCategoryForm) {
    const value = nameInput.value.trim();
    if (!value || !LETTERS_ONLY.test(value)) {
      return { input: nameInput, message: 'Category name must contain only letters and spaces (no numbers).' };
    }
  }

  return null;
}

function setupSubmitCheck() {
  document.querySelectorAll('form').forEach((form) => {
    form.addEventListener('submit', (e) => {
      const problem = findFormProblem(form);
      if (problem) {
        e.preventDefault();
        showFieldError(problem.input, problem.message);
        problem.input.focus();
      }
    });
  });
}
