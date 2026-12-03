
<?php

class OrderModel
{
    private $conn;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    // =================================
    // MENYIMPAN PESANAN
    // =================================
    public function createOrder(
        $userId,
        $tanggal,
        $total,
        $ongkir,
        $kurir,
        $metodePembayaran,
        $namaPenerima,
        $noTelpPenerima,
        $alamatPengiriman,
        $details
    ) {
        try {
            $this->conn->beginTransaction();

            // SIMPAN DATA PESANAN
            $query = "INSERT INTO orders (
                        user_id,
                        tanggal_pesanan,
                        total_belanja,
                        ongkos_kirim,
                        kurir,
                        status_pembayaran,
                        status_pesanan,
                        nama_penerima,
                        no_telp_penerima,
                        alamat_pengiriman,
                        metode_pembayaran
                    ) VALUES (
                        :user_id,
                        :tanggal,
                        :total,
                        :ongkir,
                        :kurir,
                        'pending',
                        'diproses',
                        :nama_penerima,
                        :no_telp_penerima,
                        :alamat_pengiriman,
                        :metode_pembayaran
                    )";

            $stmt = $this->conn->prepare($query);

            $stmt->execute([
                ':user_id' => $userId,
                ':tanggal' => $tanggal,
                ':total' => $total,
                ':ongkir' => $ongkir,
                ':kurir' => $kurir,
                ':nama_penerima' => $namaPenerima,
                ':no_telp_penerima' => $noTelpPenerima,
                ':alamat_pengiriman' => $alamatPengiriman,
                ':metode_pembayaran' => $metodePembayaran
            ]);

            // AMBIL ID PESANAN
            $orderId = $this->conn->lastInsertId();

            // VALIDASI & KURANGI STOK PRODUK SECARA ATOMIK
            $lockStmt = $this->conn->prepare(
                "SELECT id, nama_produk, stok FROM products WHERE id = :id FOR UPDATE"
            );
            $deductStmt = $this->conn->prepare(
                "UPDATE products SET stok = stok - :qty WHERE id = :id AND stok >= :qty_check"
            );

            // SIMPAN DETAIL PRODUK
            $detailQuery = "INSERT INTO order_details (
                                order_id,
                                product_id,
                                jumlah,
                                harga_satuan
                            ) VALUES (
                                :order_id,
                                :product_id,
                                :jumlah,
                                :harga
                            )";

            $detailStmt = $this->conn->prepare($detailQuery);

            foreach ($details as $item) {
                $productId = (int) $item['product_id'];
                $qty = (int) $item['jumlah'];

                $lockStmt->execute([':id' => $productId]);
                $prod = $lockStmt->fetch(PDO::FETCH_ASSOC);
                if (!$prod) {
                    throw new RuntimeException("Produk tidak ditemukan.");
                }
                $stokTersedia = (int) $prod['stok'];
                if ($stokTersedia <= 0) {
                    throw new RuntimeException('Stok produk "' . $prod['nama_produk'] . '" sudah habis dan tidak dapat dibeli.');
                }
                if ($stokTersedia < $qty) {
                    throw new RuntimeException('Stok produk "' . $prod['nama_produk'] . '" tidak mencukupi (tersisa ' . $stokTersedia . ').');
                }

                $deductStmt->execute([
                    ':qty' => $qty,
                    ':id' => $productId,
                    ':qty_check' => $qty
                ]);
                if ($deductStmt->rowCount() !== 1) {
                    throw new RuntimeException('Gagal memperbarui stok produk "' . $prod['nama_produk'] . '".');
                }

                $detailStmt->execute([
                    ':order_id' => $orderId,
                    ':product_id' => $productId,
                    ':jumlah' => $qty,
                    ':harga' => $item['harga']
                ]);
            }

            // SIMPAN TRANSAKSI
            $this->conn->commit();

            return $orderId;

        } catch (Exception $e) {

            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }

            throw $e;
        }
    }

    // =================================
    // SEMUA PESANAN ADMIN
    // =================================
    public function getAllOrders()
    {
        $query = "SELECT
                    orders.*,
                    users.nama,
                    users.email
                  FROM orders
                  INNER JOIN users
                    ON orders.user_id = users.id
                  ORDER BY orders.id DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // =================================
    // PESANAN BERDASARKAN ID
    // =================================
    public function getOrderById($id)
    {
        $query = "SELECT
                    orders.*,
                    users.nama,
                    users.email
                  FROM orders
                  INNER JOIN users
                    ON orders.user_id = users.id
                  WHERE orders.id = :id
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);

        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // =================================
    // PESANAN MILIK PEMBELI
    // =================================
    public function getOrdersByUser($userId)
    {
        $query = "SELECT *
                  FROM orders
                  WHERE user_id = :user_id
                  ORDER BY id DESC";

        $stmt = $this->conn->prepare($query);

        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // =================================
    // DETAIL PRODUK PESANAN
    // =================================
    public function getOrderDetails($orderId)
    {
        $query = "SELECT
                    order_details.*,
                    products.nama_produk,
                    products.gambar
                  FROM order_details
                  INNER JOIN products
                    ON order_details.product_id = products.id
                  WHERE order_details.order_id = :order_id";

        $stmt = $this->conn->prepare($query);

        $stmt->bindValue(':order_id', $orderId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // =================================
    // UPDATE STATUS PESANAN
    // =================================
    public function updateStatusPesanan($id, $status)
    {
        $statusValid = [
            'menunggu konfirmasi',
            'diproses',
            'dikirim',
            'selesai',
            'dibatalkan'
        ];

        if (!in_array($status, $statusValid, true)) {
            return false;
        }

        try {
            $this->conn->beginTransaction();

            $currStmt = $this->conn->prepare("SELECT status_pesanan FROM orders WHERE id = :id FOR UPDATE");
            $currStmt->execute([':id' => $id]);
            $current = $currStmt->fetch(PDO::FETCH_ASSOC);
            if (!$current) {
                $this->conn->rollBack();
                return false;
            }

            $oldStatus = strtolower(trim((string) ($current['status_pesanan'] ?? '')));

            $query = "UPDATE orders
                      SET status_pesanan = :status
                      WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $ok = $stmt->execute([
                ':status' => $status,
                ':id' => $id
            ]);

            if ($ok && $status === 'dibatalkan' && $oldStatus !== 'dibatalkan') {
                $details = $this->getOrderDetails($id);
                $restoreStmt = $this->conn->prepare("UPDATE products SET stok = stok + :qty WHERE id = :id");
                foreach ($details as $d) {
                    $restoreStmt->execute([
                        ':qty' => (int) $d['jumlah'],
                        ':id' => (int) $d['product_id']
                    ]);
                }
            }

            $this->conn->commit();
            return $ok;
        } catch (Exception $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    // =================================
    // UPDATE STATUS PEMBAYARAN
    // =================================
    public function updateStatusPembayaran($id, $status)
    {
        $statusValid = [
            'pending',
            'settlement',
            'expire',
            'cancel'
        ];

        if (!in_array($status, $statusValid, true)) {
            return false;
        }

        $query = ($status === 'settlement')
            ? "UPDATE orders SET status_pembayaran = :status WHERE id = :id"
            : "UPDATE orders SET status_pembayaran = :status WHERE id = :id AND status_pembayaran <> 'settlement'";

        $stmt = $this->conn->prepare($query);

        try {
            return $stmt->execute([
                ':status' => $status,
                ':id' => $id
            ]);
        } catch (PDOException $e) {
            // Jika kolom enum di database hanya ('pending','settlement','expire'), petakan cancel -> expire.
            if ($status === 'cancel') {
                return $stmt->execute([
                    ':status' => 'expire',
                    ':id' => $id
                ]);
            }
            throw $e;
        }
    }

    // =================================
    // SIMPAN DATA TRANSAKSI MIDTRANS
    // =================================
    public function savePaymentToken($id, $midtransOrderId, $snapToken = null)
    {
        $payload = json_encode([
            'order_id' => $midtransOrderId,
            'snap_token' => $snapToken
        ]);

        $query = "UPDATE orders
                  SET payment_token = :payment_token
                  WHERE id = :id";

        $stmt = $this->conn->prepare($query);

        return $stmt->execute([
            ':payment_token' => $payload,
            ':id' => $id
        ]);
    }
}
?>
