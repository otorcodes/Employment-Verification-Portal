<?php
/**
 * includes/admin_footer.php
 *
 * Closes the markup opened by admin_header.php. Included at the bottom
 * of every admin page.
 */
?>
  </div>
</div>

<script>
  function toggleTheme() {
    var isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    if (isDark) {
      document.documentElement.removeAttribute('data-theme');
      localStorage.setItem('evp_theme', 'light');
    } else {
      document.documentElement.setAttribute('data-theme', 'dark');
      localStorage.setItem('evp_theme', 'dark');
    }
    updateThemeLabel();
  }

  function updateThemeLabel() {
    var isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    document.getElementById('themeLabel').textContent = isDark ? 'Light mode' : 'Dark mode';
    document.getElementById('themeIcon').innerHTML = isDark ? '&#9728;' : '&#9789;';
  }

  updateThemeLabel();
</script>

</body>
</html>
