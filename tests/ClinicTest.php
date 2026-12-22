<?php

declare(strict_types=1);

namespace App\Tests;

use App\Clinic;
use App\Db;
use PHPUnit\Framework\TestCase;

final class ClinicTest extends TestCase
{
    private FakeClient $client;
    private Clinic $clinic;
    private \PDO $db;

    protected function setUp(): void
    {
        $this->client = new FakeClient();
        $this->db = Db::open(':memory:');
        $this->clinic = new Clinic($this->db, $this->client);
    }

    public function testSearchListsRowsAndStoresNothing(): void
    {
        $this->client->found = [Fixtures::medicine(['uuid' => 'a']), Fixtures::medicine(['uuid' => 'b', 'strength' => '650 mg'])];
        [$status, , $body] = $this->clinic->handle('GET', '/search', ['q' => 'napa']);
        $data = json_decode($body, true);

        $this->assertSame(200, $status);
        $this->assertSame(['a', 'b'], array_column($data['items'], 'uuid'));
        $this->assertSame('Beximco Pharmaceuticals Ltd.', $data['items'][0]['manufacturer']);
        $this->assertSame('650 mg', $data['items'][1]['strength']);
        $this->assertSame(0, (int) $this->db->query('SELECT COUNT(*) FROM prescription_lines')->fetchColumn());
        $this->assertSame(400, $this->clinic->handle('GET', '/search', ['q' => 'n'])[0]);
    }

    public function testSearchErrorAnswers502(): void
    {
        $this->client->down = true;
        $this->assertSame(502, $this->clinic->handle('GET', '/search', ['q' => 'napa'])[0]);
    }

    public function testSaveAndReadBackAPrescription(): void
    {
        $rx = ['patient_ref' => 'PT-0001', 'lines' => [
            ['uuid' => 'a', 'product_name' => 'Napa 500 mg Tablet', 'dose' => '1 tablet', 'directions' => 'Three times a day for 3 days'],
        ]];
        [$status, , $body] = $this->clinic->handle('POST', '/prescriptions', [], json_encode($rx));
        $this->assertSame(201, $status);

        [$status, , $body] = $this->clinic->handle('GET', '/prescriptions/' . json_decode($body, true)['id']);
        $data = json_decode($body, true);
        $this->assertSame(200, $status);
        $this->assertSame('PT-0001', $data['patient_ref']);
        $this->assertSame($rx['lines'][0], $data['lines'][0]);
    }

    public function testBadPrescriptionsAreRefused(): void
    {
        foreach (['{}', '{"patient_ref":"x","lines":[]}', '{"patient_ref":"x","lines":[{"uuid":"a","product_name":"n","dose":"","directions":""}]}'] as $bad) {
            $this->assertSame(400, $this->clinic->handle('POST', '/prescriptions', [], $bad)[0]);
        }
        $this->assertSame(404, $this->clinic->handle('GET', '/prescriptions/99')[0]);
    }

    public function testThePageIsServedAndWaits250Ms(): void
    {
        [$status, $type, $html] = $this->clinic->handle('GET', '/');
        $this->assertSame(200, $status);
        $this->assertStringContainsString('text/html', $type);
        $this->assertStringContainsString('250', $html);
    }
}
