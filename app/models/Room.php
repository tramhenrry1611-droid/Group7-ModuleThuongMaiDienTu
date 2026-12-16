<?php
class Room
{
    private const STATUSES = ['available', 'rented', 'hidden'];

    public function __construct(private PDO $db) {}

    public function listPublic(array $filters = [], int $page = 1, int $perPage = 12): array
    {
        return $this->queryRooms($filters, $page, $perPage, null, true);
    }

    public function listForLandlord(
        int $landlordId,
        int $page = 1,
        int $perPage = 20,
        array $filters = []
    ): array
    {
        return $this->queryRooms($filters, $page, $perPage, $landlordId, false);
    }

    private function queryRooms(
        array $filters,
        int $page,
        int $perPage,
        ?int $landlordId,
        bool $publicOnly
    ): array {
        $page = max(1, $page);
        $perPage = min(50, max(1, $perPage));
        $where = [];
        $params = [];

        if ($publicOnly) {
            $where[] = 'r.status = ?';
            $params[] = 'available';
        }
        if ($landlordId !== null) {
            $where[] = 'r.landlord_id = ?';
            $params[] = $landlordId;
        }

        $query = isset($filters['q']) && is_string($filters['q']) ? trim($filters['q']) : '';
        if ($query !== '') {
            $where[] = '(r.title LIKE ? OR r.address LIKE ?)';
            $params[] = '%' . $query . '%';
            $params[] = '%' . $query . '%';
        }
        $location = isset($filters['location']) && is_string($filters['location'])
            ? trim($filters['location'])
            : '';
        if ($location !== '') {
            $where[] = 'r.address LIKE ?';
            $params[] = '%' . $location . '%';
        }
        foreach (['min_price' => '>=', 'max_price' => '<=', 'min_area' => '>=', 'max_area' => '<='] as $key => $operator) {
            if (isset($filters[$key]) && is_numeric($filters[$key]) && (float) $filters[$key] >= 0) {
                $column = str_ends_with($key, 'price') ? 'r.price' : 'r.area';
                $where[] = "$column $operator ?";
                $params[] = (float) $filters[$key];
            }
        }
        if (!$publicOnly && in_array($filters['status'] ?? '', self::STATUSES, true)) {
            $where[] = 'r.status = ?';
            $params[] = $filters['status'];
        }

        $sorts = [
            'price_asc' => 'r.price ASC, r.id DESC',
            'price_desc' => 'r.price DESC, r.id DESC',
            'newest' => 'r.created_at DESC, r.id DESC',
        ];
        $sortKey = isset($filters['sort']) && is_string($filters['sort']) ? $filters['sort'] : 'newest';
        $sort = $sorts[$sortKey] ?? $sorts['newest'];
        $clause = $where ? ' WHERE ' . implode(' AND ', $where) : '';

        $count = $this->db->prepare('SELECT COUNT(*) FROM rooms r' . $clause);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $statement = $this->db->prepare(
            'SELECT r.*, u.name AS landlord_name FROM rooms r '
            . 'JOIN users u ON u.id = r.landlord_id' . $clause
            . " ORDER BY $sort LIMIT $perPage OFFSET $offset"
        );
        $statement->execute($params);
        $items = $statement->fetchAll(PDO::FETCH_ASSOC);
        $this->attachImages($items);

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'pages' => max(1, (int) ceil($total / $perPage)),
        ];
    }

    public function findById(int $id, bool $publicOnly = false): ?array
    {
        $sql = 'SELECT r.*, u.name AS landlord_name, u.phone AS landlord_phone '
            . 'FROM rooms r JOIN users u ON u.id = r.landlord_id WHERE r.id = ?';
        if ($publicOnly) {
            $sql .= " AND r.status = 'available'";
        }
        $statement = $this->db->prepare($sql);
        $statement->execute([$id]);
        $room = $statement->fetch(PDO::FETCH_ASSOC);
        if (!$room) {
            return null;
        }
        $rooms = [$room];
        $this->attachImages($rooms);
        return $rooms[0];
    }

    public function findOwned(int $id, int $landlordId): ?array
    {
        $statement = $this->db->prepare(
            'SELECT r.*, u.name AS landlord_name FROM rooms r '
            . 'JOIN users u ON u.id = r.landlord_id WHERE r.id = ? AND r.landlord_id = ?'
        );
        $statement->execute([$id, $landlordId]);
        $room = $statement->fetch(PDO::FETCH_ASSOC);
        if (!$room) {
            return null;
        }
        $rooms = [$room];
        $this->attachImages($rooms);
        return $rooms[0];
    }

    public function create(int $landlordId, array $data, array $imagePaths = []): int
    {
        $clean = $this->validate($data);
        $this->db->beginTransaction();
        try {
            $statement = $this->db->prepare(
                'INSERT INTO rooms (landlord_id, title, address, price, area, description, image, status) '
                . 'VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $statement->execute([
                $landlordId,
                $clean['title'],
                $clean['address'],
                $clean['price'],
                $clean['area'],
                $clean['description'],
                $imagePaths[0] ?? null,
                $clean['status'],
            ]);
            $id = (int) $this->db->lastInsertId();
            $this->insertImages($id, $imagePaths);
            $this->db->commit();
            return $id;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function updateOwned(
        int $id,
        int $landlordId,
        array $data,
        array $newImagePaths = [],
        array $removeImageIds = []
    ): array|false {
        $clean = $this->validate($data);
        $this->db->beginTransaction();
        try {
            $lock = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
            $owned = $this->db->prepare(
                'SELECT image FROM rooms WHERE id = ? AND landlord_id = ?' . $lock
            );
            $owned->execute([$id, $landlordId]);
            $room = $owned->fetch(PDO::FETCH_ASSOC);
            if (!$room) {
                $this->db->rollBack();
                return false;
            }

            $removeImageIds = $this->normalizeImageIds($removeImageIds);
            $removedPaths = [];
            if ($removeImageIds) {
                $placeholders = implode(',', array_fill(0, count($removeImageIds), '?'));
                $removed = $this->db->prepare(
                    "SELECT path FROM room_images WHERE room_id = ? AND id IN ($placeholders)"
                );
                $removed->execute(array_merge([$id], $removeImageIds));
                $removedPaths = $removed->fetchAll(PDO::FETCH_COLUMN);
                $delete = $this->db->prepare(
                    "DELETE FROM room_images WHERE room_id = ? AND id IN ($placeholders)"
                );
                $delete->execute(array_merge([$id], $removeImageIds));
            }

            $this->insertImages($id, $newImagePaths);
            $images = $this->db->prepare('SELECT path FROM room_images WHERE room_id = ? ORDER BY id');
            $images->execute([$id]);
            $paths = $images->fetchAll(PDO::FETCH_COLUMN);
            $mainImage = $paths[0] ?? ($room['image'] ?? null);
            if (in_array($room['image'], $removedPaths, true)) {
                $mainImage = $paths[0] ?? null;
            } elseif ($newImagePaths && !in_array($room['image'], $paths, true)) {
                $mainImage = $paths[0] ?? null;
            }

            $update = $this->db->prepare(
                'UPDATE rooms SET title = ?, address = ?, price = ?, area = ?, description = ?, '
                . 'status = ?, image = ? WHERE id = ? AND landlord_id = ?'
            );
            $update->execute([
                $clean['title'],
                $clean['address'],
                $clean['price'],
                $clean['area'],
                $clean['description'],
                $clean['status'],
                $mainImage,
                $id,
                $landlordId,
            ]);
            $this->db->commit();
            return $removedPaths;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function deleteOwned(int $id, int $landlordId): array|false
    {
        $this->db->beginTransaction();
        try {
            $lock = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
            $owned = $this->db->prepare(
                'SELECT image FROM rooms WHERE id = ? AND landlord_id = ?' . $lock
            );
            $owned->execute([$id, $landlordId]);
            $room = $owned->fetch(PDO::FETCH_ASSOC);
            if (!$room) {
                $this->db->rollBack();
                return false;
            }

            $booking = $this->db->prepare('SELECT 1 FROM bookings WHERE room_id = ? LIMIT 1');
            $booking->execute([$id]);
            if ($booking->fetchColumn()) {
                throw new DomainException('Phòng đã có lịch sử đặt, không thể xóa. Hãy chuyển trạng thái phòng thay thế.');
            }

            $imageQuery = $this->db->prepare('SELECT path FROM room_images WHERE room_id = ?');
            $imageQuery->execute([$id]);
            $paths = $imageQuery->fetchAll(PDO::FETCH_COLUMN);
            if (!empty($room['image'])) {
                $paths[] = $room['image'];
            }

            $delete = $this->db->prepare('DELETE FROM rooms WHERE id = ? AND landlord_id = ?');
            $delete->execute([$id, $landlordId]);
            $this->db->commit();
            return array_values(array_unique($paths));
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function countByStatus(int $landlordId): array
    {
        $statement = $this->db->prepare(
            'SELECT status, COUNT(*) AS total FROM rooms WHERE landlord_id = ? GROUP BY status'
        );
        $statement->execute([$landlordId]);
        $counts = array_fill_keys(self::STATUSES, 0);
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $counts[$row['status']] = (int) $row['total'];
        }
        $counts['total'] = array_sum($counts);
        return $counts;
    }

    private function validate(array $data): array
    {
        $title = $data['title'] ?? '';
        $address = $data['address'] ?? '';
        $description = $data['description'] ?? '';
        if (!is_string($title) || !is_string($address) || !is_string($description)) {
            throw new InvalidArgumentException('Các trường văn bản phải có định dạng hợp lệ.');
        }
        $title = trim($title);
        $address = trim($address);
        $description = trim($description);
        $price = $data['price'] ?? null;
        $area = $data['area'] ?? null;
        $status = $data['status'] ?? 'available';
        if (!is_string($status)) {
            throw new InvalidArgumentException('Trạng thái phòng không hợp lệ.');
        }

        if ($title === '' || $this->textLength($title) > 200) {
            throw new InvalidArgumentException('Tên phòng là bắt buộc và không quá 200 ký tự.');
        }
        if ($address === '' || $this->textLength($address) > 255) {
            throw new InvalidArgumentException('Địa chỉ là bắt buộc và không quá 255 ký tự.');
        }
        if (!is_numeric($price) || (float) $price < 0 || (float) $price > 999999999999) {
            throw new InvalidArgumentException('Giá thuê phải là số không âm hợp lệ.');
        }
        if ($area !== null && $area !== '' && (!is_numeric($area) || (float) $area < 0 || (float) $area > 99999.9)) {
            throw new InvalidArgumentException('Diện tích phải là số không âm hợp lệ.');
        }
        if ($this->textLength($description) > 10000) {
            throw new InvalidArgumentException('Mô tả không được vượt quá 10.000 ký tự.');
        }
        if (!in_array($status, self::STATUSES, true)) {
            throw new InvalidArgumentException('Trạng thái phòng không hợp lệ.');
        }

        return [
            'title' => $title,
            'address' => $address,
            'price' => (int) $price,
            'area' => $area === null || $area === '' ? null : (float) $area,
            'description' => $description,
            'status' => $status,
        ];
    }

    private function insertImages(int $roomId, array $paths): void
    {
        if (!$paths) {
            return;
        }
        $statement = $this->db->prepare('INSERT INTO room_images (room_id, path) VALUES (?, ?)');
        foreach ($paths as $path) {
            $statement->execute([$roomId, $path]);
        }
    }

    private function textLength(string $value): int
    {
        if (function_exists('mb_strlen')) {
            return mb_strlen($value, 'UTF-8');
        }
        return preg_match_all('/./us', $value, $matches) ?: strlen($value);
    }

    private function normalizeImageIds(array $imageIds): array
    {
        $normalized = [];
        foreach ($imageIds as $imageId) {
            if (!is_scalar($imageId)) {
                continue;
            }
            $value = filter_var($imageId, FILTER_VALIDATE_INT);
            if ($value !== false && $value > 0) {
                $normalized[] = $value;
            }
        }
        return array_values(array_unique($normalized));
    }

    private function attachImages(array &$rooms): void
    {
        if (!$rooms) {
            return;
        }
        $ids = array_map(static fn (array $room): int => (int) $room['id'], $rooms);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $statement = $this->db->prepare(
            "SELECT id, room_id, path FROM room_images WHERE room_id IN ($placeholders) ORDER BY id"
        );
        $statement->execute($ids);
        $byRoom = [];
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $image) {
            $byRoom[(int) $image['room_id']][] = $image;
        }
        foreach ($rooms as &$room) {
            $images = $byRoom[(int) $room['id']] ?? [];
            if (!$images && !empty($room['image'])) {
                $images[] = ['id' => null, 'path' => $room['image']];
            }
            $room['images'] = $images;
            $room['image'] = $images[0]['path'] ?? ($room['image'] ?? null);
        }
        unset($room);
    }
}
