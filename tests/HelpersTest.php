<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class HelpersTest extends TestCase
{
    public function testEscapesHtml(): void
    {
        $this->assertSame('&lt;b&gt;', e('<b>'));
    }

    public function testEscapesQuotes(): void
    {
        $this->assertSame('&quot;x&quot;', e('"x"'));
    }

    public function testEscapeCastsNullToEmptyString(): void
    {
        $this->assertSame('', e(null));
    }

    public function testOldReturnsFlashedValue(): void
    {
        $_SESSION['_old'] = ['email' => 'resident@example.com'];

        $this->assertSame('resident@example.com', old('email'));
    }

    public function testOldReturnsDefaultWhenMissing(): void
    {
        $_SESSION['_old'] = [];

        $this->assertSame('', old('nope'));
    }
}
