<?php if (isLoggedIn()): ?>
        </div><!-- End container-fluid -->
    </div><!-- End content -->
<?php else: ?>
    </div><!-- End container -->
<?php endif; ?>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- Chart.js (for dashboard) -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<!-- Custom JS -->
<script src="<?= BASE_URL ?>assets/js/app.js"></script>

<?php if (isset($pageScripts)): ?>
<?= $pageScripts ?>
<?php endif; ?>

</body>
</html>
