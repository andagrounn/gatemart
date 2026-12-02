<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * HTTP-level tests for the live-search enhancement endpoint
 * (GET /api/products). Requires the dev server on localhost:8090.
 */
final class SearchApiTest extends TestCase
{
    private const BASE = 'http://localhost:8090';

    private function get(string $path): array
    {
        $json = file_get_contents(self::BASE . $path, false, stream_context_create([
            'http' => ['ignore_errors' => true, 'header' => "Accept: application/json\r\n"],
        ]));

        $this->assertNotFalse($json, 'API request failed');

        $data = json_decode($json, true);
        $this->assertIsArray($data, 'API did not return JSON');

        return $data;
    }

    public function testKeywordFiltersResults(): void
    {
        $data = $this->get('/api/products?q=bread');

        $this->assertGreaterThanOrEqual(1, $data['total']);
        foreach ($data['items'] as $item) {
            $this->assertIsInt($item['id']);
            $this->assertIsString($item['name']);
        }
    }

    public function testInvalidPriceIgnoredNotFatal(): void
    {
        $data = $this->get('/api/products?min_price=banana&max_price=');

        // Invalid filter values are ignored, not an error.
        $this->assertArrayHasKey('items', $data);
        $this->assertGreaterThan(0, $data['total']);
    }

    public function testNegativePageClampedToOne(): void
    {
        $data = $this->get('/api/products?page=-5');

        $this->assertSame(1, $data['page']);
        $this->assertNotEmpty($data['items']);
    }

    public function testPaginationMetadata(): void
    {
        $data = $this->get('/api/products');

        $this->assertArrayHasKey('pages', $data);
        $this->assertArrayHasKey('page', $data);
        $this->assertGreaterThanOrEqual(2, $data['pages']); // 30+ products, 9 per page
        $this->assertCount(9, $data['items']);
    }

    public function testOversizeKeywordIgnored(): void
    {
        $data = $this->get('/api/products?q=' . str_repeat('x', 150));

        // 150-char keyword exceeds the 100-char limit: filter is dropped.
        $this->assertGreaterThan(0, $data['total']);
    }
}
