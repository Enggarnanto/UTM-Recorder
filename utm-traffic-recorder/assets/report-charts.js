(function () {
  'use strict';
  document.addEventListener('change', function (event) {
    var input = event.target;
    if (!input.matches || !input.matches('.utr-chart-toggle')) return;
    var chart = input.closest('.utr-report-chart');
    if (!chart) return;
    var selected = {};
    chart.querySelectorAll('.utr-chart-toggle').forEach(function (toggle) {
      selected[toggle.dataset.metric] = toggle.checked;
    });
    chart.querySelectorAll('[data-chart-series]').forEach(function (series) {
      var visible = !!selected[series.dataset.chartSeries];
      series.style.display = visible ? '' : 'none';
      series.setAttribute('aria-hidden', visible ? 'false' : 'true');
    });
    chart.querySelector('.utr-chart-selection-empty').hidden = Object.keys(selected).some(function (key) { return selected[key]; });
  });
}());
