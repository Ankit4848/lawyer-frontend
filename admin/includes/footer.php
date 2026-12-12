<?php $js_ver = filemtime(__DIR__ . '/../assets/admin.js'); ?>
<?php if (empty($auth_layout)): ?>
    </main>
  </div>
<?php else: ?>
  </main>
<?php endif; ?>
  <?php echo isset($admin_scripts) ? $admin_scripts : ''; ?>
  <script src="assets/admin.js?v=<?php echo $js_ver; ?>"></script>
<?php if (empty($auth_layout)): ?>
  <script src="assets/admin-live.js?v=<?php echo filemtime(__DIR__ . '/../assets/admin-live.js'); ?>"></script>
<?php endif; ?>
</body>

</html>
