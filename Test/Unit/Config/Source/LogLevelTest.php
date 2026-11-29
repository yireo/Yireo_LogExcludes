<?php declare(strict_types=1);

namespace Yireo\LogExcludes\Test\Unit\Config\Source;

use Monolog\Level;
use PHPUnit\Framework\TestCase;
use Yireo\LogExcludes\Config\Source\LogLevel;

final class LogLevelTest extends TestCase
{
    public function testOptionsContainLevelsFromInfoToEmergency(): void
    {
        $this->assertSame(
            [
                ['value' => 200, 'label' => 'INFO'],
                ['value' => 250, 'label' => 'NOTICE'],
                ['value' => 300, 'label' => 'WARNING'],
                ['value' => 400, 'label' => 'ERROR'],
                ['value' => 500, 'label' => 'CRITICAL'],
                ['value' => 550, 'label' => 'ALERT'],
                ['value' => 600, 'label' => 'EMERGENCY'],
            ],
            (new LogLevel())->toOptionArray()
        );
    }

    public function testDebugIsNotOffered(): void
    {
        $values = array_column((new LogLevel())->toOptionArray(), 'value');

        $this->assertNotContains(Level::Debug->value, $values);
    }
}
