const downloadChartCanvas = document.querySelector(".dashboard-chart");

if (downloadChartCanvas) {
    if (typeof Chart === "undefined") {
        throw new Error("Chart.js is required to render the admin dashboard chart.");
    }

    const labels = JSON.parse(downloadChartCanvas.dataset.labels);
    const downloads = JSON.parse(downloadChartCanvas.dataset.values).map(Number);

    new Chart(downloadChartCanvas, {
        type: "bar",
        data: {
            labels,
            datasets: [{
                label: "Téléchargements",
                data: downloads,
                backgroundColor: "rgba(50, 185, 145, 0.62)",
                hoverBackgroundColor: "rgba(96, 214, 178, 0.9)",
                borderColor: "#32b991",
                borderWidth: 1,
                borderRadius: 5,
                maxBarThickness: 38
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: (context) => `${context.parsed.y} téléchargement(s)`
                    }
                }
            },
            scales: {
                x: {
                    grid: {
                        display: false
                    },
                    ticks: {
                        color: "#91a8b2",
                        maxTicksLimit: 10
                    },
                    border: {
                        color: "rgba(154, 173, 184, 0.2)"
                    }
                },
                y: {
                    beginAtZero: true,
                    grid: {
                        color: "rgba(154, 173, 184, 0.12)"
                    },
                    ticks: {
                        color: "#91a8b2",
                        precision: 0
                    },
                    border: {
                        display: false
                    }
                }
            }
        }
    });
}
