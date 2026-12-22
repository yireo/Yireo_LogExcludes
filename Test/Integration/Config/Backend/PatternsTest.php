<?php declare(strict_types=1);

namespace Yireo\LogExcludes\Test\Integration\Config\Backend;

use Magento\Config\Model\ResourceModel\Config\Data as ConfigResource;
use Magento\Framework\App\Config\ReinitableConfigInterface;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Logger\Monolog;
use Magento\Framework\Model\Context;
use Magento\TestFramework\Helper\Bootstrap;
use Monolog\Handler\TestHandler;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Yireo\LogExcludes\Config\Backend\Patterns;
use Yireo\LogExcludes\Config\Config;
use Yireo\LogExcludes\Util\MessageMatcher;

final class PatternsTest extends TestCase
{
    protected function tearDown(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $writer = $objectManager->get(WriterInterface::class);
        foreach ([Config::XML_ENABLED, Config::XML_MIN_LEVEL, Config::XML_PATTERNS] as $path) {
            $writer->delete($path);
        }

        $objectManager->get(ReinitableConfigInterface::class)->reinit();
        $objectManager->get(MessageMatcher::class)->_resetState();
    }

    public function testShortPatternIsRejected(): void
    {
        $this->expectException(LocalizedException::class);
        $this->createBackendModel("ValidPattern\nabc")->beforeSave();
    }

    public function testPatternOfMinimumLengthIsAllowed(): void
    {
        $backendModel = $this->createBackendModel(str_repeat('a', Patterns::MIN_PATTERN_LENGTH));
        $backendModel->beforeSave();

        $this->assertSame(str_repeat('a', Patterns::MIN_PATTERN_LENGTH), $backendModel->getValue());
    }

    public function testShortMultibytePatternIsRejected(): void
    {
        $this->expectException(LocalizedException::class);
        $this->createBackendModel('ÄÖÜ')->beforeSave();
    }

    public function testMultibytePatternOfMinimumLengthIsAllowed(): void
    {
        $backendModel = $this->createBackendModel('ÄÖÜÄÖÜ');
        $backendModel->beforeSave();

        $this->assertSame('ÄÖÜÄÖÜ', $backendModel->getValue());
    }

    public function testTooManyPatternsAreRejected(): void
    {
        $this->expectException(LocalizedException::class);
        $this->createBackendModel(implode("\n", $this->createPatterns(Patterns::MAX_PATTERNS + 1)))->beforeSave();
    }

    public function testMaximumNumberOfPatternsIsAllowed(): void
    {
        $patterns = $this->createPatterns(Patterns::MAX_PATTERNS);
        $backendModel = $this->createBackendModel(implode("\n", $patterns));
        $backendModel->beforeSave();

        $this->assertSame(implode("\n", $patterns), $backendModel->getValue());
    }

    public function testDuplicatePatternsDoNotCountTowardsMaximum(): void
    {
        $patterns = $this->createPatterns(Patterns::MAX_PATTERNS);
        $backendModel = $this->createBackendModel(implode("\n", array_merge($patterns, $patterns)));
        $backendModel->beforeSave();

        $this->assertSame(implode("\n", $patterns), $backendModel->getValue());
    }

    public function testValidPatternsAreNormalized(): void
    {
        $backendModel = $this->createBackendModel("  Foobar123  \r\n\r\nBarfoo123\nFoobar123\n");
        $backendModel->beforeSave();

        $this->assertSame("Foobar123\nBarfoo123", $backendModel->getValue());
    }

    public function testCarriageReturnsAreLineBreaks(): void
    {
        $backendModel = $this->createBackendModel("Foobar123\rBarfoo123");
        $backendModel->beforeSave();

        $this->assertSame("Foobar123\nBarfoo123", $backendModel->getValue());
    }

    public function testEmptyValueIsAllowed(): void
    {
        $backendModel = $this->createBackendModel('');
        $backendModel->beforeSave();

        $this->assertSame('', $backendModel->getValue());
    }

    /**
     * @magentoDbIsolation enabled
     */
    public function testChangeIsLoggedUnfilteredAndMatcherIsReset(): void
    {
        $this->saveConfig([
            Config::XML_ENABLED => '1',
            Config::XML_MIN_LEVEL => '600',
            Config::XML_PATTERNS => 'Yireo_LogExcludes: exclude',
        ]);

        $handler = new TestHandler();
        $logger = $this->getApplicationLogger();
        $logger->pushHandler($handler);

        try {
            $logger->info('Before Yireo_LogExcludes: exclude');
            $backendModel = $this->createBackendModel('FreshPattern123', $logger);
            Bootstrap::getObjectManager()->get(ConfigResource::class)->save($backendModel);
            Bootstrap::getObjectManager()->get(ReinitableConfigInterface::class)->reinit();
            $logger->info('After FreshPattern123');
            $logger->info('After Yireo_LogExcludes: exclude');
        } finally {
            $logger->popHandler();
        }

        $this->assertFalse($handler->hasInfoThatContains('Before Yireo_LogExcludes'));
        $this->assertTrue($handler->hasNoticeThatContains(
            'Yireo_LogExcludes: exclude patterns changed by "non-admin context" (1 patterns)'
        ));
        $this->assertFalse($handler->hasInfoThatContains('After FreshPattern123'));
        $this->assertTrue($handler->hasInfoThatContains('After Yireo_LogExcludes'));
    }

    /**
     * @magentoDbIsolation enabled
     */
    public function testUnchangedValueIsNotLogged(): void
    {
        $this->saveConfig([Config::XML_PATTERNS => 'Foobar123']);

        $handler = new TestHandler();
        $logger = $this->getApplicationLogger();
        $logger->pushHandler($handler);

        try {
            $backendModel = $this->createBackendModel('Foobar123', $logger);
            Bootstrap::getObjectManager()->get(ConfigResource::class)->save($backendModel);
        } finally {
            $logger->popHandler();
        }

        $this->assertFalse($handler->hasNoticeThatContains('exclude patterns changed'));
    }

    private function getApplicationLogger(): Monolog
    {
        $logger = Bootstrap::getObjectManager()->get(LoggerInterface::class);
        if (!$logger instanceof Monolog) {
            $this->fail('The application logger is no Monolog instance');
        }

        return $logger;
    }

    private function saveConfig(array $values): void
    {
        $writer = Bootstrap::getObjectManager()->get(WriterInterface::class);
        foreach ($values as $path => $value) {
            $writer->save($path, $value);
        }

        Bootstrap::getObjectManager()->get(ReinitableConfigInterface::class)->reinit();
        Bootstrap::getObjectManager()->get(MessageMatcher::class)->_resetState();
    }

    private function createPatterns(int $count): array
    {
        $patterns = [];
        for ($i = 1; $i <= $count; $i++) {
            $patterns[] = 'Pattern' . $i;
        }

        return $patterns;
    }

    private function createBackendModel(string $value, ?Monolog $logger = null): Patterns
    {
        $objectManager = Bootstrap::getObjectManager();
        $arguments = $logger === null ? [] : [
            'context' => $objectManager->create(Context::class, ['logger' => $logger]),
        ];
        $backendModel = $objectManager->create(Patterns::class, $arguments);
        $backendModel->setPath(Config::XML_PATTERNS);
        $backendModel->setScope('default');
        $backendModel->setScopeId(0);
        $backendModel->setValue($value);

        return $backendModel;
    }
}
