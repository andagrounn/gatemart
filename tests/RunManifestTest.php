<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/** Admin run manifest: block-grouped delivery sheet, admin-only. */
final class RunManifestTest extends TestCase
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
        $this->cookies = tempnam(sys_get_temp_dir(), 'gmrm');
        [, $page] = $this->curl('/login');
        preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $page, $m);
        $this->curl('/login', ['csrf_token' => $m[1] ?? '', 'email' => $email, 'password' => $password]);
    }

    protected function setUp(): void
    {
        $probe = @file_get_contents($this->base() . '/login', false, stream_context_create([
            'http' => ['ignore_errors' => true, 'timeout' => 3],
        ]));
        if ($probe === false) {
            $this->markTestSkipped('App server not reachable - start it (docker compose up -d) or set TEST_BASE_URL.');
        }
    }

    public function testManifestRequiresAdmin(): void
    {
        $this->login('keisha@gatemart.test', 'Password123!');

        [$status] = $this->curl('/admin/runs');

        $this->assertSame(403, $status);
    }

    public function testManifestGroupsByBlock(): void
    {
        $this->login('admin@gatemart.test', 'Admin123!');

        // Seeded: today's 18:00 run has orders in blocks B and D.
        $today = (new DateTimeImmutable('now'))->format('Y-m-d');
        [$status, $body] = $this->curl('/admin/runs?date=' . $today . '&slot=18:00');

        $this->assertSame(200, $status);
        $this->assertStringContainsString('Block B', $body);
        $this->assertStringContainsString('Block D', $body);
        $this->assertStringContainsString('B-04', $body);
        $this->assertStringContainsString('D-02', $body);
    }
}
