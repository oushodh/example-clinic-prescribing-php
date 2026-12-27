<?php

declare(strict_types=1);

namespace App;

use DateTimeImmutable;
use DateTimeZone;
use Oushodh\Model\Medicine as Answer;

/** One API answer, ready for a page. A null in the answer is left out. */
final readonly class Medicine
{
    public string $uuid;

    public string $name;

    public function __construct(private Answer $answer)
    {
        $this->uuid = $answer->uuid;
        $this->name = $answer->productName;
    }

    /** @return array{uuid: string, product_name: string, generic_name: ?string, manufacturer: ?string} */
    public function row(): array
    {
        return [
            'uuid' => $this->uuid,
            'product_name' => $this->name,
            'generic_name' => $this->answer->genericName,
            'manufacturer' => $this->answer->manufacturer?->name,
        ];
    }

    /** @return array<string, string> */
    public function facts(): array
    {
        $a = $this->answer;

        return array_filter([
            'Generic name' => $a->genericName,
            'Strength' => $a->strength,
            'Dosage form' => $a->dosageForm,
            'Manufacturer' => $a->manufacturer?->name,
            'Pack' => implode(', ', array_filter([$a->size, $a->unit])),
            'DGDA registration' => implode(', ', $a->raw['dar_numbers'] ?? []),
            'Record changed' => (new DateTimeImmutable($a->lastUpdated))->setTimezone(new DateTimeZone('Asia/Dhaka'))->format('j M, Y'),
        ], fn (?string $value) => $value !== null && $value !== '');
    }
}
