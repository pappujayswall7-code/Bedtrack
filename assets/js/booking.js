document.addEventListener('DOMContentLoaded', () => {
  setupPatientToggle();
  setupCategoryAvailabilityHint();
});

function setupPatientToggle() {
  const radios = document.querySelectorAll('input[name="booking_for"]');
  const patientNameInput = document.getElementById('patientNameInput');
  if (!patientNameInput) return;

  const selfName = patientNameInput.getAttribute('data-self-name') || '';

  const syncPatientName = () => {
    const selected = document.querySelector('input[name="booking_for"]:checked');
    if (!selected) return;

    if (selected.value === 'self') {
      patientNameInput.value = selfName;
      patientNameInput.readOnly = true;
    } else {
      patientNameInput.readOnly = false;
      if (patientNameInput.value === selfName) {
        patientNameInput.value = '';
      }
    }
  };

  radios.forEach((radio) => radio.addEventListener('change', syncPatientName));
  if (radios.length > 0) {
    syncPatientName();
  }
}

function setupCategoryAvailabilityHint() {
  const categorySelect = document.getElementById('categorySelect');
  const availabilityHint = document.getElementById('categoryAvailHint');
  if (!categorySelect || !availabilityHint) return;

  const updateHint = () => {
    const selected = categorySelect.options[categorySelect.selectedIndex];
    const avail = selected ? selected.getAttribute('data-avail') : null;
    if (avail !== null) {
      availabilityHint.textContent = `${avail} bed(s) currently available in this category`;
    } else {
      availabilityHint.textContent = '';
    }
  };

  categorySelect.addEventListener('change', updateHint);
  updateHint();
}
