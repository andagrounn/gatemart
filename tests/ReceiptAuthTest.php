<?php

declare(strict_types=1);

use App\Controllers\ReceiptController;
use PHPUnit\Framework\TestCase;

final class ReceiptAuthTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public function testBuildsReceiptHtmlForOwner(): void
    {
        // Seeded order #1 belongs to user 2 (Keisha).
        $html = ReceiptController::receiptHtml(1, 2, false);

        $this->assertNotNull($html);
        $this->assertStringContainsString('Order #1', $html);
        $this->assertStringContainsString('GateMart', $html);
        $this->assertStringContainsString('Phase 1 Lot 12', $html);
    }

    public function testReturnsNullForNonOwner(): void
    {
        // User 3 does not own order #1 and is not an admin.
        $this->assertNull(ReceiptController::receiptHtml(1, 3, false));
    }

    public function testAdminCanBuildAnyReceipt(): void
    {
        $this->assertNotNull(ReceiptController::receiptHtml(1, 999, true));
    }
}
