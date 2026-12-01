<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Controller\Adminhtml\Directory;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Exception\LocalizedException;
use Yu\NovaPoshta\Api\DirectoryImportInterface;

/**
 * Triggers a full directory import from the admin settings page button.
 */
class Import extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Yu_NovaPoshta::directory_import';

    public function __construct(
        Context $context,
        private readonly DirectoryImportInterface $directoryImport,
        private readonly JsonFactory $jsonFactory,
    ) {
        parent::__construct($context);
    }

    /**
     * @inheritdoc
     */
    public function execute(): Json
    {
        // a full import takes minutes; it must finish even if the browser stops waiting
        ignore_user_abort(true);
        set_time_limit(0);

        $result = $this->jsonFactory->create();
        try {
            $cities = $this->directoryImport->importCities();
            $warehouses = $this->directoryImport->importWarehouses();
        } catch (LocalizedException $e) {
            return $result->setData(['success' => false, 'message' => $e->getMessage()]);
        }

        return $result->setData([
            'success' => true,
            'message' => (string)__(
                'Directory updated: %1 cities, %2 points.',
                $cities->getSaved(),
                $warehouses->getSaved()
            ),
        ]);
    }
}
