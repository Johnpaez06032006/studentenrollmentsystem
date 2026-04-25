document.addEventListener('DOMContentLoaded', function () {

  //Sidebar Toggle (mobile)
  const hamburger = document.querySelector('.hamburger');
  const sidebar   = document.querySelector('.sidebar');
  const overlay   = document.querySelector('.sidebar-overlay');

  if (hamburger && sidebar) {
    hamburger.addEventListener('click', function () {
      sidebar.classList.toggle('open');
      if (overlay) overlay.classList.toggle('active');
    });
  }
  if (overlay) {
    overlay.addEventListener('click', function () {
      sidebar.classList.remove('open');
      overlay.classList.remove('active');
    });
  }

  //Active nav link
  const currentPage = window.location.pathname.split('/').pop();
  document.querySelectorAll('.nav-link').forEach(link => {
    const href = link.getAttribute('href');
    if (href && href.includes(currentPage) && currentPage !== '') {
      link.classList.add('active');
    }
  });

  //Delete confirmation modal
  window.confirmDelete = function (url, name) {
    const modal = document.getElementById('deleteModal');
    if (!modal) return;
    document.getElementById('deleteItemName').textContent = name || 'this record';
    document.getElementById('deleteConfirmBtn').onclick = function () {
      window.location.href = url;
    };
    modal.classList.add('active');
  };

  window.closeModal = function () {
    document.querySelectorAll('.modal-overlay').forEach(m => m.classList.remove('active'));
  };

  document.querySelectorAll('.modal-overlay').forEach(function (m) {
    m.addEventListener('click', function (e) {
      if (e.target === m) closeModal();
    });
  });

  //Auto-dismiss alerts
  setTimeout(function () {
    document.querySelectorAll('.alert').forEach(function (a) {
      a.style.transition = 'opacity 0.5s';
      a.style.opacity = '0';
      setTimeout(() => a.remove(), 500);
    });
  }, 4000);

  //Search filter for tables
  const searchInput = document.getElementById('tableSearch');
  if (searchInput) {
    searchInput.addEventListener('input', function () {
      const val = this.value.toLowerCase();
      document.querySelectorAll('tbody tr').forEach(function (row) {
        row.style.display = row.textContent.toLowerCase().includes(val) ? '' : 'none';
      });
    });
  }

  //Subject checkbox counter
  const checkboxes = document.querySelectorAll('.subject-checkbox input[type="checkbox"]');
  const counter    = document.getElementById('subjectCounter');
  if (checkboxes.length && counter) {
    function updateCounter() {
      const checked = document.querySelectorAll('.subject-checkbox input:checked').length;
      counter.textContent = checked + ' subject(s) selected';
    }
    checkboxes.forEach(cb => cb.addEventListener('change', updateCounter));
    updateCounter();
  }

  //Form validation
  document.querySelectorAll('form[data-validate]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      let valid = true;
      form.querySelectorAll('[required]').forEach(function (field) {
        if (!field.value.trim()) {
          field.style.borderColor = 'var(--danger)';
          valid = false;
        } else {
          field.style.borderColor = '';
        }
      });
      if (!valid) {
        e.preventDefault();
        const existing = form.querySelector('.alert-danger.form-error');
        if (!existing) {
          const err = document.createElement('div');
          err.className = 'alert alert-danger form-error';
          err.textContent = 'Please fill in all required fields.';
          form.prepend(err);
        }
      }
    });
  });
});
