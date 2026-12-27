<?php

declare(strict_types=1);

namespace App\Tests;

use Oushodh\Client;
use Oushodh\Exception\ServerException;
use Oushodh\MedicineType;
use Oushodh\Model\LookupResult;
use Oushodh\Model\SearchResult;

/** Answers from arrays and never touches the network. */
final class FakeClient extends Client
{
    public bool $down = false;
    /** The uuid the API answers with, when it is not the one asked for. */
    public ?string $uuid = null;
    /** @var list<array<string, mixed>> */
    public array $found = [];

    public function __construct()
    {
        parent::__construct('test-key');
    }

    private function check(): void
    {
        if ($this->down) {
            throw new ServerException('down', 500);
        }
    }

    public function search(string $q, ?int $limit = null, ?int $offset = null, ?string $form = null, ?int $manufacturer = null, MedicineType|string|null $type = null, ?bool $dgdaListed = null): SearchResult
    {
        $this->check();

        return new SearchResult(['items' => $this->found, 'total' => count($this->found)]);
    }

    public function lookupMedicines(array $refs): LookupResult
    {
        $this->check();

        return new LookupResult(['items' => array_map(
            fn(string $ref) => ['ref' => $ref, 'medicine' => Fixtures::medicine(['uuid' => $this->uuid ?? $ref])],
            $refs,
        )]);
    }
}
