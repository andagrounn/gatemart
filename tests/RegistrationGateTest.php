<?php

declare(strict_types=1);

use App\Core\Database;
use PHPUnit\Framework\TestCase;

/**
 * Closed registration: only a real, unclaimed lot lets you in.
 * HTTP-level against the running app. Seed facts: lot id 12 is claimed;
 * lot id 30 (Phase 2 Lot 15) is unclaimed and active.
 */
final class RegistrationGateTest extends TestCase
{
    private const TEST_EMAIL = 'gatetest@gatemart.test';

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

    private function csrf(): string
    {
        [, $body] = $this->curl('/register');
        preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $body, $m);

        return $m[1] ?? '';
    }

    private function registerPayload(int $lotId): array
    {
        return [
            'csrf_token'       => $this->csrf(),
            'name'             => 'Gate Tester',
            'email'            => self::TEST_EMAIL,
            'lot_id'           => $lotId,
            'phone'            => '',
            'password'         => 'Secret123!',
            'password_confirm' => 'Secret123!',
        ];
    }

    private function userCount(): int
    {
        $stmt = Database::conn()->prepare('SELECT COUNT(*) FROM users WHERE email = ?');
        $stmt->execute([self::TEST_EMAIL]);

        return (int) $stmt->fetchColumn();
    }

    protected function setUp(): void
    {
        $probe = @file_get_contents($this->base() . '/register', false, stream_context_create([
            'http' => ['ignore_errors' => true, 'timeout' => 3],
        ]));
        if ($probe === false) {
            $this->markTestSkipped('App server not reachable - start it (docker compose up -d) or set TEST_BASE_URL.');
        }

        $this->cookies = tempnam(sys_get_temp_dir(), 'gmgate');
        Database::conn()->prepare('DELETE FROM users WHERE email = ?')->execute([self::TEST_EMAIL]);
    }

    protected function tearDown(): void
    {
        // Never leave the claimed test lot behind for other test classes.
        Database::conn()->prepare('DELETE FROM users WHERE email = ?')->execute([self::TEST_EMAIL]);
    }

    public function testRejectsTakenLot(): void
    {
        [$status, $body] = $this->curl('/register', $this->registerPayload(12));

        $this->assertSame(200, $status);              // re-rendered with error
        $this->assertStringContainsStringIgnoringCase('lot', $body);
        $this->assertSame(0, $this->userCount());     // no account created
    }

    public function testRejectsUnknownLot(): void
    {
        $this->curl('/register', $this->registerPayload(999999));

        $this->assertSame(0, $this->userCount());
    }

    public function testAcceptsUnclaimedLot(): void
    {
        [$status] = $this->curl('/register', $this->registerPayload(30));

        $this->assertSame(302, $status);              // success redirect to login
        $this->assertSame(1, $this->userCount());

        $claimed = Database::conn()->query('SELECT lot_id FROM users WHERE email = ' .
            Database::conn()->quote(self::TEST_EMAIL))->fetchColumn();
        $this->assertSame(30, (int) $claimed);        // lot now claimed
    }
}
