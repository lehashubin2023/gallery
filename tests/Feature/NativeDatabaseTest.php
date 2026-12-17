<?php

namespace Tests\Feature;

use Illuminate\Database\SQLiteDatabaseDoesNotExistException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NativeDatabaseTest extends TestCase
{
    public function test_forced_migrations_require_the_file_created_by_the_launcher(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'gallery-');
        config(['database.connections.nativephp' => ['driver' => 'sqlite', 'database' => $path]]);

        $options = ['--database' => 'nativephp', '--force' => true];

        try {
            $this->artisan('migrate', $options)->assertSuccessful();
            $this->assertTrue(DB::connection('nativephp')->getSchemaBuilder()->hasTable('pins'));
            DB::purge('nativephp');
            unlink($path);

            $this->artisan('migrate', $options)->run();
            $this->fail('Migration succeeded without the gallery database.');
        } catch (SQLiteDatabaseDoesNotExistException $e) {
            $this->assertSame($path, $e->path);
            $this->assertFileDoesNotExist($path);
        } finally {
            DB::purge('nativephp');
            if (is_file($path)) {
                unlink($path);
            }
        }
    }
}
