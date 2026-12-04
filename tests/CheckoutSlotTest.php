<?php

declare(strict_types=1);

use App\Core\Database;
use App\Core\DeliveryRuns;
use PHPUnit\Framework\TestCase;

/**
 * HTTP-level checkout slot validation against the running app
 * (docker stack on :8080 by default; TEST_BASE_URL overrides).
 */
final class CheckoutSlotTest extends TestCase
{
    private string $cookies;

    private function base(): string
    {
        return rtrim((string) env('TEST_BASE_URL', 'http://localhost:8080'), '/');
    }

    protected function setUp(): void
    {
        $probe = @file_get_contents($this->base() . '/login', false, stream_context_create([
            'http' => ['ignore_errors' => true, 'timeout' => 3],
        ]));
        if ($probe === false) {
            $this->markTestSkipped('App server not reachable - start it (docker compose up -d) or set TEST_BASE_URL.');
        }

        $this->cookies = tempnam(sys_get_temp_dir(), 'gmck');
        $csrf = $this->csrfFrom('/login');
        $this->post('/login', [
            'csrf_token' => $csrf,
            'email'      => 'keisha@gatemart.test',
            'password'   => 'Password123!',
        ]);
        // A cart item so checkout is reachable.
        $this->post('/cart/add', [
            'csrf_token' => $this->csrfFrom('/products/1'),
            'product_id' => 1,
            'quantity'   => 1,
        ]);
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
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

        return [$status, $body];
    }

    private function post(string $path, array $data): array
    {
        return $this->curl($path, $data);
    }

    private function csrfFrom(string $path): string
    {
        [, $body] = $this->curl($path);
        preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $body, $m);

        return $m[1] ?? '';
    }

    private function orderCount(): int
    {
        return (int) Database::conn()->query('SELECT COUNT(*) FROM orders')->fetchColumn();
    }

    public function testCheckoutRejectsUnknownSlot(): void
    {
        $before = $this->orderCount();

        [$status, $body] = $this->post('/checkout', [
            'csrf_token'    => $this->csrfFrom('/checkout'),
            'delivery_date' => (new DateTimeImmutable('tomorrow'))->format('Y-m-d'),
            'delivery_slot' => '23:00',
        ]);

        $this->assertSame(200, $status); // re-rendered with error, no redirect
        $this->assertStringContainsString('delivery run', strtolower($body));
        $this->assertSame($before, $this->orderCount());
    }

    public function testCheckoutRejectsClosedSlot(): void
    {
        $before = $this->orderCount();

        [$status] = $this->post('/checkout', [
            'csrf_token'    => $this->csrfFrom('/checkout'),
            'delivery_date' => (new DateTimeImmutable('yesterday'))->format('Y-m-d'),
            'delivery_slot' => '11:00',
        ]);

        $this->assertSame(200, $status);
        $this->assertSame($before, $this->orderCount());
    }

    public function testCheckoutStoresChosenRunToOwnLot(): void
    {
        $run = DeliveryRuns::nextOpenRun(new DateTimeImmutable('now'));

        [$status] = $this->post('/checkout', [
            'csrf_token'    => $this->csrfFrom('/checkout'),
            'delivery_date' => $run['date'],
            'delivery_slot' => $run['slot'],
        ]);

        $this->assertSame(302, $status);

        // Keisha owns lot 12 - the order must deliver there, not to a typed unit.
        $row = Database::conn()->query(
            'SELECT delivery_date, delivery_slot, delivery_lot_id FROM orders ORDER BY id DESC LIMIT 1'
        )->fetch();
        $this->assertSame($run['date'], $row['delivery_date']);
        $this->assertSame($run['slot'], $row['delivery_slot']);
        $this->assertSame(12, (int) $row['delivery_lot_id']);
    }
}
