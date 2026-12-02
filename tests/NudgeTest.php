<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/** The cart nudge banner appears only for logged-in users with cart items. */
final class NudgeTest extends TestCase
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

        $this->cookies = tempnam(sys_get_temp_dir(), 'gmng');
        $this->curl('/login', [
            'csrf_token' => $this->csrfFrom('/login'),
            'email'      => 'dwayne@gatemart.test',
            'password'   => 'Password123!',
        ]);
    }

    public function testNudgeHiddenWithEmptyCart(): void
    {
        [, $body] = $this->curl('/products');

        $this->assertStringNotContainsString('gm-nudge', $body);
    }

    public function testNudgeShownWithCart(): void
    {
        $this->curl('/cart/add', [
            'csrf_token' => $this->csrfFrom('/products/1'),
            'product_id' => 1,
            'quantity'   => 1,
        ]);

        [, $body] = $this->curl('/products');

        $this->assertStringContainsString('gm-nudge', $body);
        $this->assertMatchesRegularExpression('/make\s*<strong>(today|tomorrow)/i', $body);

        // Clean up so later tests see an empty cart.
        $this->curl('/cart/remove', [
            'csrf_token' => $this->csrfFrom('/products/1'),
            'product_id' => 1,
        ]);
    }
}
