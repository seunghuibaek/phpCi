  </main>
</div>
<script>window.MGR = { csrf: <?= json_encode($csrf) ?>, base: <?= json_encode(mgr_url()) ?> };</script>
<script src="<?= asset('assets/js/manager.js') ?>"></script>
</body>
</html>
