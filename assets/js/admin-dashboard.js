(function () {
  'use strict';

  var palette = getComputedStyle(document.documentElement);
  function color(token) {
    return palette.getPropertyValue(token).trim();
  }
  var chartColors = ['--chart-1', '--chart-2', '--chart-3', '--chart-4', '--chart-5', '--chart-6'].map(color);
  var charts = document.querySelectorAll('script[data-chart-data]');

  function showChartFallback(frame) {
    var skeleton = frame.querySelector('.chart-skeleton');
    var canvas = frame.querySelector('canvas');
    var fallback = frame.querySelector('.chart-fallback');
    if (skeleton) skeleton.hidden = true;
    if (canvas) canvas.hidden = true;
    if (fallback) fallback.hidden = false;
  }

  function createChart(node) {
    var data;
    var canvas = document.getElementById(node.getAttribute('data-chart-data'));
    var frame = canvas && canvas.closest('[data-chart-frame]');
    try {
      data = JSON.parse(node.textContent);
    } catch (error) {
      if (frame) showChartFallback(frame);
      return;
    }

    if (!canvas || !frame || !window.Chart) {
      if (frame) showChartFallback(frame);
      return;
    }

    window.Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";
    window.Chart.defaults.color = color('--text-secondary');
    var type = data.type === 'horizontalBar' ? 'bar' : data.type;
    var context = canvas.getContext('2d');
    var fill = context.createLinearGradient(0, 0, 0, canvas.clientHeight || 260);
    fill.addColorStop(0, color('--chart-fill-top'));
    fill.addColorStop(1, color('--chart-fill-bottom'));
    var dataset = {
      label: data.type === 'line' ? 'Visits' : (data.type === 'doughnut' ? 'Appointments' : 'Patients'),
      data: data.values,
      borderWidth: 2,
      borderRadius: type === 'bar' ? 7 : 0,
      borderColor: color('--chart-1'),
      backgroundColor: type === 'line' ? fill : chartColors.slice(0, data.values.length),
    };

    if (type === 'line') {
      dataset.fill = true;
      dataset.tension = 0.38;
      dataset.pointRadius = 3;
      dataset.pointHoverRadius = 5;
      dataset.pointBackgroundColor = color('--chart-1');
    }
    if (type === 'doughnut') {
      dataset.borderWidth = 3;
      dataset.borderColor = color('--chart-donut-border');
      dataset.hoverOffset = 5;
    }

    var options = {
      responsive: true,
      maintainAspectRatio: false,
      animation: { duration: 450 },
      interaction: { intersect: false, mode: 'index' },
      plugins: {
        legend: {
          display: type === 'doughnut',
          position: 'bottom',
          labels: { usePointStyle: true, pointStyle: 'circle', padding: 14, color: color('--text-secondary'), boxWidth: 8, font: { size: 10 } },
        },
        tooltip: {
          backgroundColor: color('--chart-tooltip-bg'),
          titleColor: color('--text-primary'),
          bodyColor: color('--text-secondary'),
          padding: 10,
          cornerRadius: 9,
          displayColors: type === 'doughnut',
        },
      },
    };

    if (type !== 'doughnut') {
      if (data.type === 'horizontalBar') {
        options.indexAxis = 'y';
        options.scales = {
          x: {
            beginAtZero: true,
            grid: { color: color('--line') },
            border: { display: false },
            ticks: { color: color('--text-secondary'), font: { size: 10 }, precision: 0 },
          },
          y: {
            grid: { display: false },
            border: { display: false },
            ticks: { color: color('--text-secondary'), font: { size: 10 } },
          },
        };
      } else {
        options.scales = {
          x: {
            grid: { display: false },
            border: { display: false },
            ticks: { color: color('--text-secondary'), font: { size: 10 }, maxRotation: 0 },
          },
          y: {
            beginAtZero: true,
            grid: { color: color('--line') },
            border: { display: false },
            ticks: { color: color('--text-secondary'), font: { size: 10 }, precision: 0 },
          },
        };
      }
    }

    try {
      new window.Chart(canvas, { type: type, data: { labels: data.labels, datasets: [dataset] }, options: options });
      var skeleton = frame.querySelector('.chart-skeleton');
      if (skeleton) skeleton.hidden = true;
    } catch (error) {
      showChartFallback(frame);
    }
  }

  charts.forEach(createChart);

  function setupTable(table) {
    var tableId = table.getAttribute('data-dashboard-table');
    var body = table.tBodies[0];
    var pagination = document.querySelector('[data-table-pagination="' + tableId + '"]');
    if (!body) return;

    var rows = Array.prototype.slice.call(body.querySelectorAll('[data-table-row]'));
    var noResults = body.querySelector('.table-no-results');
    var pageSize = Math.max(1, parseInt(table.getAttribute('data-page-size'), 10) || 5);
    var page = 0;
    var query = '';
    var sortKey = '';
    var sortDirection = 1;
    var filteredRows = rows.slice();

    function sortValue(row, key) {
      var cell = row.querySelector('[data-sort-' + key + ']');
      return cell ? cell.getAttribute('data-sort-' + key) || '' : '';
    }

    function update() {
      filteredRows = rows.filter(function (row) {
        return (row.getAttribute('data-search-text') || '').toLocaleLowerCase().indexOf(query) !== -1;
      });

      if (sortKey) {
        filteredRows.sort(function (a, b) {
          var left = sortValue(a, sortKey);
          var right = sortValue(b, sortKey);
          var leftNumber = Number(left);
          var rightNumber = Number(right);
          var comparison = left !== '' && right !== '' && !Number.isNaN(leftNumber) && !Number.isNaN(rightNumber)
            ? leftNumber - rightNumber
            : left.localeCompare(right, undefined, { numeric: true, sensitivity: 'base' });
          return comparison * sortDirection;
        });
      }

      var pageCount = Math.max(1, Math.ceil(filteredRows.length / pageSize));
      page = Math.min(page, pageCount - 1);
      rows.forEach(function (row) { row.hidden = true; });
      filteredRows.slice(page * pageSize, (page + 1) * pageSize).forEach(function (row) {
        row.hidden = false;
        body.appendChild(row);
      });

      if (noResults) noResults.hidden = filteredRows.length !== 0;
      if (pagination) {
        var start = filteredRows.length ? page * pageSize + 1 : 0;
        var end = Math.min((page + 1) * pageSize, filteredRows.length);
        pagination.querySelector('[aria-live]').textContent = start + '–' + end + ' of ' + filteredRows.length;
        pagination.querySelector('[data-page-prev]').disabled = page === 0;
        pagination.querySelector('[data-page-next]').disabled = page >= pageCount - 1;
      }
    }

    var search = document.querySelector('[data-table-search="' + tableId + '"]');
    if (search) {
      search.addEventListener('input', function () {
        query = search.value.trim().toLocaleLowerCase();
        page = 0;
        update();
      });
    }

    table.querySelectorAll('[data-sort]').forEach(function (button) {
      button.setAttribute('aria-sort', 'none');
      button.addEventListener('click', function () {
        var key = button.getAttribute('data-sort');
        if (sortKey === key) {
          sortDirection *= -1;
        } else {
          sortKey = key;
          sortDirection = key === 'date' ? -1 : 1;
        }
        table.querySelectorAll('[data-sort]').forEach(function (other) {
          other.setAttribute('aria-sort', other === button ? (sortDirection > 0 ? 'ascending' : 'descending') : 'none');
        });
        page = 0;
        update();
      });
    });

    if (pagination) {
      pagination.querySelector('[data-page-prev]').addEventListener('click', function () {
        page = Math.max(0, page - 1);
        update();
      });
      pagination.querySelector('[data-page-next]').addEventListener('click', function () {
        page += 1;
        update();
      });
    }

    update();
  }

  document.querySelectorAll('[data-dashboard-table]').forEach(setupTable);
})();
