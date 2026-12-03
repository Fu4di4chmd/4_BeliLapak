<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/ProductModel.php';

class CartController
{
    private $productModel;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $database = new Database();
        $db = $database->getConnection();

        $this->productModel = new ProductModel($db);
    }

    public function index()
    {
        $cart = $_SESSION['cart'] ?? [];
        $subtotal = 0;
        $stockMap = [];
        $hasStockIssue = false;

        foreach ($cart as $id => $item) {
            $subtotal += $item['harga'] * $item['jumlah'];
            $produk = $this->productModel->getProductById((int) $id);
            $stokTersedia = $produk ? (int) $produk['stok'] : 0;
            $stokHabis = $stokTersedia <= 0;
            $stokKurang = !$stokHabis && ((int) $item['jumlah'] > $stokTersedia);
            if ($stokHabis || $stokKurang) {
                $hasStockIssue = true;
            }
            $stockMap[$id] = [
                'stok' => $stokTersedia,
                'habis' => $stokHabis,
                'kurang' => $stokKurang
            ];
        }

        require_once __DIR__ . '/../views/shop/cart.php';
    }

    public function add($id = null)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!$id && isset($_POST['id'])) {
            $id = $_POST['id'];
        }
        $id = (int) $id;

        $produk = $this->productModel->getProductById($id);

        if (!$produk) {
            header('Location: index.php?action=katalog');
            exit;
        }

        $stokTersedia = (int) ($produk['stok'] ?? 0);
        if ($stokTersedia <= 0) {
            $_SESSION['stock_error'] = 'Stok produk "' . $produk['nama_produk'] . '" sedang habis dan tidak dapat dibeli.';
            header('Location: index.php?action=detail&id=' . $id);
            exit;
        }

        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }

        $jumlah = isset($_POST['jumlah']) ? max(1, (int) $_POST['jumlah']) : 1;
        $existingQty = isset($_SESSION['cart'][$id]) ? (int) $_SESSION['cart'][$id]['jumlah'] : 0;

        if (($existingQty + $jumlah) > $stokTersedia) {
            $_SESSION['stock_error'] = 'Jumlah pesanan untuk "' . $produk['nama_produk'] . '" melebihi stok tersedia (' . $stokTersedia . ').';
            $redirect = (($_POST['action_type'] ?? 'cart') === 'buy_now' && $existingQty > 0)
                ? 'index.php?action=cart'
                : 'index.php?action=detail&id=' . $id;
            header('Location: ' . $redirect);
            exit;
        }

        if (isset($_SESSION['cart'][$id])) {
            $_SESSION['cart'][$id]['jumlah'] += $jumlah;
        } else {
            $_SESSION['cart'][$id] = [
                'id' => $produk['id'],
                'nama_produk' => $produk['nama_produk'],
                'harga' => $produk['harga'],
                'gambar' => $produk['gambar'] ?? '',
                'jumlah' => $jumlah
            ];
        }

        $action_type = $_POST['action_type'] ?? 'cart';

        if ($action_type === 'buy_now') {
            header('Location: index.php?action=checkout');
        } else {
            header('Location: index.php?action=cart');
        }
        exit;
    }

    public function remove($id)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (isset($_SESSION['cart'][$id])) {
            unset($_SESSION['cart'][$id]);
        }

        header('Location: index.php?action=cart');
        exit;
    }

    public function increase($id)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $id = (int) $id;
        if (isset($_SESSION['cart'][$id])) {
            $produk = $this->productModel->getProductById($id);
            $stokTersedia = $produk ? (int) $produk['stok'] : 0;

            if ($stokTersedia <= 0) {
                $_SESSION['stock_error'] = 'Stok produk "' . ($_SESSION['cart'][$id]['nama_produk'] ?? '') . '" sudah habis.';
            } elseif ((int) $_SESSION['cart'][$id]['jumlah'] >= $stokTersedia) {
                $_SESSION['stock_error'] = 'Stok produk "' . $produk['nama_produk'] . '" hanya tersisa ' . $stokTersedia . '.';
            } else {
                $_SESSION['cart'][$id]['jumlah']++;
            }
        }

        header('Location: index.php?action=cart');
        exit;
    }

    public function decrease($id)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (isset($_SESSION['cart'][$id])) {
            if ($_SESSION['cart'][$id]['jumlah'] > 1) {
                $_SESSION['cart'][$id]['jumlah']--;
            } else {
                unset($_SESSION['cart'][$id]);
            }
        }

        header('Location: index.php?action=cart');
        exit;
    }

    public function removeSelected($ids)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $ids = explode(',', $ids);

        foreach ($ids as $id) {
            $id = (int) $id;

            if (isset($_SESSION['cart'][$id])) {
                unset($_SESSION['cart'][$id]);
            }
        }

        header('Location: index.php?action=cart');
        exit;
    }
}
?>
