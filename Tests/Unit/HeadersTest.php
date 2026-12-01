<?php

declare(strict_types=1);

namespace Tests\Unit;

use Codeception\Test\Unit;

class HeadersTest extends Unit
{
    public function testItNamesAllFiveHeaders(): void
    {
        $this->assertSame(
            [
                'X-Content-Type-Options',
                'Content-Security-Policy',
                'X-Frame-Options',
                'Referrer-Policy',
                'Strict-Transport-Security',
            ],
            array_keys(\Security\Headers::all()),
        );
    }

    public function testNoOneMayFrameThePageAndNothingSniffs(): void
    {
        $all = \Security\Headers::all();

        $this->assertSame('nosniff', $all['X-Content-Type-Options']);
        $this->assertSame("frame-ancestors 'none'; base-uri 'self'", $all['Content-Security-Policy']);
        $this->assertSame('DENY', $all['X-Frame-Options']);
        $this->assertSame('same-origin', $all['Referrer-Policy']);
    }

    public function testHstsLastsAYearAndLeavesSubdomainsAlone(): void
    {
        $hsts = \Security\Headers::all()['Strict-Transport-Security'];

        $this->assertSame('max-age=31536000', $hsts);
        $this->assertStringNotContainsString('includeSubDomains', $hsts);
    }

    public function testThereIsNoScriptSrc(): void
    {
        $this->assertStringNotContainsString('script-src', \Security\Headers::all()['Content-Security-Policy']);
    }
}
