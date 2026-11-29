<?php declare(strict_types=1);

namespace Yireo\LogExcludes\Test\Integration\Config;

use Magento\TestFramework\Helper\Bootstrap;
use Monolog\Level;
use PHPUnit\Framework\TestCase;
use Yireo\LogExcludes\Config\Config;

final class ConfigTest extends TestCase
{
    public function testDefaultValues(): void
    {
        $config = Bootstrap::getObjectManager()->create(Config::class);

        $this->assertFalse($config->isEnabled());
        $this->assertSame(Level::Error->value, $config->getMinimumLevel());
        $this->assertSame([], $config->getPatterns());
    }
}
