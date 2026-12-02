<?php

declare(strict_types=1);

use App\Core\ErrorHandler;
use PHPUnit\Framework\TestCase;

final class ErrorHandlingTest extends TestCase
{
    public function testProductionHidesExceptionDetail(): void
    {
        $html = ErrorHandler::body(new RuntimeException('secret DB password leaked'), false);

        $this->assertStringNotContainsString('secret DB password leaked', $html);
        $this->assertStringNotContainsString('RuntimeException', $html);
        $this->assertStringContainsString('Something went wrong', $html);
    }

    public function testDevShowsDetail(): void
    {
        $html = ErrorHandler::body(new RuntimeException('boom at line 42'), true);

        $this->assertStringContainsString('boom at line 42', $html);
        $this->assertStringContainsString('RuntimeException', $html);
    }
}
