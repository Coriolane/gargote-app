<?php

class CommandeModel
{
    private static function db(): PDO
    {
        return Flight::db();
    }

    private static function transaction(callable $operation)
    {
        $db = self::db();
        $ownsTransaction = !$db->inTransaction();
        if ($ownsTransaction) {
            $db->beginTransaction();
        }

        try {
            $result = $operation($db);
            if ($ownsTransaction) {
                $db->commit();
            }
            return $result;
        } catch (Throwable $exception) {
            if ($ownsTransaction && $db->inTransaction()) {
                $db->rollBack();
            }
            throw $exception;
        }
    }

    public static function lister(array $filtres = [], ?array $utilisateur = null): array
    {
        $query = trim((string) ($filtres['q'] ?? ''));
        $status = (string) ($filtres['statut'] ?? '');
        $date = (string) ($filtres['date'] ?? '');
        $overdue = ($filtres['retard'] ?? '') === '1';
        $sort = (string) ($filtres['sort'] ?? 'created_at');
        $direction = strtolower((string) ($filtres['dir'] ?? 'desc')) === 'asc' ? 'ASC' : 'DESC';
        $columns = [
            'id' => 'o.id',
            'customer' => 'c.name',
            'status' => 'o.status',
            'total' => 'total',
            'created_at' => 'o.created_at',
        ];
        $column = $columns[$sort] ?? $columns['created_at'];
        $where = [];
        $params = [];

        if ($utilisateur !== null
            && !in_array($utilisateur['role'] ?? '', ['gestionnaire', 'administrateur'], true)) {
            $where[] = 'o.user_id = ?';
            $params[] = (int) $utilisateur['id'];
        }
        $where[] = 'o.deleted_at IS NULL';
        if ($query !== '') {
            $where[] = '(c.name LIKE ? OR u.name LIKE ?)';
            $params[] = '%' . $query . '%';
            $params[] = '%' . $query . '%';
        }
        if (in_array($status, ['draft', 'validated', 'delivered', 'cancelled'], true)) {
            $where[] = 'o.status = ?';
            $params[] = $status;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $where[] = 'date(o.created_at) = date(?)';
            $params[] = $date;
        }
        if ($overdue) {
            $where[] = 'o.status IN ("draft", "validated")
                        AND datetime(o.created_at) < datetime("now", "-1 day")';
        }

        $stmt = self::db()->prepare(
            'SELECT o.id, o.status, o.created_at, c.name AS customer_name, u.name AS user_name,
                    COALESCE(SUM(l.quantity * l.unit_price), 0) AS total
             FROM orders o
             JOIN customers c ON c.id = o.customer_id
             JOIN users u ON u.id = o.user_id
             LEFT JOIN order_lines l ON l.order_id = o.id
             WHERE ' . implode(' AND ', $where) . '
             GROUP BY o.id
             ORDER BY ' . $column . ' ' . $direction
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function trouver(int $id): ?array
    {
        $stmt = self::db()->prepare(
            'SELECT o.*, c.name AS customer_name, u.name AS user_name
             FROM orders o
             JOIN customers c ON c.id = o.customer_id
             JOIN users u ON u.id = o.user_id
             WHERE o.id = ? AND o.deleted_at IS NULL'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function lignes(int $orderId): array
    {
        $stmt = self::db()->prepare(
            'SELECT l.*, p.name AS product_name
             FROM order_lines l
             JOIN products p ON p.id = l.product_id
             WHERE l.order_id = ?
             ORDER BY l.id'
        );
        $stmt->execute([$orderId]);
        return $stmt->fetchAll();
    }

    public static function lignesPourModification(int $orderId): array
    {
        $stmt = self::db()->prepare(
            'SELECT product_id, quantity
             FROM order_lines
             WHERE order_id = ?
             ORDER BY id'
        );
        $stmt->execute([$orderId]);
        return $stmt->fetchAll();
    }

    public static function historiqueStatuts(int $orderId): array
    {
        $stmt = self::db()->prepare(
            'SELECT h.*, u.name AS user_name
             FROM order_status_history h
             LEFT JOIN users u ON u.id = h.user_id
             WHERE h.order_id = ?
             ORDER BY h.changed_at ASC, h.id ASC'
        );
        $stmt->execute([$orderId]);
        return $stmt->fetchAll();
    }

    public static function clientsChoisissables(?int $inclureId = null): array
    {
        $stmt = self::db()->prepare(
            'SELECT id, name
             FROM customers
             WHERE deleted_at IS NULL OR id = ?
             ORDER BY name'
        );
        $stmt->execute([$inclureId ?? 0]);
        return $stmt->fetchAll();
    }

    public static function produitsChoisissables(bool $inclureStockNul = false): array
    {
        $conditionStock = $inclureStockNul ? '' : ' AND p.stock > 0';
        return self::db()->query(
            'SELECT p.id, p.name, p.price, p.stock, c.name AS category_name
             FROM products p
             JOIN categories c ON c.id = p.category_id
             WHERE p.deleted_at IS NULL' . $conditionStock . '
             ORDER BY p.name'
        )->fetchAll();
    }

    public static function produitDisponible(int $productId): ?array
    {
        $stmt = self::db()->prepare(
            'SELECT id, name, price, stock
             FROM products
             WHERE id = ? AND deleted_at IS NULL'
        );
        $stmt->execute([$productId]);
        return $stmt->fetch() ?: null;
    }

    private static function entierPositif($value): ?int
    {
        if (!is_int($value) && !is_string($value)) {
            return null;
        }

        $integer = filter_var($value, FILTER_VALIDATE_INT);
        return $integer !== false && $integer > 0 ? $integer : null;
    }

    public static function valider(array $data): array
    {
        $errors = [];
        if (array_key_exists('customer_id', $data)) {
            $customerId = self::entierPositif($data['customer_id']);
            if ($customerId === null || !self::clientActif($customerId)) {
                $errors['customer_id'] = 'Choisissez un client valide.';
            }
        }

        $lines = $data['lines'] ?? null;
        if (!is_array($lines) || $lines === []) {
            $errors['lines'] = 'Ajoutez au moins une ligne à la commande.';
            return $errors;
        }

        foreach ($lines as $line) {
            if (!is_array($line)) {
                $errors['lines'] = 'Une ligne contient un produit invalide.';
                continue;
            }

            $productId = self::entierPositif($line['product_id'] ?? null);
            $quantity = self::entierPositif($line['quantity'] ?? null);
            if ($productId === null) {
                $errors['lines'] = 'Une ligne contient un produit invalide.';
                continue;
            }
            if ($quantity === null) {
                $errors['lines'] = 'Chaque quantité doit être supérieure à zéro.';
                continue;
            }

            $product = self::produitDisponible($productId);
            if ($product === null) {
                $errors['lines'] = 'Une ligne contient un produit invalide.';
                continue;
            }
            if ($quantity > (int) $product['stock']) {
                $errors['lines'] = 'La quantité demandée dépasse le stock disponible pour '
                    . $product['name'] . '.';
            }
        }

        return $errors;
    }

    public static function lignesAvecPrixCatalogue(array $lines): array
    {
        $preparedLines = [];
        foreach ($lines as $line) {
            $productId = (int) $line['product_id'];
            $quantity = (int) $line['quantity'];
            $product = self::produitDisponible($productId);
            if ($product === null || $quantity > (int) $product['stock']) {
                throw new DomainException('Le produit ou son stock a changé après la validation.');
            }

            $preparedLines[] = [
                'product_id' => $productId,
                'quantity' => $quantity,
                'unit_price' => (int) $product['price'],
            ];
        }

        return $preparedLines;
    }

    public static function creer(array $data): int
    {
        return self::transaction(function (PDO $db) use ($data): int {
            $stmt = $db->prepare(
                'INSERT INTO orders (customer_id, user_id, status)
                 VALUES (?, ?, "draft")'
            );
            $stmt->execute([(int) $data['customer_id'], (int) $data['user_id']]);
            $orderId = (int) $db->lastInsertId();

            $stmt = $db->prepare(
                'INSERT INTO order_status_history (order_id, user_id, old_status, new_status)
                 VALUES (?, ?, NULL, "draft")'
            );
            $stmt->execute([$orderId, (int) $data['user_id']]);

            $stmt = $db->prepare(
                'INSERT INTO order_lines (order_id, product_id, quantity, unit_price)
                 VALUES (?, ?, ?, ?)'
            );
            foreach ($data['lines'] as $line) {
                $stmt->execute([
                    $orderId,
                    (int) $line['product_id'],
                    (int) $line['quantity'],
                    (int) $line['unit_price'],
                ]);
            }
            return $orderId;
        });
    }

    public static function modifier(int $id, array $lines): bool
    {
        return self::transaction(function (PDO $db) use ($id, $lines): bool {
            $stmt = $db->prepare(
                'SELECT id FROM orders WHERE id = ? AND deleted_at IS NULL'
            );
            $stmt->execute([$id]);
            if (!$stmt->fetchColumn()) {
                return false;
            }

            $stmt = $db->prepare(
                'SELECT product_id, unit_price FROM order_lines WHERE order_id = ? ORDER BY id'
            );
            $stmt->execute([$id]);
            $prices = [];
            foreach ($stmt->fetchAll() as $existingLine) {
                $prices[(int) $existingLine['product_id']] ??= (int) $existingLine['unit_price'];
            }

            $db->prepare('DELETE FROM order_lines WHERE order_id = ?')->execute([$id]);
            $stmt = $db->prepare(
                'INSERT INTO order_lines (order_id, product_id, quantity, unit_price)
                 VALUES (?, ?, ?, ?)'
            );
            foreach ($lines as $line) {
                $productId = (int) $line['product_id'];
                $stmt->execute([
                    $id,
                    $productId,
                    (int) $line['quantity'],
                    $prices[$productId] ?? (int) $line['unit_price'],
                ]);
            }
            return true;
        });
    }

    public static function changerStatut(
        int $orderId,
        string $ancien,
        string $nouveau,
        ?int $userId
    ): bool {
        return self::transaction(function (PDO $db) use ($orderId, $ancien, $nouveau, $userId): bool {
            $stmt = $db->prepare(
                'UPDATE orders
                 SET status = ?
                 WHERE id = ? AND status = ? AND deleted_at IS NULL'
            );
            $stmt->execute([$nouveau, $orderId, $ancien]);
            if ($stmt->rowCount() !== 1) {
                return false;
            }

            $stmt = $db->prepare(
                'INSERT INTO order_status_history (order_id, user_id, old_status, new_status)
                 VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$orderId, $userId, $ancien, $nouveau]);

            $stmt = $db->prepare(
                'INSERT INTO action_logs (user_id, action, entity, entity_id, details)
                 VALUES (?, ?, "commandes", ?, ?)'
            );
            $stmt->execute([
                $userId,
                $nouveau === 'cancelled' ? 'annulation' : 'changement_statut',
                $orderId,
                $ancien . ' -> ' . $nouveau,
            ]);
            return true;
        });
    }

    public static function supprimer(int $id, ?int $userId = null): bool
    {
        return self::transaction(function (PDO $db) use ($id, $userId): bool {
            $stmt = $db->prepare(
                'UPDATE orders
                 SET deleted_at = datetime("now")
                 WHERE id = ? AND deleted_at IS NULL'
            );
            $stmt->execute([$id]);
            if ($stmt->rowCount() !== 1) {
                return false;
            }

            $stmt = $db->prepare(
                'INSERT INTO action_logs (user_id, action, entity, entity_id, details)
                 VALUES (?, "suppression_logique", "commandes", ?, "Commande déplacée dans la corbeille")'
            );
            $stmt->execute([$userId, $id]);
            return true;
        });
    }

    public static function commandesPourTableauDeBord(string $debut, string $fin): array
    {
        $db = self::db();
        $stmt = $db->prepare(
            'SELECT COUNT(*) FROM orders
             WHERE deleted_at IS NULL
               AND date(created_at) BETWEEN date(?) AND date(?)'
        );
        $stmt->execute([$debut, $fin]);
        $ordersInPeriod = (int) $stmt->fetchColumn();

        $stmt = $db->prepare(
            'SELECT COUNT(*) FROM orders
             WHERE deleted_at IS NULL
               AND status IN ("draft", "validated")
               AND date(created_at) BETWEEN date(?) AND date(?)'
        );
        $stmt->execute([$debut, $fin]);
        $pendingOrders = (int) $stmt->fetchColumn();

        $stmt = $db->prepare(
            'SELECT COALESCE(SUM(l.quantity * l.unit_price), 0)
             FROM orders o
             JOIN order_lines l ON l.order_id = o.id
             WHERE o.deleted_at IS NULL AND o.status = "delivered"
               AND date(o.created_at) BETWEEN date(?) AND date(?)'
        );
        $stmt->execute([$debut, $fin]);
        $revenue = (int) $stmt->fetchColumn();

        $stmt = $db->prepare(
            'SELECT COUNT(*) FROM orders
             WHERE deleted_at IS NULL AND date(created_at) = date(?)'
        );
        $stmt->execute([$fin]);
        $ordersToday = (int) $stmt->fetchColumn();

        $stmt = $db->prepare(
            'SELECT date(o.created_at) AS jour,
                    COALESCE(SUM(l.quantity * l.unit_price), 0) AS total
             FROM orders o
             JOIN order_lines l ON l.order_id = o.id
             WHERE o.deleted_at IS NULL AND o.status = "delivered"
               AND date(o.created_at) BETWEEN date(?) AND date(?)
             GROUP BY date(o.created_at)
             ORDER BY jour'
        );
        $stmt->execute([$debut, $fin]);

        return [
            'commandesPeriode' => $ordersInPeriod,
            'commandesEnAttente' => $pendingOrders,
            'chiffreAffaires' => $revenue,
            'commandesDuJour' => $ordersToday,
            'evolution' => $stmt->fetchAll(),
            'commandesEnRetard' => (int) $db->query(
                'SELECT COUNT(*) FROM orders
                 WHERE deleted_at IS NULL
                   AND status IN ("draft", "validated")
                   AND datetime(created_at) < datetime("now", "-1 day")'
            )->fetchColumn(),
        ];
    }

    public static function commandesDuClient(int $customerId): array
    {
        $stmt = self::db()->prepare(
            'SELECT o.id, o.status, o.created_at,
                    COALESCE(SUM(l.quantity * l.unit_price), 0) AS total
             FROM orders o
             LEFT JOIN order_lines l ON l.order_id = o.id
             WHERE o.customer_id = ? AND o.deleted_at IS NULL
             GROUP BY o.id
             ORDER BY o.created_at DESC'
        );
        $stmt->execute([$customerId]);
        return $stmt->fetchAll();
    }

    public static function clientADesCommandes(int $customerId): bool
    {
        $stmt = self::db()->prepare('SELECT 1 FROM orders WHERE customer_id = ? LIMIT 1');
        $stmt->execute([$customerId]);
        return (bool) $stmt->fetchColumn();
    }

    public static function produitUtiliseDansCommande(int $productId): bool
    {
        $stmt = self::db()->prepare('SELECT 1 FROM order_lines WHERE product_id = ? LIMIT 1');
        $stmt->execute([$productId]);
        return (bool) $stmt->fetchColumn();
    }

    public static function corbeille(): array
    {
        return self::db()->query(
            'SELECT id, deleted_at FROM orders
             WHERE deleted_at IS NOT NULL
             ORDER BY deleted_at DESC'
        )->fetchAll();
    }

    public static function trouverDansCorbeille(int $id): ?array
    {
        $stmt = self::db()->prepare(
            'SELECT id, customer_id FROM orders WHERE id = ? AND deleted_at IS NOT NULL'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function clientActif(int $customerId): bool
    {
        $stmt = self::db()->prepare(
            'SELECT 1 FROM customers WHERE id = ? AND deleted_at IS NULL'
        );
        $stmt->execute([$customerId]);
        return (bool) $stmt->fetchColumn();
    }

    public static function restaurer(int $id, ?int $userId = null): bool
    {
        return self::transaction(function (PDO $db) use ($id, $userId): bool {
            $stmt = $db->prepare(
                'UPDATE orders SET deleted_at = NULL
                 WHERE id = ? AND deleted_at IS NOT NULL'
            );
            $stmt->execute([$id]);
            if ($stmt->rowCount() !== 1) {
                return false;
            }

            $stmt = $db->prepare(
                'INSERT INTO action_logs (user_id, action, entity, entity_id, details)
                 VALUES (?, "restauration", "commandes", ?, "Restauration depuis la corbeille")'
            );
            $stmt->execute([$userId, $id]);
            return true;
        });
    }

    public static function supprimerDefinitivement(int $id, ?int $userId = null): bool
    {
        return self::transaction(function (PDO $db) use ($id, $userId): bool {
            $stmt = $db->prepare(
                'DELETE FROM orders WHERE id = ? AND deleted_at IS NOT NULL'
            );
            $stmt->execute([$id]);
            if ($stmt->rowCount() !== 1) {
                return false;
            }

            $stmt = $db->prepare(
                'INSERT INTO action_logs (user_id, action, entity, entity_id, details)
                 VALUES (?, "suppression_definitive", "commandes", ?, "Suppression définitive depuis la corbeille")'
            );
            $stmt->execute([$userId, $id]);
            return true;
        });
    }
}
