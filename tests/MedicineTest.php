<?php

declare(strict_types=1);

namespace App\Tests;

use App\Medicine;
use Oushodh\Model\Medicine as Answer;
use PHPUnit\Framework\TestCase;

final class MedicineTest extends TestCase
{
    /** @param array<string, mixed> $over */
    private static function medicine(array $over): Medicine
    {
        return new Medicine(new Answer(Fixtures::medicine($over)));
    }

    public function testANullIsLeftOut(): void
    {
        $facts = self::medicine(['strength' => null, 'manufacturer' => null, 'unit' => null])->facts();

        $this->assertSame(['Generic name', 'Dosage form', 'Record changed'], array_keys($facts));
    }

    public function testDatesAreInBangladeshTime(): void
    {
        $this->assertSame('24 Dec, 2026', self::medicine(['last_updated' => '2026-12-23T19:39:19Z'])->facts()['Record changed']);
    }
}
