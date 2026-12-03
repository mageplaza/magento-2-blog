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

namespace Mageplaza\Blog\Setup\Patch\Data;

use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Mageplaza\Blog\Model\Post\PlainText;

class BackfillShortDescriptionText implements DataPatchInterface
{
    private const BATCH = 500;

    /**
     * @var ModuleDataSetupInterface
     */
    private $moduleDataSetup;

    /**
     * @param ModuleDataSetupInterface $moduleDataSetup
     */
    public function __construct(ModuleDataSetupInterface $moduleDataSetup)
    {
        $this->moduleDataSetup = $moduleDataSetup;
    }

    /**
     * @inheritdoc
     */
    public function apply()
    {
        $connection = $this->moduleDataSetup->getConnection();
        $table      = $this->moduleDataSetup->getTable('mageplaza_blog_post');
        $lastId     = 0;

        do {
            $rows = $connection->fetchPairs(
                $connection->select()
                    ->from($table, ['post_id', 'short_description'])
                    ->where('post_id > ?', $lastId)
                    ->order('post_id')
                    ->limit(self::BATCH)
            );
            foreach ($rows as $postId => $html) {
                $connection->update(
                    $table,
                    ['short_description_text' => PlainText::fromHtml($html)],
                    ['post_id = ?' => $postId]
                );
                $lastId = $postId;
            }
        } while (count($rows) === self::BATCH);

        return $this;
    }

    /**
     * @inheritdoc
     */
    public function getAliases()
    {
        return [];
    }

    /**
     * @inheritdoc
     */
    public static function getDependencies()
    {
        return [InsertData::class];
    }
}
