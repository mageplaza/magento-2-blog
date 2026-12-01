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

namespace Mageplaza\Blog\Controller\Adminhtml\Idea;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Forward;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\View\Result\Page;
use Magento\Framework\View\Result\PageFactory;
use Mageplaza\Blog\Model\Ai\Service;

class Index extends Action
{
    public const ADMIN_RESOURCE = 'Mageplaza_Blog::ai_ideas';

    /**
     * @var PageFactory
     */
    private $resultPageFactory;

    /**
     * @var Service
     */
    private $service;

    /**
     * @param Context $context
     * @param PageFactory $resultPageFactory
     * @param Service $service
     */
    public function __construct(Context $context, PageFactory $resultPageFactory, Service $service)
    {
        $this->resultPageFactory = $resultPageFactory;
        $this->service = $service;

        parent::__construct($context);
    }

    /**
     * @return Page|Forward
     */
    public function execute()
    {
        if (!$this->service->isInstalled()) {
            return $this->resultFactory->create(ResultFactory::TYPE_FORWARD)->forward('noroute');
        }
        $resultPage = $this->resultPageFactory->create();
        $resultPage->setActiveMenu('Mageplaza_Blog::ai_ideas');
        $resultPage->getConfig()->getTitle()->prepend(__('Topic Ideas'));

        return $resultPage;
    }
}
