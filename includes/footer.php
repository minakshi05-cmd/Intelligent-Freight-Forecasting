        </main>
        <footer class="fp-footer">
            FreightPro &copy; <?= date('Y') ?> &middot; Intelligent Freight Forecasting &amp; Cargo Procurement. Commercial fixtures should be verified with accredited shipbrokers.
        </footer>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php foreach (($extraScripts ?? []) as $src): ?>
<script src="<?= h($src) ?>"></script>
<?php endforeach; ?>
<script src="assets/js/app.js"></script>
<?php foreach (($pageScripts ?? []) as $src): ?>
<script src="<?= h($src) ?>"></script>
<?php endforeach; ?>
</body>
</html>
