<?php

namespace Tests\Unit;

use App\Services\SchemaCache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SchemaCacheTest extends TestCase
{
    public function test_known_schema_is_shared_between_requests_and_a_migration_is_noticed_immediately(): void
    {
        Schema::create('tb_sample', fn ($table) => $table->id('sample_id'));
        $this->assertTrue(SchemaCache::hasTable('tb_sample'));
        $this->assertTrue(SchemaCache::hasColumn('tb_sample', 'sample_id'));
        $this->assertFalse(SchemaCache::hasColumn('tb_sample', 'new_column'));
        $this->assertFalse(SchemaCache::hasTable('tb_new'));

        app()->forgetScopedInstances();
        DB::enableQueryLog();
        $this->assertTrue(SchemaCache::hasTable('tb_sample'));
        $this->assertTrue(SchemaCache::hasColumn('tb_sample', 'sample_id'));
        $this->assertSame([], DB::getQueryLog());

        Schema::table('tb_sample', fn ($table) => $table->string('new_column')->nullable());
        Schema::create('tb_new', fn ($table) => $table->id());
        $this->assertTrue(SchemaCache::hasColumn('tb_sample', 'new_column'));
        $this->assertTrue(SchemaCache::hasTable('tb_new'));
    }
}
