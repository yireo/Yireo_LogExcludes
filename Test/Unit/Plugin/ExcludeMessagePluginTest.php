<?php declare(strict_types=1);

namespace Yireo\LogExcludes\Test\Unit\Plugin;

use DateTimeImmutable;
use Monolog\Level;
use Monolog\Logger;
use PHPUnit\Framework\TestCase;
use Yireo\LogExcludes\Plugin\ExcludeMessagePlugin;
use Yireo\LogExcludes\Util\MessageMatcher;

final class ExcludeMessagePluginTest extends TestCase
{
    public function testMatchingRecordIsNotPassedOn(): void
    {
        $matcher = $this->createMock(MessageMatcher::class);
        $matcher->expects($this->once())->method('match')->with(Level::Info->value, 'Foobar')->willReturn(true);

        $proceed = function () {
            $this->fail('The record should not be passed on');
        };

        $plugin = new ExcludeMessagePlugin($matcher);
        $this->assertTrue($plugin->aroundAddRecord($this->createMock(Logger::class), $proceed, Level::Info, 'Foobar'));
    }

    public function testOtherRecordIsPassedOnUnchanged(): void
    {
        $matcher = $this->createMock(MessageMatcher::class);
        $matcher->expects($this->once())->method('match')->with(Level::Warning->value, 'Foobar')->willReturn(false);

        $datetime = new DateTimeImmutable();
        $arguments = null;
        $proceed = function (...$args) use (&$arguments) {
            $arguments = $args;
            return false;
        };

        $plugin = new ExcludeMessagePlugin($matcher);
        $result = $plugin->aroundAddRecord(
            $this->createMock(Logger::class),
            $proceed,
            Level::Warning->value,
            'Foobar',
            ['foo' => 'bar'],
            $datetime
        );

        $this->assertFalse($result);
        $this->assertSame([Level::Warning->value, 'Foobar', ['foo' => 'bar'], $datetime], $arguments);
    }

    public function testLevelEnumIsPassedOnAsEnum(): void
    {
        $matcher = $this->createMock(MessageMatcher::class);
        $matcher->method('match')->willReturn(false);

        $level = null;
        $proceed = function ($argument) use (&$level) {
            $level = $argument;
            return true;
        };

        (new ExcludeMessagePlugin($matcher))->aroundAddRecord($this->createMock(Logger::class), $proceed, Level::Error, 'Foobar');

        $this->assertSame(Level::Error, $level);
    }
}
