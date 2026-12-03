<?php

declare(strict_types=1);

namespace Tests\Unit;

use Codeception\Test\Unit;

class UtilitiesTest extends Unit
{
    private function appPath(): string
    {
        return dirname(__DIR__, 2);
    }

    public function testSchemaPathRejectsEmptyVersion(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('cannot be empty');
        \Utilities::getSchemaFilePath($this->appPath(), '');
    }

    public function testSchemaPathRejectsTraversal(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('traversal not allowed');
        \Utilities::getSchemaFilePath($this->appPath(), '../etc/passwd');
    }

    public function testSchemaPathRejectsInvalidFormat(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Invalid migration path format');
        \Utilities::getSchemaFilePath($this->appPath(), 'invalid_format.sql');
    }

    public function testSchemaPathRejectsMissingFile(): void
    {
        $this->expectException(\Exception::class);
        \Utilities::getSchemaFilePath($this->appPath(), '99_nope/create_nope.sql');
    }

    public function testSchemaPathResolvesRealMigration(): void
    {
        $path = \Utilities::getSchemaFilePath($this->appPath(), '00_bedrock/create_users.sql');
        $this->assertSame(realpath($this->appPath() . '/db_schemas/00_bedrock/create_users.sql'), $path);
    }

    public function testSchemaPathRefusesSiblingSharingTheBaseName(): void
    {
        $root = sys_get_temp_dir() . '/utilities_boundary_' . bin2hex(random_bytes(4));
        mkdir($root . '/db_schemas', 0777, true);
        mkdir($root . '/db_schemas_old/00_sneaky', 0777, true);
        file_put_contents($root . '/db_schemas_old/00_sneaky/create_x.sql', 'SELECT 1;');
        symlink($root . '/db_schemas_old/00_sneaky', $root . '/db_schemas/00_sneaky');

        try {
            $this->expectException(\Exception::class);
            $this->expectExceptionMessage('escapes base directory');
            \Utilities::getSchemaFilePath($root, '00_sneaky/create_x.sql');
        } finally {
            unlink($root . '/db_schemas/00_sneaky');
            unlink($root . '/db_schemas_old/00_sneaky/create_x.sql');
            rmdir($root . '/db_schemas_old/00_sneaky');
            rmdir($root . '/db_schemas_old');
            rmdir($root . '/db_schemas');
            rmdir($root);
        }
    }

    public function testRandomStringHasRequestedLengthAndAlphabet(): void
    {
        $s = \Utilities::randomString(32, 'ab');
        $this->assertSame(32, strlen($s));
        $this->assertMatchesRegularExpression('/^[ab]{32}$/', $s);
    }
}
