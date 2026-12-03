<?php

declare(strict_types=1);

namespace Tests\Unit;

use Codeception\Test\Unit;
use Input\PasswordField;

class PasswordFieldTest extends Unit
{
    public function testPlainFieldIsReadAsTyped(): void
    {
        $this->assertSame('correct horse', PasswordField::read(['pass' => 'correct horse'], 'pass'));
    }

    public function testHexFieldIsDecoded(): void
    {
        $this->assertSame('hello', PasswordField::read(['pass_hex' => bin2hex('hello')], 'pass'));
    }

    public function testPasswordTheFirewallRefusesSurvives(): void
    {
        $password = 'x$abc(x)yz';
        $this->assertSame($password, PasswordField::read(['pass_hex' => bin2hex($password)], 'pass'));
    }

    public function testMultiByteUtf8IsDecodedByteForByte(): void
    {
        $password = "pässwörd 日本語 🎮";
        $this->assertSame($password, PasswordField::read(['pass_hex' => bin2hex($password)], 'pass'));
    }

    public function testUpperCaseHexIsAccepted(): void
    {
        $this->assertSame('hello', PasswordField::read(['pass_hex' => strtoupper(bin2hex('hello'))], 'pass'));
    }

    public function testBadHexGivesEmptyNeverThePlainField(): void
    {
        foreach (['abc', 'zz', '', '0x41', 'ab cd'] as $bad) {
            $this->assertSame('', PasswordField::read(['pass_hex' => $bad, 'pass' => 'typed'], 'pass'), $bad);
        }
    }

    public function testHexFieldAsArrayGivesEmpty(): void
    {
        $this->assertSame('', PasswordField::read(['pass_hex' => ['41']], 'pass'));
    }

    public function testPlainPasswordThatIsHexDigitsIsNotDecoded(): void
    {
        $this->assertSame('48656c6c6f', PasswordField::read(['pass' => '48656c6c6f'], 'pass'));
    }

    public function testPlainFieldAsArrayOrMissingGivesEmpty(): void
    {
        $this->assertSame('', PasswordField::read(['pass' => ['x']], 'pass'));
        $this->assertSame('', PasswordField::read([], 'pass'));
        $this->assertSame('', PasswordField::read('not an array', 'pass'));
    }

    public function testNameIsMarkedSensitive(): void
    {
        $parameter = new \ReflectionMethod(PasswordField::class, 'read')->getParameters()[0];
        $this->assertNotEmpty($parameter->getAttributes(\SensitiveParameter::class));
    }
}
