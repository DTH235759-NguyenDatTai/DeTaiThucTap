<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use PDO;
use Throwable;

/**
 * Order creation, listing, detail retrieval, and status state-machine transitions.
 */
final class OrderController
{
    public const ALL_STATUSES = [
        'PENDING',
        'CONFIRMED',
        'SHIPPING',
        'COMPLETED',
        'CANCELLED',
        'DELIVERY_FAILED',
        'RETURN_REQUESTED',
        'RETURNED',
    ];

    private const ADMIN_TRANSITIONS = [
        'PENDING' => ['CONFIRMED', 'CANCELLED'],
        'CONFIRMED' => ['SHIPPING', 'CANCELLED'],
        'SHIPPING' => ['COMPLETED', 'DELIVERY_FAILED'],
        'DELIVERY_FAILED' => ['SHIPPING', 'CANCELLED'],
        'RETURN_REQUESTED' => ['RETURNED', 'COMPLETED'],
    ];

    private const CUSTOMER_TRANSITIONS = [
        'PENDING' => ['CANCELLED'],
        'COMPLETED' => ['RETURN_REQUESTED'],
    ];

    private const STOCK_RESTORING_STATUSES = ['CANCELLED', 'RETURNED'];

    public function index(Request $request): void
    {
        [$page, $limit, $offset] = Validator::pagination($request, 15, 100);
        $currentUser = $request->user();
        $isAdmin = ($currentUser['role'] ?? '') === 'ADMIN';

        $where = [];
        $params = [];

        if (!$isAdmin) {
            $where[] = 'o.user_id = :auth_user_id';
            $params[':auth_user_id'] = (int) $currentUser['id'];
        } else {
            $userIdFilter = $request->query('user_id');
            if ($userIdFilter !== null && $userIdFilter !== '') {
                $uid = Validator::parsePositiveInt($userIdFilter);
                if ($uid === null) {
                    Response::error('Invalid user_id filter', 422);
                }
                $where[] = 'o.user_id = :filter_user_id';
                $params[':filter_user_id'] = $uid;
            }
        }

        $status = $request->query('status');
        if (is_string($status) && trim($status) !== '') {
            $upperStatus = strtoupper(trim($status));
            if (!in_array($upperStatus, self::ALL_STATUSES, true)) {
                Response::error('Invalid status filter', 422);
            }
            $where[] = 'o.status = :status';
            $params[':status'] = $upperStatus;
        }

        $q = trim((string) ($request->query('q') ?? ''));
        if ($q !== '') {
            $where[] = '(o.receiver_name LIKE :q_name OR o.receiver_phone LIKE :q_phone OR CAST(o.id AS CHAR) = :q_id)';
            $like = '%' . $q . '%';
            $params[':q_name'] = $like;
            $params[':q_phone'] = $like;
            $params[':q_id'] = $q;
        }

        $whereSql = $where === [] ? '' : ('WHERE ' . implode(' AND ', $where));
        $pdo = Database::getConnection();

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM orders o {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql = "SELECT o.id, o.user_id, u.full_name AS customer_name, u.email AS customer_email,
                       o.status, o.receiver_name, o.receiver_phone, o.shipping_address, o.created_at,
                       COUNT(oi.id) AS item_count,
                       COALESCE(SUM(oi.quantity), 0) AS total_quantity,
                       COALESCE(SUM(oi.quantity * oi.unit_price), 0) AS total_amount
                FROM orders o
                INNER JOIN users u ON u.id = o.user_id
                LEFT JOIN order_items oi ON oi.order_id = o.id
                {$whereSql}
                GROUP BY o.id, o.user_id, u.full_name, u.email,
                         o.status, o.receiver_name, o.receiver_phone, o.shipping_address, o.created_at
                ORDER BY o.created_at DESC, o.id DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $pdo->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $orders = array_map(static function (array $row): array {
            return [
                'id' => (int) $row['id'],
                'user_id' => (int) $row['user_id'],
                'customer_name' => $row['customer_name'],
                'customer_email' => $row['customer_email'],
                'status' => $row['status'],
                'receiver_name' => $row['receiver_name'],
                'receiver_phone' => $row['receiver_phone'],
                'shipping_address' => $row['shipping_address'],
                'created_at' => $row['created_at'],
                'item_count' => (int) $row['item_count'],
                'total_quantity' => (int) $row['total_quantity'],
                'total_amount' => (int) $row['total_amount'],
            ];
        }, $stmt->fetchAll());

        Response::success($orders, 'Orders retrieved', 200, [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'total_pages' => $limit > 0 ? (int) ceil($total / $limit) : 0,
        ]);
    }

    public function show(Request $request): void
    {
        $id = Validator::parsePositiveInt($request->param('id'));
        if ($id === null) {
            Response::error('Invalid order id', 422);
        }

        $pdo = Database::getConnection();
        $order = $this->fetchOrderDetail($pdo, $id);

        if (!$order) {
            Response::error('Order not found', 404);
        }

        $currentUser = $request->user();
        $isAdmin = ($currentUser['role'] ?? '') === 'ADMIN';
        if (!$isAdmin && $order['user_id'] !== (int) $currentUser['id']) {
            Response::error('Forbidden: You can only view your own orders', 403);
        }

        Response::success($order);
    }

    public function store(Request $request): void
    {
        $currentUser = $request->user();
        $body = $request->body();
        $errors = [];

        $receiverName = Validator::requireNonEmptyString($body, 'receiver_name', 100, $errors, 'Receiver name');
        $receiverPhone = Validator::requireNonEmptyString($body, 'receiver_phone', 20, $errors, 'Receiver phone');
        $shippingAddress = Validator::requireNonEmptyString($body, 'shipping_address', 300, $errors, 'Shipping address');

        $rawItems = $body['items'] ?? null;
        if (!is_array($rawItems) || $rawItems === []) {
            $errors['items'] = 'At least one order item is required';
            $rawItems = [];
        }

        // Merge duplicate variant_ids cleanly while validating each line item
        $mergedQuantities = [];
        foreach ($rawItems as $idx => $item) {
            if (!is_array($item)) {
                $errors["items.{$idx}"] = 'Each item must be an object';
                continue;
            }

            $variantId = Validator::parsePositiveInt($item['variant_id'] ?? null);
            $quantity = Validator::parsePositiveInt($item['quantity'] ?? null);

            if ($variantId === null) {
                $errors["items.{$idx}.variant_id"] = 'Valid variant_id is required';
                continue;
            }
            if ($quantity === null) {
                $errors["items.{$idx}.quantity"] = 'Quantity must be a positive integer';
                continue;
            }

            $mergedQuantities[$variantId] = ($mergedQuantities[$variantId] ?? 0) + $quantity;
        }

        if ($errors !== []) {
            Response::error('Validation failed', 422, $errors);
        }

        // Lock variants in deterministic ascending ID order to avoid deadlocks
        ksort($mergedQuantities);
        $variantIds = array_keys($mergedQuantities);

        $pdo = Database::getConnection();
        $pdo->beginTransaction();

        try {
            $placeholders = implode(',', array_fill(0, count($variantIds), '?'));
            $lockStmt = $pdo->prepare(
                "SELECT pv.id AS variant_id, pv.product_id, pv.size, pv.color, pv.stock,
                        p.name AS product_name, p.price, p.active
                 FROM product_variants pv
                 INNER JOIN products p ON p.id = pv.product_id
                 WHERE pv.id IN ({$placeholders})
                 ORDER BY pv.id ASC
                 FOR UPDATE"
            );
            $lockStmt->execute($variantIds);
            $lockedRows = $lockStmt->fetchAll();

            $variantsById = [];
            foreach ($lockedRows as $row) {
                $variantsById[(int) $row['variant_id']] = $row;
            }

            foreach ($mergedQuantities as $variantId => $qty) {
                if (!isset($variantsById[$variantId])) {
                    $pdo->rollBack();
                    Response::error("Product variant #{$variantId} not found", 404);
                }

                $variant = $variantsById[$variantId];
                if (!(bool) $variant['active']) {
                    $pdo->rollBack();
                    Response::error("Product '{$variant['product_name']}' is no longer available", 409);
                }

                if ((int) $variant['stock'] < $qty) {
                    $pdo->rollBack();
                    Response::error(
                        "Insufficient stock for '{$variant['product_name']}' ({$variant['size']} / {$variant['color']}): available {$variant['stock']}, requested {$qty}",
                        409
                    );
                }
            }

            $orderStmt = $pdo->prepare(
                'INSERT INTO orders (user_id, status, receiver_name, receiver_phone, shipping_address)
                 VALUES (:user_id, :status, :receiver_name, :receiver_phone, :shipping_address)'
            );
            $orderStmt->execute([
                ':user_id' => (int) $currentUser['id'],
                ':status' => 'PENDING',
                ':receiver_name' => $receiverName,
                ':receiver_phone' => $receiverPhone,
                ':shipping_address' => $shippingAddress,
            ]);
            $orderId = (int) $pdo->lastInsertId();

            $itemStmt = $pdo->prepare(
                'INSERT INTO order_items (order_id, variant_id, quantity, unit_price)
                 VALUES (:order_id, :variant_id, :quantity, :unit_price)'
            );
            $stockStmt = $pdo->prepare(
                'UPDATE product_variants SET stock = stock - :quantity WHERE id = :variant_id'
            );

            foreach ($mergedQuantities as $variantId => $qty) {
                $variant = $variantsById[$variantId];
                $itemStmt->execute([
                    ':order_id' => $orderId,
                    ':variant_id' => $variantId,
                    ':quantity' => $qty,
                    ':unit_price' => (int) $variant['price'],
                ]);
                $stockStmt->execute([
                    ':quantity' => $qty,
                    ':variant_id' => $variantId,
                ]);
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        Response::success($this->fetchOrderDetail($pdo, $orderId), 'Order created', 201);
    }

    public function updateStatus(Request $request): void
    {
        $id = Validator::parsePositiveInt($request->param('id'));
        if ($id === null) {
            Response::error('Invalid order id', 422);
        }

        $targetStatus = strtoupper(trim((string) $request->body('status', '')));
        if (!in_array($targetStatus, self::ALL_STATUSES, true)) {
            Response::error('Validation failed', 422, [
                'status' => 'Must be one of: ' . implode(', ', self::ALL_STATUSES),
            ]);
        }

        $this->transitionOrderStatus($request, $id, $targetStatus);
    }

    public function cancel(Request $request): void
    {
        $id = Validator::parsePositiveInt($request->param('id'));
        if ($id === null) {
            Response::error('Invalid order id', 422);
        }

        $this->transitionOrderStatus($request, $id, 'CANCELLED');
    }

    public function requestReturn(Request $request): void
    {
        $id = Validator::parsePositiveInt($request->param('id'));
        if ($id === null) {
            Response::error('Invalid order id', 422);
        }

        $this->transitionOrderStatus($request, $id, 'RETURN_REQUESTED');
    }

    private function transitionOrderStatus(Request $request, int $orderId, string $targetStatus): void
    {
        $currentUser = $request->user();
        $isAdmin = ($currentUser['role'] ?? '') === 'ADMIN';

        $pdo = Database::getConnection();
        $pdo->beginTransaction();

        try {
            $orderStmt = $pdo->prepare('SELECT * FROM orders WHERE id = :id LIMIT 1 FOR UPDATE');
            $orderStmt->execute([':id' => $orderId]);
            $order = $orderStmt->fetch();

            if (!$order) {
                $pdo->rollBack();
                Response::error('Order not found', 404);
            }

            if (!$isAdmin && (int) $order['user_id'] !== (int) $currentUser['id']) {
                $pdo->rollBack();
                Response::error('Forbidden: You cannot modify another user\'s order', 403);
            }

            $currentStatus = $order['status'];
            $allowedMap = $isAdmin ? self::ADMIN_TRANSITIONS : self::CUSTOMER_TRANSITIONS;
            $allowedNext = $allowedMap[$currentStatus] ?? [];

            if (!in_array($targetStatus, $allowedNext, true)) {
                $pdo->rollBack();
                Response::error(
                    "Cannot transition order from {$currentStatus} to {$targetStatus}",
                    409
                );
            }

            $updateStmt = $pdo->prepare('UPDATE orders SET status = :status WHERE id = :id');
            $updateStmt->execute([':status' => $targetStatus, ':id' => $orderId]);

            // Restore variant stock when transitioning into a cancelled or returned terminal state
            if (
                in_array($targetStatus, self::STOCK_RESTORING_STATUSES, true) &&
                !in_array($currentStatus, self::STOCK_RESTORING_STATUSES, true)
            ) {
                $itemsStmt = $pdo->prepare(
                    'SELECT variant_id, quantity FROM order_items WHERE order_id = :order_id ORDER BY variant_id ASC'
                );
                $itemsStmt->execute([':order_id' => $orderId]);
                $restoreStmt = $pdo->prepare(
                    'UPDATE product_variants SET stock = stock + :quantity WHERE id = :variant_id'
                );

                foreach ($itemsStmt->fetchAll() as $item) {
                    $restoreStmt->execute([
                        ':quantity' => (int) $item['quantity'],
                        ':variant_id' => (int) $item['variant_id'],
                    ]);
                }
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        Response::success(
            $this->fetchOrderDetail($pdo, $orderId),
            "Order status updated to {$targetStatus}"
        );
    }

    private function fetchOrderDetail(PDO $pdo, int $orderId): ?array
    {
        $stmt = $pdo->prepare(
            'SELECT o.id, o.user_id, u.full_name AS customer_name, u.email AS customer_email,
                    o.status, o.receiver_name, o.receiver_phone, o.shipping_address, o.created_at
             FROM orders o
             INNER JOIN users u ON u.id = o.user_id
             WHERE o.id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $orderId]);
        $order = $stmt->fetch();

        if (!$order) {
            return null;
        }

        $itemsStmt = $pdo->prepare(
            'SELECT oi.id, oi.order_id, oi.variant_id, oi.quantity, oi.unit_price,
                    pv.product_id, pv.size, pv.color,
                    p.name AS product_name, p.image_url
             FROM order_items oi
             INNER JOIN product_variants pv ON pv.id = oi.variant_id
             INNER JOIN products p ON p.id = pv.product_id
             WHERE oi.order_id = :order_id
             ORDER BY oi.id ASC'
        );
        $itemsStmt->execute([':order_id' => $orderId]);

        $totalAmount = 0;
        $totalQuantity = 0;
        $items = [];

        foreach ($itemsStmt->fetchAll() as $row) {
            $qty = (int) $row['quantity'];
            $unitPrice = (int) $row['unit_price'];
            $lineTotal = $qty * $unitPrice;
            $totalAmount += $lineTotal;
            $totalQuantity += $qty;

            $items[] = [
                'id' => (int) $row['id'],
                'variant_id' => (int) $row['variant_id'],
                'product_id' => (int) $row['product_id'],
                'product_name' => $row['product_name'],
                'image_url' => $row['image_url'],
                'size' => $row['size'],
                'color' => $row['color'],
                'quantity' => $qty,
                'unit_price' => $unitPrice,
                'line_total' => $lineTotal,
            ];
        }

        return [
            'id' => (int) $order['id'],
            'user_id' => (int) $order['user_id'],
            'customer_name' => $order['customer_name'],
            'customer_email' => $order['customer_email'],
            'status' => $order['status'],
            'receiver_name' => $order['receiver_name'],
            'receiver_phone' => $order['receiver_phone'],
            'shipping_address' => $order['shipping_address'],
            'created_at' => $order['created_at'],
            'item_count' => count($items),
            'total_quantity' => $totalQuantity,
            'total_amount' => $totalAmount,
            'items' => $items,
        ];
    }
}
