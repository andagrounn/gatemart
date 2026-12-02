<?php

declare(strict_types=1);

use App\Core\Validator;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    public function testRequiredFails(): void
    {
        $errors = Validator::check(['name' => '  '], ['name' => ['required']]);

        $this->assertArrayHasKey('name', $errors);
        $this->assertStringContainsString('required', strtolower($errors['name']));
    }

    public function testRequiredPassesWithValue(): void
    {
        $errors = Validator::check(['name' => 'Keisha'], ['name' => ['required']]);

        $this->assertArrayNotHasKey('name', $errors);
    }

    public function testEmailFormat(): void
    {
        $errors = Validator::check(['email' => 'not-an-email'], ['email' => ['required', 'email']]);

        $this->assertArrayHasKey('email', $errors);
    }

    public function testMinLength(): void
    {
        $errors = Validator::check(['password' => 'short'], ['password' => ['required', 'min:8']]);

        $this->assertArrayHasKey('password', $errors);
        $this->assertStringContainsString('8', $errors['password']);
    }

    public function testMaxLength(): void
    {
        $errors = Validator::check(['unit' => str_repeat('x', 30)], ['unit' => ['max:20']]);

        $this->assertArrayHasKey('unit', $errors);
    }

    public function testPasswordMatches(): void
    {
        $errors = Validator::check(
            ['password' => 'Secret123!', 'password_confirm' => 'Different1!'],
            ['password_confirm' => ['matches:password']]
        );

        $this->assertArrayHasKey('password_confirm', $errors);
    }

    public function testNumericRule(): void
    {
        $errors = Validator::check(['price' => 'abc'], ['price' => ['numeric']]);

        $this->assertArrayHasKey('price', $errors);
    }

    public function testValidDataProducesNoErrors(): void
    {
        $errors = Validator::check(
            ['email' => 'keisha@example.com', 'password' => 'Secret123!'],
            ['email' => ['required', 'email'], 'password' => ['required', 'min:8']]
        );

        $this->assertSame([], $errors);
    }
}
