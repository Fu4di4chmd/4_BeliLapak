<?php

/**
 * Komponen Komputasional Sederhana untuk mendukung keputusan UMKM:
 * 1. Rule-Based System: Peringatan restock otomatis (JIKA stok < 5 MAKA "Segera Restock").
 * 2. Simple Moving Average (3 Minggu): Perkiraan kebutuhan stok minggu depan = (W1 + W2 + W3) / 3.
 * 3. Scoring Sederhana: Pemeringkatan 5 produk terlaris berdasarkan total jumlah terjual.
 */
class AnalyticsModel
{
    private $conn;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    /**
     * Scoring Sederhana: mengambil N produk terlaris berdasarkan jumlah terjual.
     */
    public function getTopSellingProducts($limit = 5)
    {
        $limit = max(1, (int) $limit);
        $query = "SELECT
                    p.id,
                    p.nama_produk,
                    p.harga,
                    p.stok,
                    p.gambar,
                    COALESCE(SUM(CASE
                        WHEN o.id IS NOT NULL AND LOWER(COALESCE(o.status_pesanan, '')) <> 'dibatalkan'
                        THEN od.jumlah ELSE 0 END), 0) AS total_terjual,
                    COALESCE(SUM(CASE
                        WHEN o.id IS NOT NULL AND LOWER(COALESCE(o.status_pesanan, '')) <> 'dibatalkan'
                        THEN od.jumlah * od.harga_satuan ELSE 0 END), 0) AS total_pendapatan
                  FROM products p
                  LEFT JOIN order_details od ON od.product_id = p.id
                  LEFT JOIN orders o ON o.id = od.order_id
                  GROUP BY p.id, p.nama_produk, p.harga, p.stok, p.gambar
                  HAVING total_terjual > 0
                  ORDER BY total_terjual DESC, total_pendapatan DESC, p.id DESC
                  LIMIT " . $limit;

        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mengembalikan daftar ID produk terlaris (untuk badge di katalog).
     */
    public function getTopSellingProductIds($limit = 5)
    {
        $rows = $this->getTopSellingProducts($limit);
        return array_map(static function ($row) {
            return (int) $row['id'];
        }, $rows);
    }

    /**
     * Mengambil data penjualan 3 minggu terakhir per produk untuk perhitungan Simple Moving Average (SMA-3).
     */
    public function getWeeklySalesMap()
    {
        $query = "SELECT
                    od.product_id,
                    COALESCE(SUM(CASE WHEN DATEDIFF(NOW(), o.tanggal_pesanan) BETWEEN 0 AND 6 THEN od.jumlah ELSE 0 END), 0) AS w1,
                    COALESCE(SUM(CASE WHEN DATEDIFF(NOW(), o.tanggal_pesanan) BETWEEN 7 AND 13 THEN od.jumlah ELSE 0 END), 0) AS w2,
                    COALESCE(SUM(CASE WHEN DATEDIFF(NOW(), o.tanggal_pesanan) BETWEEN 14 AND 20 THEN od.jumlah ELSE 0 END), 0) AS w3
                  FROM order_details od
                  INNER JOIN orders o ON o.id = od.order_id
                  WHERE LOWER(COALESCE(o.status_pesanan, '')) <> 'dibatalkan'
                    AND o.tanggal_pesanan >= DATE_SUB(NOW(), INTERVAL 21 DAY)
                  GROUP BY od.product_id";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $map = [];
        foreach ($rows as $row) {
            $pid = (int) $row['product_id'];
            $w1 = (int) $row['w1'];
            $w2 = (int) $row['w2'];
            $w3 = (int) $row['w3'];
            $map[$pid] = [
                'w1' => $w1,
                'w2' => $w2,
                'w3' => $w3,
                'total_3w' => $w1 + $w2 + $w3,
                'sma3' => round(($w1 + $w2 + $w3) / 3, 2)
            ];
        }
        return $map;
    }

    /**
     * Evaluasi aturan stok (Rule-Based System) + perkiraan kebutuhan stok (SMA-3) untuk seluruh produk.
     */
    public function evaluateStockStatus(array $products)
    {
        $salesMap = $this->getWeeklySalesMap();
        $summary = [
            'habis' => 0,
            'segera_restock' => 0,
            'menipis' => 0,
            'tersedia' => 0,
            'total_produk' => count($products)
        ];

        $enriched = [];
        foreach ($products as $product) {
            $pid = (int) ($product['id'] ?? 0);
            $stok = (int) ($product['stok'] ?? 0);
            $sales = $salesMap[$pid] ?? ['w1' => 0, 'w2' => 0, 'w3' => 0, 'total_3w' => 0, 'sma3' => 0.0];
            $sma3 = (float) $sales['sma3'];

            // Rule-Based System:
            // JIKA stok <= 0 MAKA "Habis - Segera Restock"
            // JIKA stok < 5 MAKA "Segera Restock"
            // JIKA stok <= 10 MAKA "Menipis"
            // SELAINNYA MAKA "Tersedia"
            if ($stok <= 0) {
                $ruleStatus = 'Habis';
                $ruleClass = 'stock-empty';
                $needsRestock = true;
                $summary['habis']++;
            } elseif ($stok < 5) {
                $ruleStatus = 'Segera Restock';
                $ruleClass = 'stock-empty';
                $needsRestock = true;
                $summary['segera_restock']++;
            } elseif ($stok <= 10) {
                $ruleStatus = 'Menipis';
                $ruleClass = 'stock-low';
                $needsRestock = ($sma3 > $stok);
                $summary['menipis']++;
            } else {
                $ruleStatus = 'Tersedia';
                $ruleClass = 'stock-safe';
                $needsRestock = ($sma3 > $stok);
                $summary['tersedia']++;
            }

            $targetStok = max(5, (int) ceil($sma3));
            $saranRestock = $needsRestock ? max(0, $targetStok - $stok) : 0;

            $product['sales_w1'] = $sales['w1'];
            $product['sales_w2'] = $sales['w2'];
            $product['sales_w3'] = $sales['w3'];
            $product['sales_3w'] = $sales['total_3w'];
            $product['sma3'] = $sma3;
            $product['rule_status'] = $ruleStatus;
            $product['rule_class'] = $ruleClass;
            $product['needs_restock'] = $needsRestock;
            $product['saran_restock'] = $saranRestock;

            $enriched[] = $product;
        }

        return [
            'products' => $enriched,
            'summary' => $summary
        ];
    }

    /**
     * Ringkasan metrik untuk Dashboard Admin.
     */
    public function getDashboardSummary()
    {
        $orderQuery = "SELECT
                        COUNT(*) AS total_pesanan,
                        COALESCE(SUM(CASE WHEN status_pembayaran = 'settlement' THEN 1 ELSE 0 END), 0) AS pesanan_dibayar,
                        COALESCE(SUM(CASE WHEN status_pembayaran = 'settlement' THEN total_belanja ELSE 0 END), 0) AS total_omzet
                       FROM orders";
        $stmt = $this->conn->prepare($orderQuery);
        $stmt->execute();
        $orderStats = $stmt->fetch(PDO::FETCH_ASSOC) ?: [
            'total_pesanan' => 0,
            'pesanan_dibayar' => 0,
            'total_omzet' => 0
        ];

        $productQuery = "SELECT
                            COUNT(*) AS total_produk,
                            COALESCE(SUM(CASE WHEN stok <= 0 THEN 1 ELSE 0 END), 0) AS stok_habis,
                            COALESCE(SUM(CASE WHEN stok > 0 AND stok < 5 THEN 1 ELSE 0 END), 0) AS segera_restock
                         FROM products";
        $pStmt = $this->conn->prepare($productQuery);
        $pStmt->execute();
        $productStats = $pStmt->fetch(PDO::FETCH_ASSOC) ?: [
            'total_produk' => 0,
            'stok_habis' => 0,
            'segera_restock' => 0
        ];

        return array_merge($orderStats, $productStats);
    }

    /**
     * Data deret waktu penjualan harian untuk grafik laporan dashboard admin.
     */
    public function getDailySalesSeries($days = 30)
    {
        $days = max(7, min(90, (int) $days));
        $startDate = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));

        $query = "SELECT
                    DATE(o.tanggal_pesanan) AS tgl,
                    COUNT(DISTINCT o.id) AS total_pesanan,
                    COALESCE(SUM(CASE WHEN o.status_pembayaran = 'settlement' THEN o.total_belanja ELSE 0 END), 0) AS total_omzet
                  FROM orders o
                  WHERE LOWER(COALESCE(o.status_pesanan, '')) <> 'dibatalkan'
                    AND DATE(o.tanggal_pesanan) >= :start_date
                  GROUP BY DATE(o.tanggal_pesanan)";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':start_date' => $startDate]);
        $orderRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $unitQuery = "SELECT
                        DATE(o.tanggal_pesanan) AS tgl,
                        COALESCE(SUM(od.jumlah), 0) AS total_unit
                      FROM order_details od
                      INNER JOIN orders o ON o.id = od.order_id
                      WHERE LOWER(COALESCE(o.status_pesanan, '')) <> 'dibatalkan'
                        AND DATE(o.tanggal_pesanan) >= :start_date
                      GROUP BY DATE(o.tanggal_pesanan)";
        $uStmt = $this->conn->prepare($unitQuery);
        $uStmt->execute([':start_date' => $startDate]);
        $unitRows = $uStmt->fetchAll(PDO::FETCH_ASSOC);

        $byDate = [];
        foreach ($orderRows as $row) {
            $d = $row['tgl'];
            $byDate[$d] = [
                'orders' => (int) $row['total_pesanan'],
                'revenue' => (int) round((float) $row['total_omzet']),
                'units' => 0
            ];
        }
        foreach ($unitRows as $row) {
            $d = $row['tgl'];
            if (!isset($byDate[$d])) {
                $byDate[$d] = ['orders' => 0, 'revenue' => 0, 'units' => 0];
            }
            $byDate[$d]['units'] = (int) $row['total_unit'];
        }

        $series = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $ts = strtotime('-' . $i . ' days');
            $key = date('Y-m-d', $ts);
            $series[] = [
                'date' => $key,
                'label' => date('d/m', $ts),
                'orders' => $byDate[$key]['orders'] ?? 0,
                'revenue' => $byDate[$key]['revenue'] ?? 0,
                'units' => $byDate[$key]['units'] ?? 0
            ];
        }

        return $series;
    }
}
