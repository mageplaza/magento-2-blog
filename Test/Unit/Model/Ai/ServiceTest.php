<?php
/**
 * Mageplaza
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Mageplaza.com license that is
 * available through the world-wide-web at this URL:
 * https://www.mageplaza.com/LICENSE.txt
 *
 * DISCLAIMER
 *
 * Do not edit or add to this file if you wish to upgrade this extension to newer
 * version in the future.
 *
 * @category    Mageplaza
 * @package     Mageplaza_Blog
 * @copyright   Copyright (c) Mageplaza (https://www.mageplaza.com/)
 * @license     https://www.mageplaza.com/LICENSE.txt
 */

declare(strict_types=1);

namespace Mageplaza\Blog\Test\Unit\Model\Ai;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Module\Manager as ModuleManager;
use Magento\Framework\ObjectManagerInterface;
use Mageplaza\AiIntegration\Api\AiClientInterface;
use Mageplaza\AiIntegration\Api\ConnectionStatusInterface;
use Mageplaza\AiIntegration\Api\Data\ResultInterface;
use Mageplaza\AiIntegration\Api\ModelListInterface;
use Mageplaza\AiIntegration\Helper\Data as AiHelper;
use Mageplaza\AiIntegration\Exception\AiException;
use Mageplaza\Blog\Model\Ai\Service;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ServiceTest extends TestCase
{
    /**
     * @var AiClientInterface|MockObject
     */
    private $client;

    /**
     * @var ConnectionStatusInterface|MockObject
     */
    private $status;

    /**
     * @var ModelListInterface|MockObject
     */
    private $modelList;

    /**
     * @var ScopeConfigInterface|MockObject
     */
    private $config;

    /**
     * @var ModuleManager|MockObject
     */
    private $moduleManager;

    /**
     * @var AiHelper|MockObject
     */
    private $helper;

    /**
     * @var Service
     */
    private $service;

    protected function setUp(): void
    {
        $this->client = $this->createMock(AiClientInterface::class);
        $this->status = $this->createMock(ConnectionStatusInterface::class);
        $this->modelList = $this->createMock(ModelListInterface::class);
        $this->config = $this->createMock(ScopeConfigInterface::class);
        $this->helper = $this->createMock(AiHelper::class);
        $this->moduleManager = $this->createMock(ModuleManager::class);
        $objectManager = $this->createMock(ObjectManagerInterface::class);
        $objectManager->method('get')->willReturnMap([
            [Service::CLIENT, $this->client],
            [Service::STATUS, $this->status],
            [Service::MODEL_LIST, $this->modelList],
            [Service::HELPER, $this->helper]
        ]);
        $this->service = new Service(
            $this->moduleManager,
            $objectManager,
            $this->config,
            ['assist' => ['max' => 3]]
        );
    }

    /**
     * @param bool $installed
     * @return void
     */
    private function install(bool $installed = true): void
    {
        $this->moduleManager->method('isEnabled')->with(Service::AI_MODULE)->willReturn($installed);
    }

    public function testGetLanguageConvertsLocaleCode(): void
    {
        $this->config->method('getValue')->willReturnOnConsecutiveCalls('vi_VN', ' Vietnamese ', '');
        $this->assertSame('Vietnamese (Vietnam)', $this->service->getLanguage(1));
        $this->assertSame('Vietnamese', $this->service->getLanguage(1));
        $this->assertSame('', $this->service->getLanguage(1));
    }

    public function testAvailabilityAndLimits(): void
    {
        $this->install();
        $this->status->method('isAvailable')->willReturn(true);
        $this->assertTrue($this->service->isAvailable());
        $this->assertSame(['max' => 3], $this->service->getLimits('assist'));
        $this->assertSame([], $this->service->getLimits('none'));
    }

    public function testUnavailable(): void
    {
        $this->install();
        $this->status->method('isAvailable')->willReturn(false);
        $this->assertFalse($this->service->isAvailable());
    }

    public function testWithoutAiIntegrationEverythingIsOff(): void
    {
        $this->install(false);
        $this->config->method('getValue')->willReturn('gpt-x');
        $this->status->expects($this->never())->method('isAvailable');
        $this->assertFalse($this->service->isInstalled());
        $this->assertFalse($this->service->isAvailable());
        $this->assertFalse($this->service->isCustomModel());
        $this->assertSame([], $this->service->getModels('openai'));
        $this->assertSame('gpt-x', $this->service->getModel(1));
        $this->assertSame('gpt-x', $this->service->getEffectiveModel(1));
    }

    public function testEffectiveModelFallsBackToAiIntegration(): void
    {
        $this->install();
        $this->config->method('getValue')->willReturn('');
        $this->helper->method('getModel')->willReturn('base-model');
        $this->modelList->method('getModels')->with('openai')->willReturn(['a', 'b']);
        $this->assertSame('base-model', $this->service->getEffectiveModel(1));
        $this->assertSame(['a', 'b'], $this->service->getModels('openai'));
    }

    public function testRunWithSchemaReturnsDataAndSetsOptions(): void
    {
        $this->install();
        $this->config->method('getValue')->willReturn(' gpt-x ');
        $this->modelList->method('isCustomModel')->willReturn(false);
        $result = $this->createMock(ResultInterface::class);
        $result->method('getData')->willReturn(['a' => 1]);
        $this->client->expects($this->once())->method('complete')->with(
            [['role' => 'user', 'content' => 'hi']],
            ['type' => 'object'],
            ['max_tokens' => 10, 'model' => 'gpt-x', 'source' => 'blog', 'max_retries' => 0]
        )->willReturn($result);

        $this->assertSame(
            ['a' => 1],
            $this->service->run([['role' => 'user', 'content' => 'hi']], ['type' => 'object'], ['max_tokens' => 10])
        );
    }

    public function testRunWithoutSchemaReturnsText(): void
    {
        $this->install();
        $this->config->method('getValue')->willReturn('');
        $result = $this->createMock(ResultInterface::class);
        $result->method('getText')->willReturn('plain');
        $this->client->expects($this->once())->method('complete')->with(
            $this->anything(),
            null,
            ['source' => 'blog', 'max_retries' => 0]
        )->willReturn($result);

        $this->assertSame('plain', $this->service->run([]));
    }

    public function testCustomModelDropsModelOption(): void
    {
        $this->install();
        $this->config->method('getValue')->willReturn('gpt-x');
        $this->modelList->method('isCustomModel')->willReturn(true);
        $result = $this->createMock(ResultInterface::class);
        $result->method('getText')->willReturn('');
        $this->client->expects($this->once())->method('complete')->with(
            $this->anything(),
            null,
            ['source' => 'blog', 'max_retries' => 0]
        )->willReturn($result);

        $this->service->run([], null, ['model' => 'forced']);
    }

    public function testNullDataWithSchemaIsInvalidResponse(): void
    {
        $this->install();
        $this->config->method('getValue')->willReturn('');
        $result = $this->createMock(ResultInterface::class);
        $result->method('getData')->willReturn(null);
        $this->client->method('complete')->willReturn($result);

        $this->expectException(AiException::class);
        $this->service->run([], ['type' => 'object']);
    }

    /**
     * @param string $type
     * @dataProvider errorProvider
     */
    #[DataProvider('errorProvider')]
    public function testErrorMapsAiException(string $type): void
    {
        $e = AiException::create($type);
        $this->assertSame(
            ['success' => false, 'type' => $e->getType(), 'message' => $e->getMessage()],
            $this->service->error($e)
        );
    }

    /**
     * @return array
     */
    public static function errorProvider(): array
    {
        return [
            'quota' => [AiException::QUOTA],
            'truncated' => [AiException::TRUNCATED],
            'timeout' => [AiException::TIMEOUT],
            'invalid key' => [AiException::INVALID_KEY],
        ];
    }
}
