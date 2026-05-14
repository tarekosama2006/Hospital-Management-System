/**
 * Hospital Management System - Main JavaScript
 */

/* ============================================================
   THEME (Dark Mode)
   ============================================================ */
(function initTheme() {
  const saved = localStorage.getItem('hms_theme') || 'light';
  document.documentElement.setAttribute('data-theme', saved);
})();

function toggleTheme() {
  const current = document.documentElement.getAttribute('data-theme');
  const next    = current === 'dark' ? 'light' : 'dark';
  document.documentElement.setAttribute('data-theme', next);
  localStorage.setItem('hms_theme', next);
  const icon = document.getElementById('themeIcon');
  if (icon) icon.className = next === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
}

/* ============================================================
   SIDEBAR TOGGLE
   ============================================================ */
function toggleSidebar() {
  const sidebar = document.getElementById('sidebar');
  const overlay = document.getElementById('sidebarOverlay');
  sidebar.classList.toggle('open');
  if (overlay) overlay.classList.toggle('show');
}

/* ============================================================
   REAL-TIME CLOCK
   ============================================================ */
function startClock() {
  const el = document.getElementById('realtimeClock');
  if (!el) return;
  function tick() {
    const now = new Date();
    const h = String(now.getHours()).padStart(2, '0');
    const m = String(now.getMinutes()).padStart(2, '0');
    const s = String(now.getSeconds()).padStart(2, '0');
    const days = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
    el.textContent = `${days[now.getDay()]} ${h}:${m}:${s}`;
  }
  tick();
  setInterval(tick, 1000);
}

/* ============================================================
   TOAST NOTIFICATIONS
   ============================================================ */
const Toast = {
  container: null,
  init() {
    if (!this.container) {
      this.container = document.createElement('div');
      this.container.className = 'toast-container';
      document.body.appendChild(this.container);
    }
  },
  show(type, title, message = '', duration = 4000) {
    this.init();
    const icons = { success: 'fa-check-circle', error: 'fa-times-circle', warning: 'fa-exclamation-triangle', info: 'fa-info-circle' };
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `
      <i class="fas ${icons[type] || icons.info} toast-icon"></i>
      <div class="toast-text">
        <strong>${title}</strong>
        ${message ? `<span>${message}</span>` : ''}
      </div>
      <button class="toast-dismiss" onclick="Toast.dismiss(this.parentElement)"><i class="fas fa-times"></i></button>
    `;
    this.container.appendChild(toast);
    if (duration > 0) {
      setTimeout(() => this.dismiss(toast), duration);
    }
  },
  dismiss(toast) {
    if (!toast) return;
    toast.classList.add('hiding');
    setTimeout(() => toast.remove(), 300);
  },
  success(title, msg)  { this.show('success', title, msg); },
  error(title, msg)    { this.show('error',   title, msg); },
  warning(title, msg)  { this.show('warning', title, msg); },
  info(title, msg)     { this.show('info',    title, msg); },
};

/* ============================================================
   MODAL SYSTEM
   ============================================================ */
const Modal = {
  open(id) {
    const el = document.getElementById(id);
    if (el) {
      el.classList.add('show');
      document.body.style.overflow = 'hidden';
    }
  },
  close(id) {
    const el = document.getElementById(id);
    if (el) {
      el.classList.remove('show');
      document.body.style.overflow = '';
    }
  },
  closeAll() {
    document.querySelectorAll('.modal-overlay.show').forEach(m => {
      m.classList.remove('show');
    });
    document.body.style.overflow = '';
  }
};

// Close modal on overlay click
document.addEventListener('click', function(e) {
  if (e.target.classList.contains('modal-overlay')) {
    Modal.closeAll();
  }
});

// Close modal on Escape
document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') Modal.closeAll();
});

/* ============================================================
   LOADING OVERLAY
   ============================================================ */
const Loader = {
  show() {
    const el = document.getElementById('loadingOverlay');
    if (el) el.classList.add('show');
  },
  hide() {
    const el = document.getElementById('loadingOverlay');
    if (el) el.classList.remove('show');
  }
};

/* ============================================================
   AJAX HELPER
   ============================================================ */
const Ajax = {
  request(url, data = {}, method = 'POST') {
    const formData = new FormData();
    Object.keys(data).forEach(k => formData.append(k, data[k]));
    return fetch(url, {
      method,
      body: method === 'POST' ? formData : undefined,
      credentials: 'same-origin'
    }).then(r => r.json());
  },
  post(url, data = {}) { return this.request(url, data, 'POST'); },
  get(url, params = {}) {
    const qs = new URLSearchParams(params).toString();
    return fetch(url + (qs ? '?' + qs : ''), { credentials: 'same-origin' }).then(r => r.json());
  }
};

/* ============================================================
   CONFIRM DIALOG
   ============================================================ */
function confirmAction(message, callback) {
  const overlay = document.getElementById('confirmModal');
  const msgEl   = document.getElementById('confirmMessage');
  const okBtn   = document.getElementById('confirmOk');
  if (!overlay) { if (confirm(message)) callback(); return; }
  if (msgEl) msgEl.textContent = message;
  Modal.open('confirmModal');
  const handler = function() {
    Modal.close('confirmModal');
    okBtn.removeEventListener('click', handler);
    callback();
  };
  okBtn.addEventListener('click', handler);
}

/* ============================================================
   DROPDOWN TOGGLE
   ============================================================ */
document.addEventListener('click', function(e) {
  const trigger = e.target.closest('[data-dropdown]');
  if (trigger) {
    e.stopPropagation();
    const targetId = trigger.getAttribute('data-dropdown');
    const menu     = document.getElementById(targetId);
    if (!menu) return;
    document.querySelectorAll('.dropdown-menu.show').forEach(m => {
      if (m !== menu) m.classList.remove('show');
    });
    menu.classList.toggle('show');
    return;
  }
  // Close all dropdowns on outside click
  document.querySelectorAll('.dropdown-menu.show').forEach(m => m.classList.remove('show'));
});

/* ============================================================
   IMAGE PREVIEW
   ============================================================ */
function previewImage(input, previewId) {
  const preview = document.getElementById(previewId);
  if (!preview || !input.files || !input.files[0]) return;
  const reader = new FileReader();
  reader.onload = e => { preview.src = e.target.result; };
  reader.readAsDataURL(input.files[0]);
}

/* ============================================================
   TABLE SEARCH (client-side)
   ============================================================ */
function initTableSearch(inputId, tableId) {
  const input = document.getElementById(inputId);
  const table = document.getElementById(tableId);
  if (!input || !table) return;
  input.addEventListener('input', function() {
    const q = this.value.toLowerCase().trim();
    Array.from(table.tBodies[0]?.rows || []).forEach(row => {
      const text = row.textContent.toLowerCase();
      row.style.display = q === '' || text.includes(q) ? '' : 'none';
    });
    updatePaginationInfo(tableId);
  });
}

/* ============================================================
   PAGINATION (client-side)
   ============================================================ */
function initPagination(tableId, perPage = 10) {
  const table = document.getElementById(tableId);
  if (!table) return;
  let currentPage = 1;

  function getVisibleRows() {
    return Array.from(table.tBodies[0]?.rows || []).filter(r => r.style.display !== 'none');
  }

  function render() {
    const rows  = getVisibleRows();
    const total = rows.length;
    const pages = Math.ceil(total / perPage) || 1;
    currentPage = Math.min(currentPage, pages);
    const start = (currentPage - 1) * perPage;
    const end   = start + perPage;
    rows.forEach((row, i) => {
      row.style.display = (i >= start && i < end) ? '' : 'none';
    });
    // Update info
    const infoEl = document.querySelector(`[data-table-info="${tableId}"]`);
    if (infoEl) {
      const showing = Math.min(end, total) - start;
      infoEl.textContent = `Showing ${start + 1}–${Math.min(end, total)} of ${total} entries`;
    }
    // Render page buttons
    const btnWrap = document.querySelector(`[data-table-pages="${tableId}"]`);
    if (!btnWrap) return;
    btnWrap.innerHTML = '';
    // Prev
    const prev = btn('<i class="fas fa-chevron-left"></i>');
    if (currentPage === 1) prev.disabled = true;
    prev.addEventListener('click', () => { currentPage--; render(); });
    btnWrap.appendChild(prev);
    // Pages
    for (let p = 1; p <= pages; p++) {
      if (pages > 7 && p > 2 && p < pages - 1 && Math.abs(p - currentPage) > 1) {
        if (p === 3 || p === pages - 2) {
          const dots = document.createElement('span');
          dots.className = 'page-btn';
          dots.textContent = '…';
          dots.style.pointerEvents = 'none';
          btnWrap.appendChild(dots);
        }
        continue;
      }
      const b = btn(p);
      if (p === currentPage) b.classList.add('active');
      b.addEventListener('click', () => { currentPage = p; render(); });
      btnWrap.appendChild(b);
    }
    // Next
    const next = btn('<i class="fas fa-chevron-right"></i>');
    if (currentPage === pages) next.disabled = true;
    next.addEventListener('click', () => { currentPage++; render(); });
    btnWrap.appendChild(next);
  }

  function btn(content) {
    const b = document.createElement('button');
    b.className = 'page-btn';
    b.innerHTML = content;
    return b;
  }

  render();
  // Re-render after search
  const searchInput = document.querySelector(`[data-table-search="${tableId}"]`);
  if (searchInput) {
    searchInput.addEventListener('input', () => { currentPage = 1; render(); });
  }
  return { render };
}

function updatePaginationInfo(tableId) { /* handled by initPagination */ }

/* ============================================================
   FORM VALIDATION
   ============================================================ */
function validateForm(formId) {
  const form = document.getElementById(formId);
  if (!form) return false;
  let valid = true;
  form.querySelectorAll('[required]').forEach(field => {
    const err = field.parentElement.querySelector('.form-error');
    if (!field.value.trim()) {
      field.classList.add('is-invalid');
      if (err) { err.style.display = 'block'; }
      valid = false;
    } else {
      field.classList.remove('is-invalid');
      if (err) { err.style.display = 'none'; }
    }
  });
  return valid;
}

/* ============================================================
   INIT
   ============================================================ */
document.addEventListener('DOMContentLoaded', function() {
  startClock();

  // Set theme icon
  const theme = localStorage.getItem('hms_theme') || 'light';
  const icon  = document.getElementById('themeIcon');
  if (icon) icon.className = theme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';

  // Active nav link
  const path = window.location.pathname;
  document.querySelectorAll('.nav-item').forEach(link => {
    const href = link.getAttribute('href') || '';
    if (href && path.includes(href.replace(/^.*\//, '').replace('.php', ''))) {
      link.classList.add('active');
    }
  });
});
