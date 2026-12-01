<?php

declare(strict_types=1);

namespace Tests\Unit;

use Codeception\Test\Unit;

class CookieOptionsTest extends Unit
{
    public function testSecureAndHttponlyAreAlwaysOn(): void
    {
        $options = \Auth\CookieOptions::build(1234567890);
        $this->assertTrue($options['secure'], 'a __Host- cookie must be Secure');
        $this->assertTrue($options['httponly'], 'cookie must be unreadable from document.cookie');
    }

    public function testSameSiteStaysStrict(): void
    {
        $this->assertSame('Strict', \Auth\CookieOptions::build(1234567890)['samesite']);
    }

    public function testExpiresIsPassedThroughAndThePathIsTheWholeSite(): void
    {
        $options = \Auth\CookieOptions::build(1234567890);
        $this->assertSame(1234567890, $options['expires']);
        $this->assertSame('/', $options['path']);
    }

    public function testTheCookieIsHostOnly(): void
    {
        // A Domain attribute would send the login token to every subdomain.
        $this->assertArrayNotHasKey('domain', \Auth\CookieOptions::build(1234567890));
    }

    public function testTheNameGetsTheHostPrefix(): void
    {
        $this->assertSame('__Host-mysite', \Auth\CookieOptions::name('mysite'));
    }

    public function testANameAlreadyPrefixedIsNotPrefixedTwice(): void
    {
        $this->assertSame('__Host-mysite', \Auth\CookieOptions::name('__Host-mysite'));
    }

    public function testThePrefixMustLeadTheNameToCount(): void
    {
        $this->assertSame('__Host-my__Host-site', \Auth\CookieOptions::name('my__Host-site'));
    }
}
