document.addEventListener('DOMContentLoaded', function () {
  // Mobile sidebar toggle
  var toggleBtn = document.getElementById('sidebarToggle');
  var sidebar = document.querySelector('.sidebar');
  if (toggleBtn && sidebar) {
    toggleBtn.addEventListener('click', function () {
      sidebar.classList.toggle('show');
    });
    document.addEventListener('click', function (e) {
      if (window.innerWidth <= 991 && sidebar.classList.contains('show')
          && !sidebar.contains(e.target) && e.target !== toggleBtn) {
        sidebar.classList.remove('show');
      }
    });
  }

  // Confirm before any destructive action (links/buttons with data-confirm)
  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('click', function (e) {
      var msg = el.getAttribute('data-confirm') || 'Are you sure?';
      if (!confirm(msg)) {
        e.preventDefault();
        e.stopPropagation();
      }
    });
  });

  // Auto-dismiss alerts after 5s
  document.querySelectorAll('.alert').forEach(function (alertEl) {
    setTimeout(function () {
      if (window.bootstrap) {
        var instance = bootstrap.Alert.getOrCreateInstance(alertEl);
        instance.close();
      } else {
        alertEl.style.display = 'none';
      }
    }, 5000);
  });

  // Simple client-side table search (elements with data-table-search="#tableId")
  document.querySelectorAll('[data-table-search]').forEach(function (input) {
    var tableSel = input.getAttribute('data-table-search');
    var table = document.querySelector(tableSel);
    if (!table) return;
    input.addEventListener('keyup', function () {
      var term = input.value.toLowerCase();
      table.querySelectorAll('tbody tr').forEach(function (row) {
        row.style.display = row.textContent.toLowerCase().indexOf(term) > -1 ? '' : 'none';
      });
    });
  });

  // Bootstrap form validation
  document.querySelectorAll('.needs-validation').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (!form.checkValidity()) {
        event.preventDefault();
        event.stopPropagation();
      }
      form.classList.add('was-validated');
    });
  });
});
