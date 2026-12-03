<?php
/**
 * Mageplaza
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the mageplaza.com license that is
 * available through the world-wide-web at this URL:
 * https://www.mageplaza.com/LICENSE.txt
 *
 * DISCLAIMER
 *
 * Do not edit or add to this file if you wish to upgrade this extension to newer
 * version in the future.
 *
 * @category    Mageplaza
 * @package     Mageplaza_Core
 * @copyright   Copyright (c) Mageplaza (https://www.mageplaza.com/)
 * @license     https://www.mageplaza.com/LICENSE.txt
 */

namespace Mageplaza\Blog\Block\Adminhtml\Renderer;

use Magento\Backend\Block\Context;
use Magento\Backend\Block\Widget\Grid\Column\Renderer\AbstractRenderer;
use Magento\Catalog\Helper\Image;
use Magento\Framework\DataObject;

/**
 * Class ProductThumbnail
 * @package Mageplaza\Blog\Block\Adminhtml\Renderer
 */
class ProductThumbnail extends AbstractRenderer
{
    /**
     * @var Image
     */
    protected $imageHelper;

    /**
     * ProductThumbnail constructor.
     *
     * @param Context $context
     * @param Image $imageHelper
     * @param array $data
     */
    public function __construct(
        Context $context,
        Image $imageHelper,
        array $data = []
    ) {
        $this->imageHelper = $imageHelper;

        parent::__construct($context, $data);
    }

    /**
     * @param DataObject $row
     *
     * @return string
     */
    public function render(DataObject $row)
    {
        $url = $this->imageHelper->init($row, 'product_thumbnail_image')->getUrl();

        return '<img src="' . $this->escapeUrl($url) . '" width="50" alt="' . $this->escapeHtmlAttr($row->getName())
            . '" class="admin__control-thumbnail"/>';
    }
}
