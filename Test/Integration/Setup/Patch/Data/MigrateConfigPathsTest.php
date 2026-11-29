<?php declare(strict_types=1);

namespace Yireo\LogExcludes\Test\Integration\Setup\Patch\Data;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\LogExcludes\Config\Config;
use Yireo\LogExcludes\Setup\Patch\Data\MigrateConfigPaths;

/**
 * @magentoDbIsolation enabled
 */
final class MigrateConfigPathsTest extends TestCase
{
    private const OLD_ENABLED = 'system/yireo_logexcludes/enabled';
    private const OLD_PATTERNS = 'system/yireo_logexcludes/patterns';

    private AdapterInterface $connection;
    private string $table;

    protected function setUp(): void
    {
        $resource = Bootstrap::getObjectManager()->get(ResourceConnection::class);
        $this->connection = $resource->getConnection();
        $this->table = $resource->getTableName('core_config_data');
        $this->connection->delete($this->table, ['path IN (?)' => $this->getPaths()]);
    }

    public function testOldPathsAreMovedToNewPaths(): void
    {
        $this->insert([
            ['default', 0, self::OLD_ENABLED, '1'],
            ['default', 0, self::OLD_PATTERNS, 'Foobar123'],
        ]);

        $this->applyPatch();

        $this->assertSame([
            ['default', '0', Config::XML_ENABLED, '1'],
            ['default', '0', Config::XML_PATTERNS, 'Foobar123'],
        ], $this->fetchRows());
    }

    public function testValuesOfAllScopesAreMoved(): void
    {
        $this->insert([
            ['default', 0, self::OLD_ENABLED, '0'],
            ['websites', 1, self::OLD_ENABLED, '1'],
            ['stores', 1, self::OLD_PATTERNS, 'Foobar123'],
        ]);

        $this->applyPatch();

        $this->assertSame([
            ['default', '0', Config::XML_ENABLED, '0'],
            ['stores', '1', Config::XML_PATTERNS, 'Foobar123'],
            ['websites', '1', Config::XML_ENABLED, '1'],
        ], $this->fetchRows());
    }

    public function testExistingNewValueIsOverwritten(): void
    {
        $this->insert([
            ['default', 0, Config::XML_PATTERNS, 'NewValue123'],
            ['default', 0, self::OLD_PATTERNS, 'OldValue123'],
        ]);

        $this->applyPatch();

        $this->assertSame([['default', '0', Config::XML_PATTERNS, 'OldValue123']], $this->fetchRows());
    }

    public function testNothingChangesWithoutOldPaths(): void
    {
        $this->insert([['default', 0, Config::XML_PATTERNS, 'Foobar123']]);

        $this->applyPatch();

        $this->assertSame([['default', '0', Config::XML_PATTERNS, 'Foobar123']], $this->fetchRows());
    }

    private function applyPatch(): void
    {
        Bootstrap::getObjectManager()->create(MigrateConfigPaths::class)->apply();
    }

    private function insert(array $rows): void
    {
        foreach ($rows as [$scope, $scopeId, $path, $value]) {
            $this->connection->insert($this->table, [
                'scope' => $scope,
                'scope_id' => $scopeId,
                'path' => $path,
                'value' => $value,
            ]);
        }
    }

    private function fetchRows(): array
    {
        $select = $this->connection->select()
            ->from($this->table, ['scope', 'scope_id', 'path', 'value'])
            ->where('path IN (?)', $this->getPaths())
            ->order(['scope', 'scope_id', 'path']);

        return array_map(
            fn (array $row) => [$row['scope'], (string)$row['scope_id'], $row['path'], $row['value']],
            $this->connection->fetchAll($select)
        );
    }

    private function getPaths(): array
    {
        return [self::OLD_ENABLED, self::OLD_PATTERNS, Config::XML_ENABLED, Config::XML_PATTERNS];
    }
}
