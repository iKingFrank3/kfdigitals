<?php

namespace Tests\Unit;

use App\Commands\TemplatesMake;
use App\Templates\Manifest;
use App\Templates\Schema;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * templates:make scaffold — the generated skeleton must produce manifests
 * that pass Schema::validateManifest and presets that sanitize clean, so a
 * new line is renderable before any design work happens.
 */
class TemplatesMakeTest extends CIUnitTestCase
{
    private const SLUG = 'zz-scaffold-test';
    private const DIR  = APPPATH . 'Templates/Themes/';

    private static array $dirs = [
        self::DIR . self::SLUG,
        self::DIR . self::SLUG . '-full',
    ];

    public static function tearDownAfterClass(): void
    {
        foreach (self::$dirs as $dir) {
            self::rmTree($dir);
        }
    }

    private static function rmTree(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }
        foreach (glob($dir . '/*') ?: [] as $f) {
            is_dir($f) ? self::rmTree($f) : unlink($f);
        }
        rmdir($dir);
    }

    protected function setUp(): void
    {
        parent::setUp();
        foreach (self::$dirs as $dir) {
            self::rmTree($dir);
        }
        Manifest::clearCache(); // drop stale loads from previous tests
    }

    public function testSkeletonManifestsValidate(): void
    {
        TemplatesMake::scaffold(self::SLUG, ['industry' => 'legal', 'name' => 'Scaffold Co']);

        foreach ([self::SLUG => 'landing', self::SLUG . '-full' => 'full'] as $slug => $type) {
            $this->assertTrue(Manifest::exists($slug), "{$slug}: manifest dir missing");
            $m = Manifest::load($slug); // throws on invalid
            $this->assertSame($type, $m['type']);
            $this->assertSame('legal', $m['industry']);
            $this->assertSame('Scaffold Co', $m['name']);
            $this->assertSame([], Schema::validateManifest($m, $slug));
        }
    }

    public function testSkeletonPresetsSanitizeClean(): void
    {
        TemplatesMake::scaffold(self::SLUG, ['name' => 'Scaffold Co']);
        foreach ([self::SLUG, self::SLUG . '-full'] as $slug) {
            $preset = Manifest::preset($slug);
            $this->assertNotEmpty($preset, "{$slug} has no preset");
            [, $errors] = Schema::sanitize($preset);
            $this->assertSame([], $errors, "{$slug} preset fails sanitize");
        }
    }

    public function testRefusesToOverwriteExistingDirs(): void
    {
        TemplatesMake::scaffold(self::SLUG);
        $this->expectException(\RuntimeException::class);
        TemplatesMake::scaffold(self::SLUG);
    }

    public function testFromCopiesExistingLine(): void
    {
        TemplatesMake::scaffold(self::SLUG, ['from' => 'comfort-pro', 'name' => 'Copied Line']);
        $m = Manifest::load(self::SLUG);
        $this->assertSame('Copied Line', $m['name'], '--name should retitle copied manifests');
        $this->assertSame('hvac', $m['industry'], 'no --industry → copied value kept');
        $this->assertSame([], Schema::validateManifest($m, self::SLUG));
    }

    public function testRejectsFullSuffixAndBadSlugs(): void
    {
        $this->expectException(\RuntimeException::class);
        TemplatesMake::scaffold('oops-full');
    }
}
