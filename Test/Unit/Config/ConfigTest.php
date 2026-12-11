<?php declare(strict_types=1);

namespace Yireo\LogExcludes\Test\Unit\Config;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Monolog\Level;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yireo\LogExcludes\Config\Config;

final class ConfigTest extends TestCase
{
    public function testGetPatternsSkipsEmptyLines(): void
    {
        $config = $this->createConfig([Config::XML_PATTERNS => "Foobar\r\n\n  Barfoo  \n"]);

        $this->assertSame(['Foobar', 'Barfoo'], $config->getPatterns());
    }

    public function testGetMinimumLevelFallsBackToError(): void
    {
        $this->assertSame(Level::Error->value, $this->createConfig([Config::XML_MIN_LEVEL => null])->getMinimumLevel());
        $this->assertSame(Level::Error->value, $this->createConfig([Config::XML_MIN_LEVEL => '999'])->getMinimumLevel());
        $this->assertSame(Level::Critical->value, $this->createConfig([Config::XML_MIN_LEVEL => '500'])->getMinimumLevel());
    }

    public function testIsEnabled(): void
    {
        $this->assertTrue($this->createConfig([Config::XML_ENABLED => '1'])->isEnabled());
        $this->assertFalse($this->createConfig([Config::XML_ENABLED => '0'])->isEnabled());
        $this->assertFalse($this->createConfig([Config::XML_ENABLED => null])->isEnabled());
    }

    #[DataProvider('getEmptyPatternValues')]
    public function testGetPatternsReturnsEmptyArrayForEmptyValue(?string $value): void
    {
        $this->assertSame([], $this->createConfig([Config::XML_PATTERNS => $value])->getPatterns());
    }

    public static function getEmptyPatternValues(): array
    {
        return [[null], [''], ["  \n\t\r\n "]];
    }

    #[DataProvider('getLevels')]
    public function testGetMinimumLevelAcceptsAllMonologLevels(int $level): void
    {
        $this->assertSame($level, $this->createConfig([Config::XML_MIN_LEVEL => (string)$level])->getMinimumLevel());
    }

    public static function getLevels(): array
    {
        return array_map(fn (int $level) => [$level], Level::VALUES);
    }

    private function createConfig(array $values): Config
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturnCallback(function (string $path, string $scope) use ($values) {
            $this->assertSame(ScopeConfigInterface::SCOPE_TYPE_DEFAULT, $scope);

            return $values[$path] ?? null;
        });

        return new Config($scopeConfig);
    }
}
