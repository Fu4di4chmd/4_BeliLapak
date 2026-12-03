<?php

$active_page = 'dashboard';
$page_title = 'Dashboard Admin';

require_once __DIR__ . '/../layouts/header_admin.php';

$summaryData = $summary ?? [
    'total_produk' => 0,
    'stok_habis' => 0,
    'segera_restock' => 0,
    'total_pesanan' => 0,
    'pesanan_dibayar' => 0,
    'total_omzet' => 0
];
$topProducts = $topSelling ?? [];
$alerts = $restockAlerts ?? [];
$stockDist = $stockSummary ?? [
    'habis' => 0,
    'segera_restock' => 0,
    'menipis' => 0,
    'tersedia' => 0
];
$series30 = $salesSeries30 ?? [];
?>

<style>
.report-toolbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 18px;
}
.report-filter-group {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    align-items: center;
}
.report-btn {
    padding: 7px 14px;
    border-radius: 6px;
    border: 1px solid #ddd;
    background: #fff;
    color: #333;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: 0.15s;
}
.report-btn:hover {
    border-color: #e91e63;
    color: #e91e63;
}
.report-btn.active {
    background: #e91e63;
    border-color: #e91e63;
    color: #fff;
}
.report-charts-grid {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 20px;
    margin-bottom: 24px;
}
.chart-box {
    position: relative;
    width: 100%;
    height: 290px;
}
@media (max-width: 960px) {
    .report-charts-grid {
        grid-template-columns: 1fr;
    }
}
@media print {
    .admin-sidebar,
    .admin-header,
    .report-toolbar,
    .dashboard-card-content a {
        display: none !important;
    }
    .admin-main {
        margin-left: 0 !important;
        width: 100% !important;
    }
    .admin-card,
    .dashboard-card {
        box-shadow: none !important;
        break-inside: avoid;
    }
}
</style>

<div class="dashboard-welcome">
    <h1>Selamat Datang, Admin!</h1>
    <p>Ringkasan produk, stok, pesanan, dan laporan penjualan BeliLapak.</p>
</div>

<div class="dashboard-grid" style="margin-bottom: 24px;">
    <div class="dashboard-card">
        <div class="dashboard-card-icon">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/>
                <path d="m3.3 7 8.7 5 8.7-5"/>
                <path d="M12 22V12"/>
            </svg>
        </div>
        <div class="dashboard-card-content">
            <span><?= (int) $summaryData['total_produk']; ?> Produk</span>
            <h3>Kelola Produk</h3>
            <p>Tambah, ubah, dan hapus produk.</p>
            <a href="index.php?action=manage_products">Buka Kelola Produk →</a>
        </div>
    </div>

    <div class="dashboard-card">
        <div class="dashboard-card-icon">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m12 3 9 4.5-9 4.5-9-4.5Z"/>
                <path d="m3 12 9 4.5 9-4.5"/>
                <path d="m3 16.5 9 4.5 9-4.5"/>
            </svg>
        </div>
        <div class="dashboard-card-content">
            <span><?= (int) ($summaryData['stok_habis'] + $summaryData['segera_restock']); ?> Perlu Restock</span>
            <h3>Kelola Stok</h3>
            <p>Pantau dan perbarui stok produk.</p>
            <a href="index.php?action=manage_stock">Buka Kelola Stok →</a>
        </div>
    </div>

    <div class="dashboard-card">
        <div class="dashboard-card-icon">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/>
                <path d="M3 6h18"/>
                <path d="M16 10a4 4 0 0 1-8 0"/>
            </svg>
        </div>
        <div class="dashboard-card-content">
            <span><?= (int) $summaryData['pesanan_dibayar']; ?>/<?= (int) $summaryData['total_pesanan']; ?> Dibayar</span>
            <h3>Daftar Pesanan</h3>
            <p>Omzet: Rp<?= number_format((float) $summaryData['total_omzet'], 0, ',', '.'); ?></p>
            <a href="index.php?action=order_list">Lihat Pesanan →</a>
        </div>
    </div>
</div>

<!-- LAPORAN DIAGRAM INTERAKTIF -->
<div class="admin-card">
    <div class="report-toolbar">
        <h3 style="margin:0;">Laporan Penjualan</h3>
        <div class="report-filter-group">
            <button type="button" class="report-btn active" data-range="7">7 Hari</button>
            <button type="button" class="report-btn" data-range="30">30 Hari</button>
            <span style="color:#ddd;">|</span>
            <button type="button" class="report-btn active" data-metric="revenue">Omzet (Rp)</button>
            <button type="button" class="report-btn" data-metric="orders">Pesanan</button>
            <button type="button" class="report-btn" data-metric="units">Unit Terjual</button>
            <span style="color:#ddd;">|</span>
            <button type="button" class="report-btn" id="btn-download-chart">Unduh PNG</button>
            <button type="button" class="report-btn" onclick="window.print()">Cetak Laporan</button>
        </div>
    </div>

    <div class="report-charts-grid">
        <div>
            <div class="chart-box">
                <canvas id="salesTrendChart"></canvas>
            </div>
        </div>
        <div>
            <div class="chart-box">
                <canvas id="stockDistChart"></canvas>
            </div>
        </div>
    </div>

    <?php if (!empty($topProducts)): ?>
        <div style="margin-top: 8px;">
            <h4 style="margin-bottom: 12px; font-size: 15px; color: #333;">Grafik Produk Terlaris</h4>
            <div class="chart-box" style="height: 240px;">
                <canvas id="topProductsChart"></canvas>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- PRODUK TERLARIS -->
<div class="admin-card">
    <h3>Produk Terlaris</h3>
    <div class="admin-table-wrapper">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Peringkat</th>
                    <th>Nama Produk</th>
                    <th>Harga</th>
                    <th>Stok</th>
                    <th>Terjual</th>
                    <th>Pendapatan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($topProducts)): ?>
                    <?php foreach ($topProducts as $idx => $item): ?>
                        <tr>
                            <td><strong>#<?= $idx + 1; ?></strong></td>
                            <td><?= htmlspecialchars($item['nama_produk'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td>Rp<?= number_format((float) $item['harga'], 0, ',', '.'); ?></td>
                            <td><?= (int) $item['stok']; ?></td>
                            <td><strong><?= (int) $item['total_terjual']; ?> unit</strong></td>
                            <td>Rp<?= number_format((float) $item['total_pendapatan'], 0, ',', '.'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="admin-empty">Belum ada data penjualan.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- STOK PERLU RESTOCK -->
<div class="admin-card">
    <h3>Stok Perlu Restock</h3>
    <div class="admin-table-wrapper">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Produk</th>
                    <th>Stok</th>
                    <th>Terjual (3 Minggu)</th>
                    <th>Rata-rata / Minggu</th>
                    <th>Saran Restock</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($alerts)): ?>
                    <?php foreach ($alerts as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['nama_produk'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?= (int) $row['stok']; ?></td>
                            <td><?= (int) $row['sales_3w']; ?> unit</td>
                            <td><?= number_format((float) $row['sma3'], 2, ',', '.'); ?> unit</td>
                            <td><strong>+<?= (int) $row['saran_restock']; ?> unit</strong></td>
                            <td>
                                <span class="stock-status <?= htmlspecialchars($row['rule_class'], ENT_QUOTES, 'UTF-8'); ?>">
                                    <?= htmlspecialchars($row['rule_status'], ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="admin-empty">Semua stok aman.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</div>
</main>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.6/dist/chart.umd.min.js"></script>
<script>
(function () {
    var series30 = <?= json_encode($series30, JSON_UNESCAPED_UNICODE); ?>;
    var stockDist = <?= json_encode([
        'habis' => (int) ($stockDist['habis'] ?? 0),
        'segera_restock' => (int) ($stockDist['segera_restock'] ?? 0),
        'menipis' => (int) ($stockDist['menipis'] ?? 0),
        'tersedia' => (int) ($stockDist['tersedia'] ?? 0)
    ]); ?>;
    var topProducts = <?= json_encode(array_map(static function ($p) {
        return [
            'name' => (string) $p['nama_produk'],
            'sold' => (int) $p['total_terjual'],
            'revenue' => (int) round((float) $p['total_pendapatan'])
        ];
    }, $topProducts), JSON_UNESCAPED_UNICODE); ?>;

    var currentRange = 7;
    var currentMetric = 'revenue';
    var metricLabels = {
        revenue: 'Omzet (Rp)',
        orders: 'Jumlah Pesanan',
        units: 'Unit Terjual'
    };

    var salesCanvas = document.getElementById('salesTrendChart');
    var stockCanvas = document.getElementById('stockDistChart');
    var topCanvas = document.getElementById('topProductsChart');

    if (typeof Chart === 'undefined') {
        // Fallback rendering sederhana jika offline tanpa akses CDN
        function drawSimpleBar(canvas, labels, values, title) {
            if (!canvas || !canvas.getContext) return;
            var rect = canvas.parentElement.getBoundingClientRect();
            canvas.width = Math.max(320, rect.width || 500);
            canvas.height = rect.height || 260;
            var ctx = canvas.getContext('2d');
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            ctx.fillStyle = '#333';
            ctx.font = 'bold 13px Segoe UI, sans-serif';
            ctx.fillText(title, 12, 20);
            var maxVal = Math.max.apply(null, values.concat([1]));
            var padL = 40, padB = 34, padT = 36, padR = 16;
            var chartW = canvas.width - padL - padR;
            var chartH = canvas.height - padT - padB;
            var step = chartW / Math.max(1, values.length);
            var barW = Math.max(8, step * 0.6);
            values.forEach(function (v, idx) {
                var h = (v / maxVal) * chartH;
                var x = padL + idx * step + (step - barW) / 2;
                var y = padT + chartH - h;
                ctx.fillStyle = '#e91e63';
                ctx.fillRect(x, y, barW, h);
                ctx.fillStyle = '#666';
                ctx.font = '10px Segoe UI, sans-serif';
                ctx.fillText(labels[idx] || '', x, canvas.height - 12);
            });
        }

        function renderFallback() {
            var slice = series30.slice(-currentRange);
            drawSimpleBar(
                salesCanvas,
                slice.map(function (d) { return d.label; }),
                slice.map(function (d) { return d[currentMetric]; }),
                metricLabels[currentMetric] + ' (' + currentRange + ' Hari)'
            );
            drawSimpleBar(
                stockCanvas,
                ['Habis', 'Restock', 'Menipis', 'Tersedia'],
                [stockDist.habis, stockDist.segera_restock, stockDist.menipis, stockDist.tersedia],
                'Status Stok'
            );
            if (topCanvas && topProducts.length) {
                drawSimpleBar(
                    topCanvas,
                    topProducts.map(function (p) { return p.name.slice(0, 12); }),
                    topProducts.map(function (p) { return p.sold; }),
                    'Produk Terlaris (Unit)'
                );
            }
        }
        renderFallback();
        document.querySelectorAll('.report-btn[data-range]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                currentRange = parseInt(btn.getAttribute('data-range'), 10) || 7;
                document.querySelectorAll('.report-btn[data-range]').forEach(function (b) { b.classList.remove('active'); });
                btn.classList.add('active');
                renderFallback();
            });
        });
        document.querySelectorAll('.report-btn[data-metric]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                currentMetric = btn.getAttribute('data-metric') || 'revenue';
                document.querySelectorAll('.report-btn[data-metric]').forEach(function (b) { b.classList.remove('active'); });
                btn.classList.add('active');
                renderFallback();
            });
        });
        return;
    }

    var salesChart = null;
    function renderSalesChart() {
        var slice = series30.slice(-currentRange);
        var labels = slice.map(function (d) { return d.label; });
        var values = slice.map(function (d) { return d[currentMetric]; });

        if (salesChart) {
            salesChart.data.labels = labels;
            salesChart.data.datasets[0].label = metricLabels[currentMetric];
            salesChart.data.datasets[0].data = values;
            salesChart.update();
            return;
        }

        salesChart = new Chart(salesCanvas, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: metricLabels[currentMetric],
                    data: values,
                    borderColor: '#e91e63',
                    backgroundColor: 'rgba(233, 30, 99, 0.12)',
                    borderWidth: 2.5,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    tension: 0.3,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: true, position: 'top' },
                    tooltip: {
                        callbacks: {
                            label: function (ctx) {
                                var v = ctx.parsed.y || 0;
                                if (currentMetric === 'revenue') {
                                    return 'Omzet: Rp' + v.toLocaleString('id-ID');
                                }
                                return metricLabels[currentMetric] + ': ' + v.toLocaleString('id-ID');
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function (v) {
                                return currentMetric === 'revenue' ? 'Rp' + v.toLocaleString('id-ID') : v;
                            }
                        }
                    }
                }
            }
        });
    }

    renderSalesChart();

    new Chart(stockCanvas, {
        type: 'doughnut',
        data: {
            labels: ['Habis', 'Segera Restock', 'Menipis', 'Tersedia'],
            datasets: [{
                data: [stockDist.habis, stockDist.segera_restock, stockDist.menipis, stockDist.tersedia],
                backgroundColor: ['#c62828', '#ef6c00', '#fbc02d', '#2e7d32'],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' },
                title: { display: true, text: 'Status Stok Produk' }
            }
        }
    });

    if (topCanvas && topProducts.length) {
        new Chart(topCanvas, {
            type: 'bar',
            data: {
                labels: topProducts.map(function (p) { return p.name; }),
                datasets: [{
                    label: 'Unit Terjual',
                    data: topProducts.map(function (p) { return p.sold; }),
                    backgroundColor: '#e91e63',
                    borderRadius: 6
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            afterLabel: function (ctx) {
                                var item = topProducts[ctx.dataIndex];
                                return item ? 'Pendapatan: Rp' + item.revenue.toLocaleString('id-ID') : '';
                            }
                        }
                    }
                },
                scales: {
                    x: { beginAtZero: true, ticks: { precision: 0 } }
                }
            }
        });
    }

    document.querySelectorAll('.report-btn[data-range]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            currentRange = parseInt(btn.getAttribute('data-range'), 10) || 7;
            document.querySelectorAll('.report-btn[data-range]').forEach(function (b) { b.classList.remove('active'); });
            btn.classList.add('active');
            renderSalesChart();
        });
    });

    document.querySelectorAll('.report-btn[data-metric]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            currentMetric = btn.getAttribute('data-metric') || 'revenue';
            document.querySelectorAll('.report-btn[data-metric]').forEach(function (b) { b.classList.remove('active'); });
            btn.classList.add('active');
            renderSalesChart();
        });
    });

    var downloadBtn = document.getElementById('btn-download-chart');
    if (downloadBtn && salesCanvas) {
        downloadBtn.addEventListener('click', function () {
            var a = document.createElement('a');
            a.href = salesCanvas.toDataURL('image/png');
            a.download = 'laporan-penjualan-' + currentRange + 'hari.png';
            a.click();
        });
    }
})();
</script>

</body>
</html>
