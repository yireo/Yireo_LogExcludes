<?php declare(strict_types=1);

namespace Yireo\LogExcludesTestFixture\Controller\Index;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Logger\Monolog;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\Result\Page;
use Magento\Framework\View\Result\PageFactory;
use Monolog\Handler\TestHandler;
use Monolog\Level;
use Psr\Log\LoggerInterface;

class Log implements HttpGetActionInterface
{
    public function __construct(
        private readonly PageFactory $pageFactory,
        private readonly RequestInterface $request,
        private readonly LoggerInterface $logger,
        private readonly Monolog $monolog
    ) {
    }

    public function execute(): Page
    {
        $level = Level::fromName((string)$this->request->getParam('level', 'info'));
        $message = (string)$this->request->getParam('message', '');

        $handler = new TestHandler();
        $this->monolog->pushHandler($handler);

        try {
            $this->logger->log($level, $message);
        } finally {
            $this->monolog->popHandler();
        }

        $page = $this->pageFactory->create();
        $page->getConfig()->getTitle()->set('LogExcludes Test');
        $block = $page->getLayout()->getBlock('logexcludes.test.result');
        if ($block instanceof AbstractBlock) {
            $block->setData('level', $level->getName());
            $block->setData('written', $handler->hasRecords($level));
        }

        return $page;
    }
}
