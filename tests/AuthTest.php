<?php
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../app/models/User.php';
require_once __DIR__ . '/../config/auth.php';

class AuthTest extends TestCase
{
    private User $users;

    protected function setUp(): void
    {
        // CSDL tạm trong bộ nhớ, không đụng dữ liệu thật
        $db = new PDO('sqlite::memory:');
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT, email TEXT UNIQUE, password TEXT, phone TEXT, role TEXT)');
        $this->users = new User($db);
    }

    public function testRegisterHashesPassword(): void
    {
        $id = $this->users->create('An', 'an@test.com', 'matkhau123');
        $this->assertNotSame('matkhau123', $this->users->findById($id)['password']);
    }

    public function testLogin(): void
    {
        $this->users->create('An', 'an@test.com', 'matkhau123');
        $this->assertNotNull($this->users->verify('AN@test.com', 'matkhau123'));
        $this->assertNull($this->users->verify('an@test.com', 'saimatkhau'));
    }

    public function testDuplicateEmailRejected(): void
    {
        $this->users->create('An', 'an@test.com', 'matkhau123');
        $this->expectException(InvalidArgumentException::class);
        $this->users->create('Binh', 'an@test.com', 'matkhau123');
    }

    public function testCannotSelfRegisterAsAdmin(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->users->create('An', 'an@test.com', 'matkhau123', 'admin');
    }

    public function testRoles(): void
    {
        $this->assertTrue(has_role(['role' => 'admin'], 'admin'));
        $this->assertFalse(has_role(['role' => 'tenant'], 'admin', 'landlord'));
        $this->assertFalse(has_role(null, 'tenant'));
    }
}
