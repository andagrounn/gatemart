<?php

declare(strict_types=1);

use App\Core\Database;
use PHPUnit\Framework\TestCase;

/** Admin lot registry management: list + add, admin-only. */
final class LotManageTest extends TestCase
{
    private string $cookies;

    private function base(): string
    {
        return rtrim((string) env('TEST_BASE_URL', 'http://localhost:8080'), '/');
    }

    private function curl(string $path, ?array $post = null): array
    {
        $ch = curl_init($this->base() . $path);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_COOKIEJAR      => $this->cookies,
            CURLOPT_COOKIEFILE     => $this->cookies,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT        => 10,
        ]);
        if ($post !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
        }
        $body = (string) curl_exec($ch);

        return [(int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE), $body];
    }

    private function login(string $email, string $password): void
    {
        $this->cookies = tempnam(sys_get_temp_dir(), 'gmlot');
        [, $page] = $this->curl('/login');
        preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $page, $m);
        $this->curl('/login', ['csrf_token' => $m[1] ?? '', 'email' => $email, 'password' => $password]);
    }

    private function csrfFrom(string $path): string
    {
        [, $body] = $this->curl($path);
        preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $body, $m);

        return $m[1] ?? '';
    }

    protected function setUp(): void
    {
        $probe = @file_get_contents($this->base() . '/login', false, stream_context_create([
            'http' => ['ignore_errors' => true, 'timeout' => 3],
        ]));
        if ($probe === false) {
            $this->markTestSkipped('App server not reachable - start it (docker compose up -d) or set TEST_BASE_URL.');
        }

        // Phase 9 is reserved for this test; keep it idempotent.
        Database::conn()->exec('DELETE FROM lots WHERE phase = 9');
    }

    public function testLotsRequiresAdmin(): void
    {
        $this->login('keisha@gatemart.test', 'Password123!');

        [$status] = $this->curl('/admin/lots');

        $this->assertSame(403, $status);
    }

    public function testAddLotCreatesRow(): void
    {
        $this->login('admin@gatemart.test', 'Admin123!');

        [$status] = $this->curl('/admin/lots', [
            'csrf_token' => $this->csrfFrom('/admin/lots'),
            'phase'      => 9,
            'lot_number' => 1,
        ]);

        $this->assertSame(302, $status);
        $count = (int) Database::conn()->query('SELECT COUNT(*) FROM lots WHERE phase = 9 AND lot_number = 1')->fetchColumn();
        $this->assertSame(1, $count);
    }

    public function testAddDuplicateLotRejected(): void
    {
        $this->login('admin@gatemart.test', 'Admin123!');

        // First add succeeds; a duplicate (phase, lot) must not create a second row.
        $this->curl('/admin/lots', [
            'csrf_token' => $this->csrfFrom('/admin/lots'),
            'phase'      => 9,
            'lot_number' => 2,
        ]);
        $this->curl('/admin/lots', [
            'csrf_token' => $this->csrfFrom('/admin/lots'),
            'phase'      => 9,
            'lot_number' => 2,
        ]);

        $count = (int) Database::conn()->query('SELECT COUNT(*) FROM lots WHERE phase = 9 AND lot_number = 2')->fetchColumn();
        $this->assertSame(1, $count);
    }
}
