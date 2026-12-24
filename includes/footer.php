</main>
<footer class="border-top py-4 mt-5 text-center"><div class="container">RealEstate <span class="mx-2">·</span> prona të mira, vendime të sigurta <span class="mx-2">·</span> &copy; <?= date('Y') ?></div></footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
window.pronatI18n = <?= json_encode([
    'mapUnavailable' => localizedText('Harta nuk u ngarkua. Kontrolloni lidhjen me internetin.'),
    'mapLink' => localizedText('Shiko pronën'),
    'locationSelected' => localizedText('Lokacioni u zgjodh: '),
    'chartUnavailable' => localizedText('Grafiku nuk u ngarkua. Kontrolloni lidhjen me internetin.'),
    'chartDataError' => localizedText('Të dhënat e grafikut nuk mund të lexohen.'),
    'acceptedSales' => localizedText('Shitje të pranuara'),
    'offerValue' => localizedText('Vlera e ofertave (€)'),
    'salesCount' => localizedText('Numri i shitjeve'),
    'value' => localizedText('Vlera (€)'),
    'locale' => ['sq' => 'sq-AL', 'en' => 'en-GB', 'de' => 'de-DE', 'it' => 'it-IT'][currentLanguage()],
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
</script>
<?php if (!empty($showSalesChart)): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="/assets/js/sales-chart.js?v=1"></script>
<?php endif; ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="/assets/js/maps.js?v=1"></script>
</body>
</html>
