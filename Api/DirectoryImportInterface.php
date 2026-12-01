<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Api;

use Yu\NovaPoshta\Api\Data\ImportResultInterface;
use Yu\NovaPoshta\Exception\ImportException;

/**
 * Copies the Nova Poshta directory into local tables.
 */
interface DirectoryImportInterface
{
    /**
     * Import all cities from Nova Poshta into the local directory.
     *
     * @param callable(int): void|null $progress receives the number of rows saved so far
     * @return ImportResultInterface
     * @throws ImportException
     */
    public function importCities(?callable $progress = null): ImportResultInterface;

    /**
     * Also recounts selectable points per city.
     *
     * @param callable(int): void|null $progress receives the number of rows saved so far
     * @return ImportResultInterface
     * @throws ImportException
     */
    public function importWarehouses(?callable $progress = null): ImportResultInterface;
}
