<?php $assets = !empty($is_admin) ? '../' : ''; ?>
</div><!-- /.main-content -->

<footer style="border-top:1px solid var(--border);padding:2rem 1.5rem;text-align:center;color:var(--text-muted);font-size:.85rem;margin-top:3rem">
  &copy; <?= date('Y') ?> <?= SITE_NAME ?> &bull; AI Cloud Services Catalogue
</footer>

<script src="<?= $assets ?>js/main.js"></script>
</body>
</html>
