<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/** HTTP tests for the Delivery Board page + JSON endpoint. */
final class BoardApiTest extends TestCase
{
    private string $cookies;

    private function base(): string
    {
        return rtrim((string) env('TEST_BASE_URL', 'http://localhost:8080'), '/');
    }

    private function curl(string $path, ?array $post = null, bool $auth = true): array
    {
        $ch = curl_init($this->base() . $path);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT        => 10,
        ]);
        if ($auth) {
            curl_setopt($ch, CURLOPT_COOKIEJAR, $this->cookies);
            curl_setopt($ch, CURLOPT_COOKIEFILE, $this->cookies);
        }
        if ($post !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
        }
        $body = (string) curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

        return [$status, $body];
    }

    protected function setUp(): void
    {
        $probe = @file_get_contents($this->base() . '/login', false, stream_context_create([
            'http' => ['ignore_errors' => true, 'timeout' => 3],
        ]));
        if ($probe === false) {
            $this->markTestSkipped('App server not reachable - start it (docker compose up -d) or set TEST_BASE_URL.');
        }

        $this->cookies = tempnam(sys_get_temp_dir(), 'gmbd');
        [, $login] = $this->curl('/login');
        preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $login, $m);
        $this->curl('/login', [
            'csrf_token' => $m[1] ?? '',
            'email'      => 'keisha@gatemart.test',
            'password'   => 'Password123!',
        ]);
    }

    public function testBoardRequiresLogin(): void
    {
        [$status] = $this->curl('/delivery-board', null, false);

        $this->assertSame(302, $status); // guests sent to login
    }

    public function testBoardJsonShape(): void
    {
        [$status, $body] = $this->curl('/api/delivery-board');
        $data = json_decode($body, true);

        $this->assertSame(200, $status);
        $this->assertIsArray($data);
        foreach (['date', 'runs', 'viewer_block', 'next_cutoff_minutes'] as $key) {
            $this->assertArrayHasKey($key, $data);
        }
        $this->assertCount(3, $data['runs']);
        foreach ($data['runs'] as $run) {
            foreach (['slot', 'label', 'open', 'closes_in_minutes', 'total', 'blocks'] as $key) {
                $this->assertArrayHasKey($key, $run);
            }
            foreach ($run['blocks'] as $block) {
                $this->assertSame(['block', 'count', 'party'], array_keys($block));
            }
        }
    }

    public function testNoPrivateDataInPayload(): void
    {
        [, $body] = $this->curl('/api/delivery-board');

        // Names, emails and full unit numbers must never reach the board.
        $this->assertStringNotContainsStringIgnoringCase('keisha', $body);
        $this->assertStringNotContainsStringIgnoringCase('gatemart.test', $body);
        $this->assertDoesNotMatchRegularExpression('/[A-Z]-\d{2}/', $body);
    }
}
