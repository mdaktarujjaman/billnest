(function () {
    var canvas = document.getElementById('billnest-sales-chart');

    if (!canvas || typeof Chart === 'undefined') {
        return;
    }

    var data;

    try {
        data = JSON.parse(canvas.getAttribute('data-points') || '{}');
    } catch (e) {
        return;
    }

    if (!data.labels || !data.values) {
        return;
    }

    new Chart(canvas, {
        type: 'line',
        data: {
            labels: data.labels,
            datasets: [
                {
                    label: data.label || 'Sales',
                    data: data.values,
                    borderColor: '#2271b1',
                    backgroundColor: 'rgba(34, 113, 177, 0.12)',
                    fill: true,
                    tension: 0.25,
                    pointRadius: 2,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
            },
            scales: {
                y: { beginAtZero: true },
            },
        },
    });
})();