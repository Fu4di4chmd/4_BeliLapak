<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/ProductModel.php';
require_once __DIR__ . '/../models/AnalyticsModel.php';

class CatalogController {
    private $productModel;
    private $analyticsModel;

    public function __construct() {
        $database = new Database();
        $db = $database->getConnection();
        $this->productModel = new ProductModel($db);
        $this->analyticsModel = new AnalyticsModel($db);
    }

    // Menampilkan halaman utama katalog (Grid produk + Top Selling Scoring)
    public function index() {
        $search = isset($_GET['q']) ? trim($_GET['q']) : '';
        $kategori = isset($_GET['kategori']) ? trim($_GET['kategori']) : '';
        $show = isset($_GET['show']) ? trim($_GET['show']) : '';

        // Beranda default: menampilkan 10 produk pilihan terpopuler berdasarkan scoring penjualan
        $is_home_default = empty($search) && empty($kategori) && $show !== 'all';
        $limit = $is_home_default ? 10 : null;

        $produk_list = $this->productModel->getFilteredProducts($search, $kategori, $limit, $is_home_default);
        $total_count = $this->productModel->getTotalProductsCount($search, $kategori);
        $top_selling_ids = $this->analyticsModel->getTopSellingProductIds(5);

        require_once __DIR__ . '/../views/shop/catalog.php';
    }

    // Menampilkan detail satu produk secara spesifik
    public function detail($id) {
        $produk = $this->productModel->getProductById($id);
        require_once __DIR__ . '/../views/shop/product_detail.php';
    }
}
?>
