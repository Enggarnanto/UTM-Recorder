(function () {
  'use strict';
  function setupCharts() {
    document.querySelectorAll('.utr-report-chart').forEach(function (chart) {
      var svg = chart.querySelector('.utr-report-svg');
      var container = svg && svg.parentElement;
      if (!container) return;
      var positions = [];
      svg.querySelectorAll('[x], [x1], [x2], [cx], polyline').forEach(function (element) {
        ['x', 'x1', 'x2', 'cx', 'points'].forEach(function (attribute) {
          if (element.hasAttribute(attribute)) positions.push({element: element, attribute: attribute, value: element.getAttribute(attribute)});
        });
      });
      function resize() {
        var count = svg.querySelectorAll('[data-chart-series="organic"] circle').length;
        var width = Math.max(480, container.clientWidth, count * 28 + 90);
        function mapX(value) { return value < 50 ? value : 50 + (value - 50) * (width - 75) / 885; }
        svg.setAttribute('viewBox', '0 0 ' + width + ' 310');
        svg.style.width = width + 'px';
        positions.forEach(function (position) {
          var value = position.attribute === 'points' ? position.value.split(' ').map(function (point) {
            var pair = point.split(','); return mapX(Number(pair[0])) + ',' + pair[1];
          }).join(' ') : mapX(Number(position.value));
          position.element.setAttribute(position.attribute, value);
        });
      }
      resize();
      if (window.ResizeObserver) new window.ResizeObserver(resize).observe(container);
      else window.addEventListener('resize', resize);
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', setupCharts);
  else setupCharts();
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
