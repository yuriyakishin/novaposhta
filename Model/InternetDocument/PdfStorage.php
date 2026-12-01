<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\InternetDocument;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem;

/**
 * Waybill PDFs kept on the server: the Nova Poshta print link carries the API key and must not reach the browser.
 */
class PdfStorage
{
    private const DIRECTORY = 'yu_novaposhta/ttn';
    private const REF_PATTERN = '/^[0-9a-f-]{36}$/i';

    public function __construct(
        private readonly Filesystem $filesystem,
    ) {
    }

    /**
     * Save the waybill PDF.
     *
     * @param string $ref
     * @param string $pdf
     * @return void
     * @throws \Magento\Framework\Exception\FileSystemException
     */
    public function save(string $ref, string $pdf): void
    {
        $this->filesystem->getDirectoryWrite(DirectoryList::VAR_DIR)->writeFile($this->path($ref), $pdf);
    }

    /**
     * Saved waybill PDF, or null when it is not on disk.
     *
     * @param string $ref
     * @return string|null
     * @throws \Magento\Framework\Exception\FileSystemException
     */
    public function load(string $ref): ?string
    {
        $directory = $this->filesystem->getDirectoryRead(DirectoryList::VAR_DIR);
        $path = $this->path($ref);

        return $directory->isFile($path) ? $directory->readFile($path) : null;
    }

    /**
     * Delete the saved waybill PDF, if any.
     *
     * @param string $ref
     * @return void
     * @throws \Magento\Framework\Exception\FileSystemException
     */
    public function delete(string $ref): void
    {
        $directory = $this->filesystem->getDirectoryWrite(DirectoryList::VAR_DIR);
        $path = $this->path($ref);
        if ($directory->isFile($path)) {
            $directory->delete($path);
        }
    }

    /**
     * PDF path inside var/; the Ref is checked so it cannot leave the directory.
     *
     * @param string $ref
     * @return string
     * @throws \InvalidArgumentException
     */
    private function path(string $ref): string
    {
        if (!preg_match(self::REF_PATTERN, $ref)) {
            throw new \InvalidArgumentException('Not a Nova Poshta Ref');
        }

        return self::DIRECTORY . '/' . strtolower($ref) . '.pdf';
    }
}
