<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/ProductModel.php';
require_once __DIR__ . '/../models/OrderModel.php';
require_once __DIR__ . '/../models/AnalyticsModel.php';

class AdminController
{
    private $productModel;
    private $orderModel;
    private $analyticsModel;

    public function __construct()
    {
        $this->requireAdmin();

        $database = new Database();
        $db = $database->getConnection();

        $this->productModel = new ProductModel($db);
        $this->orderModel = new OrderModel($db);
        $this->analyticsModel = new AnalyticsModel($db);
    }

    /**
     * Memastikan seluruh endpoint admin hanya dapat diakses oleh akun ber-role admin.
     */
    private function requireAdmin()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            header("Location: index.php?action=login");
            exit;
        }
    }

    /**
     * Menyimpan file gambar produk ke folder uploads yang dipakai seluruh view.
     */
    private function handleImageUpload($fileInputName = 'gambar')
    {
        if (
            !isset($_FILES[$fileInputName]) ||
            $_FILES[$fileInputName]['error'] !== UPLOAD_ERR_OK
        ) {
            return null;
        }

        $originalName = basename($_FILES[$fileInputName]['name']);
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        if (!in_array($ext, $allowedExt, true)) {
            return null;
        }

        $safeBase = preg_replace('/[^A-Za-z0-9_-]/', '-', pathinfo($originalName, PATHINFO_FILENAME));
        $safeBase = trim((string) $safeBase, '-');
        if ($safeBase === '') {
            $safeBase = 'produk';
        }
        $fileName = time() . '_' . $safeBase . '.' . $ext;

        $uploadDir = __DIR__ . '/../static/uploads/uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        if (move_uploaded_file($_FILES[$fileInputName]['tmp_name'], $uploadDir . $fileName)) {
            return $fileName;
        }

        return null;
    }

    // =========================
    // DASHBOARD ADMIN + ANALITIK
    // =========================
    public function dashboard()
    {
        $summary = $this->analyticsModel->getDashboardSummary();
        $topSelling = $this->analyticsModel->getTopSellingProducts(5);
        $allProducts = $this->productModel->getAllProducts();
        $stockEval = $this->analyticsModel->evaluateStockStatus($allProducts);
        $stockSummary = $stockEval['summary'];
        $salesSeries30 = $this->analyticsModel->getDailySalesSeries(30);
        $restockAlerts = array_values(array_filter($stockEval['products'], static function ($item) {
            return !empty($item['needs_restock']);
        }));

        require_once __DIR__ . '/../views/admin/dashboard.php';
    }

    // =========================
    // KELOLA PRODUK
    // =========================
    public function index()
    {
        $products = $this->productModel->getAllProducts();
        $editProduct = null;

        require_once __DIR__ . '/../views/admin/manage_products.php';
    }

    // =========================
    // FORM EDIT PRODUK
    // =========================
    public function edit($id)
    {
        $id = (int) $id;
        $editProduct = $id > 0 ? $this->productModel->getProductById($id) : null;
        if (!$editProduct) {
            header("Location: index.php?action=manage_products&error=not_found");
            exit;
        }

        $products = $this->productModel->getAllProducts();
        require_once __DIR__ . '/../views/admin/manage_products.php';
    }

    // =========================
    // TAMBAH PRODUK
    // =========================
    public function store()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?action=manage_products");
            exit;
        }

        $nama_produk = trim($_POST['nama_produk'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');
        $harga = max(0, (int) ($_POST['harga'] ?? 0));
        $stok = max(0, (int) ($_POST['stok'] ?? 0));
        $berat_gram = max(0, (int) ($_POST['berat_gram'] ?? 0));

        if ($nama_produk === '' || $deskripsi === '') {
            header("Location: index.php?action=manage_products&error=invalid");
            exit;
        }

        $gambar = $this->handleImageUpload('gambar') ?? '';

        $this->productModel->createProduct(
            $nama_produk,
            $deskripsi,
            $harga,
            $stok,
            $berat_gram,
            $gambar
        );

        header("Location: index.php?action=manage_products&status=success");
        exit;
    }

    // =========================
    // UPDATE PRODUK
    // =========================
    public function update($id)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?action=manage_products");
            exit;
        }

        $id = (int) ($id > 0 ? $id : ($_POST['id'] ?? 0));
        if ($id <= 0 || !$this->productModel->getProductById($id)) {
            header("Location: index.php?action=manage_products&error=not_found");
            exit;
        }

        $nama_produk = trim($_POST['nama_produk'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');
        $harga = max(0, (int) ($_POST['harga'] ?? 0));
        $stok = max(0, (int) ($_POST['stok'] ?? 0));
        $berat_gram = max(0, (int) ($_POST['berat_gram'] ?? 0));

        if ($nama_produk === '' || $deskripsi === '') {
            header("Location: index.php?action=edit_product&id=" . $id . "&error=invalid");
            exit;
        }

        $gambar_baru = $this->handleImageUpload('gambar');

        $this->productModel->updateProduct(
            $id,
            $nama_produk,
            $deskripsi,
            $harga,
            $stok,
            $berat_gram,
            $gambar_baru
        );

        header("Location: index.php?action=manage_products&status=updated");
        exit;
    }

    // =========================
    // HAPUS PRODUK
    // =========================
    public function delete($id)
    {
        if ($id > 0) {
            $this->productModel->deleteProduct($id);
        }

        header("Location: index.php?action=manage_products&status=deleted");
        exit;
    }

    // =========================
    // KELOLA STOK + KOMPUTASIONAL
    // =========================
    public function stock()
    {
        $rawProducts = $this->productModel->getAllProducts();
        $stockEval = $this->analyticsModel->evaluateStockStatus($rawProducts);
        $products = $stockEval['products'];
        $stockSummary = $stockEval['summary'];

        require_once __DIR__ . '/../views/admin/manage_stock.php';
    }

    // =========================
    // UPDATE STOK
    // =========================
    public function updateStock()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?action=manage_stock");
            exit;
        }

        $id = (int) ($_POST['id'] ?? 0);
        $stok = (int) ($_POST['stok'] ?? 0);

        if ($id > 0 && $stok >= 0) {
            $this->productModel->updateStock($id, $stok);
        }

        header("Location: index.php?action=manage_stock&status=updated");
        exit;
    }

    // =========================
    // DAFTAR PESANAN
    // =========================
    public function orders()
    {
        $orders = $this->orderModel->getAllOrders();

        require_once __DIR__ . '/PaymentController.php';
        $orders = (new PaymentController())->syncPendingOrders($orders);

        require_once __DIR__ . '/../views/admin/order_list.php';
    }

    // =========================
    // UPDATE STATUS PESANAN
    // =========================
    public function updateOrderStatus()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?action=order_list");
            exit;
        }

        $id = (int) ($_POST['id'] ?? 0);

        $status = strtolower(trim(
            $_POST['status_pesanan'] ?? ''
        ));

        $allowedStatus = [
            'menunggu konfirmasi',
            'diproses',
            'dikirim',
            'selesai',
            'dibatalkan'
        ];

        if (
            $id <= 0 ||
            !in_array($status, $allowedStatus, true)
        ) {
            header("Location: index.php?action=order_list&error=invalid");
            exit;
        }

        try {
            $berhasil = $this->orderModel->updateStatusPesanan(
                $id,
                $status
            );

            if ($berhasil) {
                header("Location: index.php?action=order_list&status=updated");
                exit;
            }

            header("Location: index.php?action=order_list&error=failed");
            exit;
        } catch (PDOException $e) {
            error_log(
                "Gagal update status pesanan: " . $e->getMessage()
            );

            header("Location: index.php?action=order_list&error=failed");
            exit;
        }
    }
}

?>
