<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Block\Adminhtml\System\Config;

use Magento\Backend\Block\Template\Context;
use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\View\Helper\SecureHtmlRenderer;
use Yu\NovaPoshta\Model\Directory\DirectoryImport;
use Yu\NovaPoshta\Model\Directory\DirectoryStatus as DirectoryStatusModel;

/**
 * Directory counts, last imports and the "update now" button.
 */
class DirectoryStatus extends Field
{
    /**
     * @var string
     */
    protected $_template = 'Yu_NovaPoshta::system/config/directory-status.phtml';

    public function __construct(
        Context $context,
        private readonly DirectoryStatusModel $directoryStatus,
        array $data = [],
        ?SecureHtmlRenderer $secureRenderer = null
    ) {
        parent::__construct($context, $data, $secureRenderer);
    }

    /**
     * @inheritdoc
     */
    public function render(AbstractElement $element): string
    {
        $element->unsScope()->unsCanUseWebsiteValue()->unsCanUseDefaultValue();

        return parent::render($element);
    }

    /**
     * Number of imported cities.
     *
     * @return int
     */
    public function getCityCount(): int
    {
        return $this->directoryStatus->getCityCount();
    }

    /**
     * Number of imported points customers can choose.
     *
     * @return int
     */
    public function getWarehouseCount(): int
    {
        return $this->directoryStatus->getSelectableWarehouseCount();
    }

    /**
     * One status line per import type: last result or error.
     *
     * @return list<string>
     */
    public function getImportLines(): array
    {
        return [
            $this->describe((string)__('Cities'), $this->directoryStatus->getLastImport(DirectoryImport::TYPE_CITIES)),
            $this->describe(
                (string)__('Points'),
                $this->directoryStatus->getLastImport(DirectoryImport::TYPE_WAREHOUSES)
            ),
        ];
    }

    /**
     * Whether the admin user may run the directory import.
     *
     * @return bool
     */
    public function canImport(): bool
    {
        return $this->_authorization->isAllowed('Yu_NovaPoshta::directory_import');
    }

    /**
     * URL of the directory import action.
     *
     * @return string
     */
    public function getImportUrl(): string
    {
        return $this->getUrl('novaposhta/directory/import');
    }

    /**
     * @inheritdoc
     */
    protected function _getElementHtml(AbstractElement $element): string
    {
        return $this->_toHtml();
    }

    /**
     * Status line of one import type.
     *
     * @param string $label
     * @param array<string, mixed> $import
     * @return string
     */
    private function describe(string $label, array $import): string
    {
        $parts = [];
        if (isset($import['finished_at'])) {
            $parts[] = (string)__(
                'last import %1: %2 saved, %3 removed',
                $this->formatUtc((string)$import['finished_at']),
                (int)($import['saved'] ?? 0),
                (int)($import['deleted'] ?? 0)
            );
            if (empty($import['cleanup_done'])) {
                $parts[] = (string)__('stale rows kept because the answer looked incomplete');
            }
        } else {
            $parts[] = (string)__('never imported');
        }
        if (isset($import['error'], $import['failed_at'])
            && (string)$import['failed_at'] >= (string)($import['finished_at'] ?? '')
        ) {
            $parts[] = (string)__(
                'last attempt %1 failed: %2',
                $this->formatUtc((string)$import['failed_at']),
                (string)$import['error']
            );
        }

        return $label . ': ' . implode('; ', $parts);
    }

    /**
     * Format a stored UTC time in the admin locale and timezone.
     *
     * @param string $utc
     * @return string
     */
    private function formatUtc(string $utc): string
    {
        return $this->formatDate($utc, \IntlDateFormatter::MEDIUM, true);
    }
}
