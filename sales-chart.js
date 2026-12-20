(function () {
  const canvas = document.getElementById('sales-chart');
  const dataElement = document.getElementById('sales-chart-data');
  if (!canvas || !dataElement) return;

  if (typeof Chart === 'undefined') {
    canvas.parentElement.textContent = 'Grafiku nuk u ngarkua. Kontrolloni lidhjen me internetin.';
    return;
  }

  let data;
  try {
    data = JSON.parse(dataElement.textContent);
  } catch (error) {
    console.error('Sales chart data could not be read.', error);
    canvas.parentElement.textContent = 'Të dhënat e grafikut nuk mund të lexohen.';
    return;
  }

  new Chart(canvas, {
    data: {
      labels: data.labels,
      datasets: [
        {
          type: 'bar',
          label: 'Shitje të pranuara',
          data: data.sales,
          yAxisID: 'sales',
          backgroundColor: 'rgba(23, 107, 91, .78)',
          hoverBackgroundColor: '#105247',
          borderRadius: 7,
          maxBarThickness: 25
        },
        {
          type: 'line',
          label: 'Vlera e ofertave (€)',
          data: data.values,
          yAxisID: 'value',
          borderColor: '#e58b62',
          backgroundColor: 'rgba(229, 139, 98, .13)',
          pointBackgroundColor: '#e58b62',
          pointBorderColor: '#fff',
          pointBorderWidth: 2,
          pointRadius: 4,
          tension: .35
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      interaction: { mode: 'index', intersect: false },
      plugins: {
        legend: {
          position: 'bottom',
          labels: { usePointStyle: true, boxWidth: 8, padding: 18, color: '#48635d' }
        },
        tooltip: {
          callbacks: {
            label: function (context) {
              const value = Number(context.raw || 0);
              return context.dataset.yAxisID === 'value'
                ? `${context.dataset.label}: € ${value.toLocaleString('sq-AL')}`
                : `${context.dataset.label}: ${value}`;
            }
          }
        }
      },
      scales: {
        x: {
          grid: { display: false },
          ticks: { color: '#71817a', maxRotation: 0, autoSkip: true }
        },
        sales: {
          beginAtZero: true,
          suggestedMax: 1,
          ticks: { precision: 0, color: '#71817a' },
          title: { display: true, text: 'Numri i shitjeve', color: '#48635d' },
          grid: { color: 'rgba(226, 233, 227, .8)' }
        },
        value: {
          beginAtZero: true,
          position: 'right',
          ticks: {
            color: '#b86541',
            callback: function (value) {
              return `€ ${Number(value).toLocaleString('sq-AL')}`;
            }
          },
          title: { display: true, text: 'Vlera (€)', color: '#b86541' },
          grid: { drawOnChartArea: false }
        }
      }
    }
  });
})();
