<?php

namespace Tests\Unit;

use App\Database\SqlReplay;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * SqlReplay — regression guard for the fresh-install comment-chunk defect:
 * full-line comments in mysqldump-style files must never merge into and
 * swallow real statements.
 */
class SqlReplayTest extends CIUnitTestCase
{
    public function testLeadingCommentsDoNotSwallowStatements(): void
    {
        $sql = "-- header comment\n-- second comment\nINSERT INTO `t` (`a`) VALUES\n(1, 'x')\nON DUPLICATE KEY UPDATE `a` = VALUES(`a`);\nINSERT INTO `t` (`a`) VALUES (2, 'y');\n";
        $stmts = SqlReplay::statements($sql);
        $this->assertCount(2, $stmts);
        $this->assertStringStartsWith('INSERT INTO', $stmts[0]);
        $this->assertStringContainsString('ON DUPLICATE KEY UPDATE', $stmts[0]);
        $this->assertStringContainsString("(2, 'y')", $stmts[1]);
    }

    public function testInlineCommentLinesInsideStatementAreStripped(): void
    {
        $sql = "INSERT INTO `t` VALUES (1);\n-- migration-era note\n-- spanning two lines\nINSERT INTO `t` VALUES (2);\n";
        $stmts = SqlReplay::statements($sql);
        $this->assertCount(2, $stmts);
        foreach ($stmts as $s) {
            $this->assertStringNotContainsString('migration-era note', $s);
        }
    }

    public function testDumpPragmasAndEmptyChunksRemoved(): void
    {
        $sql = "/* pragma comment */\n\n\nCREATE TABLE `x` (`id` int);\n\n\n";
        $stmts = SqlReplay::statements($sql);
        $this->assertCount(1, $stmts);
        $this->assertStringStartsWith('CREATE TABLE', $stmts[0]);
    }

    public function testSchemaFileProducesCreateStatementsWithoutComments(): void
    {
        $file = APPPATH . 'Database/schema/schema.sql';
        $this->assertFileExists($file);
        $stmts = SqlReplay::statements((string) file_get_contents($file));
        $this->assertGreaterThan(30, count($stmts), 'baseline schema should yield 30+ DDL statements');
        foreach ($stmts as $s) {
            $this->assertStringStartsWith('CREATE TABLE', $s, 'every baseline statement should be a CREATE TABLE: ' . substr($s, 0, 60));
        }
    }

    public function testReferenceDataFileYieldsEveryInsert(): void
    {
        $file = APPPATH . 'Database/schema/reference_data.sql';
        $this->assertFileExists($file);
        $stmts = SqlReplay::statements((string) file_get_contents($file));
        $this->assertGreaterThanOrEqual(6, count($stmts), 'all six INSERT blocks must survive preprocessing');
        foreach ($stmts as $s) {
            $this->assertStringStartsWith('INSERT INTO', $s);
        }
        $targets = implode(' ', $stmts);
        foreach (['industries', 'services', 'pricing_plans', 'addons', 'templates', 'promos'] as $table) {
            $this->assertStringContainsString('`' . $table . '`', $targets);
        }
    }
}
