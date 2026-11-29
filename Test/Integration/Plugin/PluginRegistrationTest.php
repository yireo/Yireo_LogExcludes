<?php declare(strict_types=1);

namespace Yireo\LogExcludes\Test\Integration\Plugin;

use Magento\Framework\Logger\Monolog;
use PHPUnit\Framework\TestCase;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertInterceptorPluginIsRegistered;
use Yireo\LogExcludes\Plugin\ExcludeMessagePlugin;

final class PluginRegistrationTest extends TestCase
{
    use AssertInterceptorPluginIsRegistered;

    public function testPluginIsRegisteredOnMonolog(): void
    {
        $this->assertInterceptorPluginIsRegistered(
            Monolog::class,
            ExcludeMessagePlugin::class,
            'Yireo_LogExcludes::excludeMessage'
        );
    }
}
