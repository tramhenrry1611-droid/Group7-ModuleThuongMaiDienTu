<?php
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../app/models/Room.php';
require_once __DIR__ . '/../app/services/RoomImageUploader.php';

class RoomTest extends TestCase
{
    private PDO $db;
    private Room $rooms;
    private int $landlordId;
    private int $otherLandlordId;

    protected function setUp(): void
    {
        $this->db = new PDO('sqlite::memory:');
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->exec(
            "CREATE TABLE users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                phone TEXT,
                role TEXT NOT NULL
            );
            CREATE TABLE rooms (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                landlord_id INTEGER NOT NULL,
                title TEXT NOT NULL,
                address TEXT NOT NULL,
                price NUMERIC NOT NULL,
                area NUMERIC,
                description TEXT,
                image TEXT,
                status TEXT NOT NULL DEFAULT 'available',
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            );
            CREATE TABLE room_images (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                room_id INTEGER NOT NULL,
                path TEXT NOT NULL
            );
            CREATE TABLE bookings (id INTEGER PRIMARY KEY AUTOINCREMENT, room_id INTEGER NOT NULL);"
        );
        $this->db->exec("INSERT INTO users (name, role) VALUES ('Chủ trọ A', 'landlord'), ('Chủ trọ B', 'landlord')");
        $this->landlordId = 1;
        $this->otherLandlordId = 2;
        $this->rooms = new Room($this->db);
    }

    public function testListsAndFindsRoomsWithImages(): void
    {
        $id = $this->rooms->create($this->landlordId, $this->validData(), ['uploads/rooms/aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa.jpg']);

        $result = $this->rooms->listPublic();
        $room = $this->rooms->findById($id, true);

        self::assertSame(1, $result['total']);
        self::assertSame($id, (int) $room['id']);
        self::assertSame('uploads/rooms/aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa.jpg', $room['images'][0]['path']);
    }

    public function testCreateRejectsNegativePriceAndArea(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->rooms->create($this->landlordId, array_merge($this->validData(), ['price' => '-1']));
    }

    public function testUpdateAndDeleteAreRestrictedToOwningLandlord(): void
    {
        $id = $this->rooms->create($this->landlordId, $this->validData());

        self::assertFalse($this->rooms->updateOwned($id, $this->otherLandlordId, $this->validData()));
        self::assertFalse($this->rooms->deleteOwned($id, $this->otherLandlordId));
        self::assertSame('Phòng mẫu', $this->rooms->findById($id)['title']);

        self::assertSame([], $this->rooms->updateOwned(
            $id,
            $this->landlordId,
            array_merge($this->validData(), ['title' => 'Phòng đã sửa'])
        ));
        self::assertSame('Phòng đã sửa', $this->rooms->findOwned($id, $this->landlordId)['title']);
        self::assertSame([], $this->rooms->deleteOwned($id, $this->landlordId));
        self::assertNull($this->rooms->findById($id));
    }

    public function testSearchPriceAreaAndStatusFiltersCombine(): void
    {
        $this->rooms->create($this->landlordId, $this->validData());
        $this->rooms->create($this->landlordId, array_merge($this->validData(), [
            'title' => 'Phòng rộng',
            'address' => 'Quận 3, TP HCM',
            'price' => '6000000',
            'area' => '30',
            'status' => 'rented',
        ]));

        $result = $this->rooms->listPublic([
            'q' => 'Quận 3',
            'min_price' => '3000000',
            'max_price' => '5000000',
            'min_area' => '15',
            'max_area' => '25',
            'sort' => 'price_asc',
        ]);

        self::assertSame(1, $result['total']);
        self::assertSame('Phòng mẫu', $result['items'][0]['title']);
    }

    public function testOwnerCanListOnlyTheirRoomsAndGetStatusCounts(): void
    {
        $this->rooms->create($this->landlordId, $this->validData());
        $this->rooms->create($this->otherLandlordId, $this->validData());
        $this->rooms->create($this->landlordId, array_merge($this->validData(), ['status' => 'rented']));

        $list = $this->rooms->listForLandlord($this->landlordId);
        $counts = $this->rooms->countByStatus($this->landlordId);

        self::assertSame(2, $list['total']);
        self::assertSame(2, $counts['total']);
        self::assertSame(1, $counts['available']);
        self::assertSame(1, $counts['rented']);
    }

    public function testRoomWithBookingCannotBeDeleted(): void
    {
        $id = $this->rooms->create($this->landlordId, $this->validData());
        $statement = $this->db->prepare('INSERT INTO bookings (room_id) VALUES (?)');
        $statement->execute([$id]);

        $this->expectException(DomainException::class);
        $this->rooms->deleteOwned($id, $this->landlordId);
    }

    public function testMissingRoomReturnsNull(): void
    {
        self::assertNull($this->rooms->findById(999));
    }

    public function testUploaderRejectsNonImageAndExecutableContent(): void
    {
        $temporaryFile = tempnam(sys_get_temp_dir(), 'room-upload-test');
        file_put_contents($temporaryFile, '<?php echo "not an image";');
        $uploader = new RoomImageUploader(sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'room-upload-test-target');
        $files = [
            'name' => ['picture.php'],
            'tmp_name' => [$temporaryFile],
            'error' => [UPLOAD_ERR_OK],
            'size' => [filesize($temporaryFile)],
        ];

        try {
            $uploader->store($files);
            self::fail('Expected an invalid image to be rejected.');
        } catch (InvalidArgumentException $exception) {
            self::assertStringContainsString('ảnh', $exception->getMessage());
        } finally {
            unlink($temporaryFile);
        }
    }

    private function validData(): array
    {
        return [
            'title' => 'Phòng mẫu',
            'address' => 'Quận 3, TP HCM',
            'price' => '4000000',
            'area' => '20',
            'description' => 'Phòng sạch sẽ',
            'status' => 'available',
        ];
    }
}
