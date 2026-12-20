</main>
<footer class="border-top py-4 mt-5 text-center"><div class="container">RealEstate <span class="mx-2">·</span> prona të mira, vendime të sigurta <span class="mx-2">·</span> &copy; <?= date('Y') ?></div></footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if (!empty($showSalesChart)): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="/assets/js/sales-chart.js?v=1"></script>
<?php endif; ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="/assets/js/maps.js?v=1"></script>
</body>
</html>
