<?php

declare(strict_types=1);

use App\Core\Auth;
use PHPUnit\Framework\TestCase;

final class AuthTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public function testCheckFalseWhenNoUser(): void
    {
        $this->assertFalse(Auth::check());
        $this->assertNull(Auth::user());
    }

    public function testIsAdminTrueForAdminSession(): void
    {
        $_SESSION['user'] = ['id' => 1, 'name' => 'Store Admin', 'role' => 'admin'];

        $this->assertTrue(Auth::check());
        $this->assertTrue(Auth::isAdmin());
    }

    public function testIsAdminFalseForResident(): void
    {
        $_SESSION['user'] = ['id' => 2, 'name' => 'Keisha', 'role' => 'resident'];

        $this->assertTrue(Auth::check());
        $this->assertFalse(Auth::isAdmin());
    }

    public function testIdReturnsSessionUserId(): void
    {
        $_SESSION['user'] = ['id' => 7, 'name' => 'Dwayne', 'role' => 'resident'];

        $this->assertSame(7, Auth::id());
    }
}
