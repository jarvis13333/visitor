      </main>
    </div>
  </div>
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
  <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
  <script>
    // Dark mode: body data-theme, localStorage
    (function() {
      var root = document.documentElement;
      var stored = localStorage.getItem('vms_theme');
      if (stored === 'dark') {
        root.setAttribute('data-theme', 'dark');
        var icon = document.getElementById('themeIcon');
        if (icon) icon.textContent = '☀️';
      }
      var btn = document.getElementById('themeToggle');
      if (btn) btn.addEventListener('click', function() {
        var isDark = root.getAttribute('data-theme') === 'dark';
        if (isDark) {
          root.removeAttribute('data-theme');
          localStorage.setItem('vms_theme', 'light');
          document.getElementById('themeIcon').textContent = '🌙';
        } else {
          root.setAttribute('data-theme', 'dark');
          localStorage.setItem('vms_theme', 'dark');
          document.getElementById('themeIcon').textContent = '☀️';
        }
      });
    })();
  </script>
</body>
</html>
