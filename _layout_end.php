  </main>
</div>
<script>
window.NEXO_ADMIN = {
  csrf: <?= json_encode(app_csrf(), JSON_UNESCAPED_UNICODE) ?>,
  apiBase: <?= json_encode((function(){
  $script = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
  $base = rtrim(dirname($script), '/'); // parent of /admin
  if ($base === '' || $base === '.') $base = '';
  return $base . '/api/index.php?action=';
})(), JSON_UNESCAPED_UNICODE) ?>
};
</script>
<script src="js/admin.js"></script>
</body>
</html>
