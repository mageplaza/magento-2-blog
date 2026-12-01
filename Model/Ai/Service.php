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

namespace Mageplaza\Blog\Model\Ai;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Module\Manager as ModuleManager;
use Magento\Framework\ObjectManagerInterface;
use Magento\Store\Model\ScopeInterface;
use Mageplaza\AiIntegration\Exception\AiException;

class Service
{
    public const XML_PATH_MODEL = 'blog/ai/model';
    public const XML_PATH_LANGUAGE = 'blog/ai/language';
    public const SOURCE = 'blog';
    public const AI_MODULE = 'Mageplaza_AiIntegration';
    public const CLIENT = 'Mageplaza\\AiIntegration\\Api\\AiClientInterface';
    public const STATUS = 'Mageplaza\\AiIntegration\\Api\\ConnectionStatusInterface';
    public const MODEL_LIST = 'Mageplaza\\AiIntegration\\Api\\ModelListInterface';
    public const HELPER = 'Mageplaza\\AiIntegration\\Helper\\Data';

    /**
     * @var ModuleManager
     */
    private $moduleManager;

    /**
     * @var ObjectManagerInterface
     */
    private $objectManager;

    /**
     * @var ScopeConfigInterface
     */
    private $scopeConfig;

    /**
     * @var array
     */
    private $limits;

    /**
     * @param ModuleManager $moduleManager
     * @param ObjectManagerInterface $objectManager
     * @param ScopeConfigInterface $scopeConfig
     * @param array $limits
     */
    public function __construct(
        ModuleManager $moduleManager,
        ObjectManagerInterface $objectManager,
        ScopeConfigInterface $scopeConfig,
        array $limits = []
    ) {
        $this->moduleManager = $moduleManager;
        $this->objectManager = $objectManager;
        $this->scopeConfig = $scopeConfig;
        $this->limits = $limits;
    }

    /**
     * @return bool
     */
    public function isInstalled(): bool
    {
        return $this->moduleManager->isEnabled(self::AI_MODULE);
    }

    /**
     * @return bool
     */
    public function isAvailable(): bool
    {
        return $this->isInstalled() && $this->get(self::STATUS)->isAvailable();
    }

    /**
     * @return bool
     */
    public function isCustomModel(): bool
    {
        return $this->isInstalled() && $this->get(self::MODEL_LIST)->isCustomModel();
    }

    /**
     * @param string $provider
     * @return array
     */
    public function getModels(string $provider): array
    {
        return $this->isInstalled() ? $this->get(self::MODEL_LIST)->getModels($provider) : [];
    }

    /**
     * @param string $feature
     * @return array
     */
    public function getLimits(string $feature): array
    {
        return $this->limits[$feature] ?? [];
    }

    /**
     * @param int $storeId
     * @return string
     */
    public function getLanguage(int $storeId = 0): string
    {
        $value = trim((string)$this->scopeConfig->getValue(self::XML_PATH_LANGUAGE, ScopeInterface::SCOPE_STORE, $storeId));
        if (preg_match('/^[a-z]{2,3}_[A-Z]{2}$/', $value)) {
            return \Locale::getDisplayName($value, 'en');
        }

        return $value;
    }

    /**
     * @param int $storeId
     * @return string
     */
    public function getModel(int $storeId = 0): string
    {
        $model = trim((string)$this->scopeConfig->getValue(self::XML_PATH_MODEL, ScopeInterface::SCOPE_STORE, $storeId));

        return $model !== '' && !$this->isCustomModel() ? $model : '';
    }

    /**
     * @param int $storeId
     * @return string
     */
    public function getEffectiveModel(int $storeId = 0): string
    {
        if ($this->getModel($storeId) !== '') {
            return $this->getModel($storeId);
        }

        return $this->isInstalled() ? (string)$this->get(self::HELPER)->getModel() : '';
    }

    /**
     * @param array $messages
     * @param array|null $schema
     * @param array $options
     * @param int $storeId
     * @return array|string
     * @throws AiException
     */
    public function run(array $messages, ?array $schema = null, array $options = [], int $storeId = 0)
    {
        unset($options['model']);
        $model = $this->getModel($storeId);
        if ($model !== '') {
            $options['model'] = $model;
        }
        $options['source'] = self::SOURCE;
        $options['max_retries'] = 0;

        $result = $this->get(self::CLIENT)->complete($messages, $schema, $options);
        if ($schema === null) {
            return $result->getText();
        }
        $data = $result->getData();
        if ($data === null) {
            throw AiException::create(AiException::INVALID_RESPONSE);
        }

        return $data;
    }

    /**
     * @param AiException $e
     * @return array
     */
    public function error(AiException $e): array
    {
        return ['success' => false, 'type' => $e->getType(), 'message' => $e->getMessage()];
    }

    /**
     * @param string $type
     * @return mixed
     */
    private function get(string $type)
    {
        return $this->objectManager->get($type);
    }
}
