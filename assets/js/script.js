(function () {
  'use strict';

  window.BedTrack = window.BedTrack || {};

  function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.appendChild(document.createTextNode(text));
    return div.innerHTML;
  }

  BedTrack.toast = function (message, type = 'success', duration = 4000) {
    let container = document.querySelector('.toast-container');
    if (!container) {
      container = document.createElement('div');
      container.className = 'toast-container';
      document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML =
      `<span>${escapeHtml(message)}</span>` +
      '<button type="button" class="toast-close" aria-label="Close">&times;</button>';
    container.appendChild(toast);

    const closeToast = () => {
      toast.classList.add('toast-hide');
      setTimeout(() => toast.remove(), 260);
    };

    toast.querySelector('.toast-close').addEventListener('click', closeToast);

    let timer = setTimeout(closeToast, duration);
    toast.addEventListener('mouseenter', () => clearTimeout(timer));
    toast.addEventListener('mouseleave', () => { timer = setTimeout(closeToast, 2000); });
  };

  function removeRowWithFade(row) {
    row.classList.add('fade-out');
    setTimeout(() => row.remove(), 300);
  }

  function updateBookingRow(form, data, csrfToken) {
    const row = form.closest('tr');
    if (!row) return;

    if (data.action === 'delete') {
      removeRowWithFade(row);
      return;
    }

    const statusCell = row.querySelector('.status-cell');
    if (statusCell && data.badge) {
      statusCell.innerHTML = data.badge;
    }

    const actionBox = row.querySelector('.status-action-wrapper');
    if (!actionBox) return;

    if (data.action === 'accept') {
      actionBox.innerHTML =
        '<form method="post" class="ajax-form" data-type="booking" style="display:inline;">' +
          `<input type="hidden" name="csrf_token" value="${escapeHtml(csrfToken)}">` +
          `<input type="hidden" name="booking_id" value="${escapeHtml(String(data.booking_id))}">` +
          '<input type="hidden" name="action" value="discharge">' +
          '<button class="btn btn-sm" type="submit" data-confirm="Mark this patient as discharged and free the bed?">Mark discharged</button>' +
        '</form>';
    } else if (data.action === 'reject' || data.action === 'discharge') {
      actionBox.innerHTML = '';
    }
  }

  function setupConfirmPrompts() {
    document.addEventListener('submit', (e) => {
      const form = e.target;
      if (form.classList && form.classList.contains('ajax-form')) return;

      const button = e.submitter || form.querySelector('button[type="submit"]');
      const message = button && button.getAttribute('data-confirm');
      if (message && !confirm(message)) {
        e.preventDefault();
      }
    });
  }

  function setupAjaxForms() {
    document.addEventListener('submit', (e) => {
      const form = e.target.closest('.ajax-form');
      if (!form) return;

      e.preventDefault();

      const button = e.submitter || form.querySelector('button[type="submit"]');
      const confirmMessage = button && button.getAttribute('data-confirm');
      if (confirmMessage && !confirm(confirmMessage)) return;

      const stopLoading = () => {
        if (!button) return;
        button.classList.remove('btn-loading');
        button.disabled = false;
      };
      if (button) {
        button.classList.add('btn-loading');
        button.disabled = true;
      }

      const formData = new FormData(form);
      formData.append('ajax', '1');
      const csrfInput = form.querySelector('input[name="csrf_token"]');
      const csrfToken = csrfInput ? csrfInput.value : '';

      fetch(form.getAttribute('action') || window.location.href, {
        method: 'POST',
        body: formData,
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
      })
        .then((res) => res.json().then((data) => ({ ok: res.ok, data }))
          .catch(() => ({ ok: res.ok, data: { message: 'Unexpected server response' } })))
        .then(({ ok, data }) => {
          if (!ok || !data.success) {
            BedTrack.toast(data.message || 'Action could not be completed.', 'error');
            stopLoading();
            return;
          }

          if (data.message) {
            BedTrack.toast(data.message, data.type || 'success');
          }
          if (form.getAttribute('data-type') === 'booking') {
            updateBookingRow(form, data, csrfToken);
          }
        })
        .catch(() => {
          BedTrack.toast('Network error. Please try again.', 'error');
          stopLoading();
        });
    });
  }

  // Live search on users/hospitals.php via partial HTML swap
  function setupHospitalSearch() {
    const searchForm = document.getElementById('hospital-search-form');
    const results = document.getElementById('hospitals-results-container');
    if (!searchForm || !results) return;

    const queryInput = document.getElementById('hospital-search-query');
    const citySelect = document.getElementById('hospital-search-city');
    let waitTimer = null;

    const search = () => {
      const params = new URLSearchParams();
      const query = queryInput ? queryInput.value.trim() : '';
      const city = citySelect ? citySelect.value : '';
      if (query) params.set('q', query);
      if (city) params.set('city', city);

      const url = window.location.pathname + (params.toString() ? '?' + params.toString() : '');
      history.replaceState(null, '', url);

      results.style.opacity = '0.5';
      results.style.transition = 'opacity 0.2s';

      fetch(url)
        .then((res) => res.text())
        .then((html) => {
          const page = new DOMParser().parseFromString(html, 'text/html');
          const newResults = page.getElementById('hospitals-results-container');
          if (newResults) {
            results.innerHTML = newResults.innerHTML;
          }
          results.style.opacity = '1';
        })
        .catch(() => { results.style.opacity = '1'; });
    };

    searchForm.addEventListener('submit', (e) => {
      e.preventDefault();
      search();
    });

    if (citySelect) {
      citySelect.addEventListener('change', search);
    }

    if (queryInput) {
      queryInput.addEventListener('input', () => {
        clearTimeout(waitTimer);
        waitTimer = setTimeout(search, 300);
      });
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    setupConfirmPrompts();
    setupAjaxForms();
    setupHospitalSearch();
  });
})();
