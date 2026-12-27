<?php

declare(strict_types=1);

namespace App\Tests;

use App\Clinic;
use App\Db;
use PHPUnit\Framework\TestCase;

final class ClinicTest extends TestCase
{
    private const UUID = '01a1ba6f-f4d6-7143-ac84-9376f520eef8';
    private const DOWN = 'Medicine details are not available right now.';

    private FakeClient $client;
    private Clinic $clinic;
    private \PDO $db;

    protected function setUp(): void
    {
        $this->client = new FakeClient();
        $this->db = Db::open(':memory:');
        $this->clinic = new Clinic($this->db, $this->client);
    }

    /**
     * @param array<mixed> $query
     * @return array{0: int, 1: array<string, mixed>}
     */
    private function ask(string $method, string $path, array $query = [], string $body = ''): array
    {
        $answer = $this->clinic->handle($method, $path, $query, $body);

        return [$answer->status, json_decode($answer->body, true)];
    }

    public function testSearchListsRowsAndStoresNothing(): void
    {
        $this->client->found = [Fixtures::medicine(['uuid' => 'a']), Fixtures::medicine(['uuid' => 'b', 'strength' => '650 mg'])];
        [$status, $data] = $this->ask('GET', '/search', ['q' => 'napa']);

        $this->assertSame(200, $status);
        $this->assertSame(['a', 'b'], array_column($data['items'], 'uuid'));
        $this->assertSame('Beximco Pharmaceuticals Ltd.', $data['items'][0]['manufacturer']);
        $this->assertSame('650 mg', $data['items'][1]['strength']);
        $this->assertSame(1, (int) $this->db->query('SELECT COUNT(*) FROM prescription_lines')->fetchColumn());
    }

    public function testAShortSearchIsRefused(): void
    {
        foreach (['na', ['napa'], null] as $q) {
            $this->assertSame(400, $this->ask('GET', '/search', ['q' => $q])[0]);
        }
    }

    public function testSearchErrorAnswers502(): void
    {
        $this->client->down = true;
        $this->assertSame(502, $this->ask('GET', '/search', ['q' => 'napa'])[0]);
    }

    public function testSaveAndReadBackAPrescription(): void
    {
        $rx = ['patient_ref' => 'PT-0002', 'lines' => [
            ['uuid' => self::UUID, 'product_name' => 'Napa 500 mg Tablet', 'dose' => 'As written', 'directions' => 'After food'],
        ]];
        [$status, $saved] = $this->ask('POST', '/prescriptions', [], (string) json_encode($rx));
        $this->assertSame(201, $status);

        [$status, $data] = $this->ask('GET', '/prescriptions/' . $saved['id']);
        $this->assertSame(200, $status);
        $this->assertSame('PT-0002', $data['patient_ref']);
        $this->assertSame($rx['lines'][0], $data['lines'][0]);
        $this->assertStringContainsString('PT-0002', $this->clinic->handle('GET', '/')->body);
    }

    public function testBadPrescriptionsAreRefused(): void
    {
        $line = ['uuid' => self::UUID, 'product_name' => 'n', 'dose' => 'x', 'directions' => ''];
        foreach ([['uuid' => 'a'], ['dose' => ''], ['product_name' => ''], ['directions' => null]] as $bad) {
            $this->assertSame(400, $this->ask('POST', '/prescriptions', [], (string) json_encode(['patient_ref' => 'x', 'lines' => [$bad + $line]]))[0]);
        }
        $this->assertSame(400, $this->ask('POST', '/prescriptions', [], '{}')[0]);
        $this->assertSame(400, $this->ask('POST', '/prescriptions', [], '{"patient_ref":"x","lines":[]}')[0]);
        $this->assertSame(404, $this->ask('GET', '/prescriptions/99')[0]);
        $this->assertSame(404, $this->clinic->handle('GET', '/prescriptions/99/page')->status);
    }

    public function testThePageShowsTheRecordEscapedWithLiveDetails(): void
    {
        $this->db->exec("UPDATE prescription_lines SET dose = '<b>x</b>'");
        $page = $this->clinic->handle('GET', '/prescriptions/1/page');

        $this->assertSame(200, $page->status);
        $this->assertStringContainsString('&lt;b&gt;x&lt;/b&gt;', $page->body);
        $this->assertStringContainsString('Beximco Pharmaceuticals Ltd.', $page->body);
    }

    public function testThePageOpensWhenTheApiIsDown(): void
    {
        $this->client->down = true;
        $page = $this->clinic->handle('GET', '/prescriptions/1/page');

        $this->assertSame(200, $page->status);
        $this->assertStringContainsString('Napa 500 mg Tablet', $page->body);
        $this->assertStringContainsString(self::DOWN, $page->body);
    }

    public function testTheAppWorksWithoutAKeyAndSaysWhatToDo(): void
    {
        $this->clinic = new Clinic($this->db, null);

        foreach (['/', '/new'] as $path) {
            $this->assertStringContainsString('OUSHODH_API_KEY', $this->clinic->handle('GET', $path)->body);
        }
        $this->assertStringContainsString(self::DOWN, $this->clinic->handle('GET', '/prescriptions/1/page')->body);
        [$status, $data] = $this->ask('GET', '/search', ['q' => 'napa']);
        $this->assertSame(503, $status);
        $this->assertStringContainsString('Set OUSHODH_API_KEY in .env, then start again.', $data['error']);
    }

    public function testAMergedMedicineGetsItsNewIdAndKeepsItsName(): void
    {
        $this->client->uuid = '01a1ba6f-f258-7524-8967-572db5b736fc';
        $page = $this->clinic->handle('GET', '/prescriptions/1/page');

        $this->assertStringContainsString('Paracetamol', $page->body);
        $line = $this->ask('GET', '/prescriptions/1')[1]['lines'][0];
        $this->assertSame([$this->client->uuid, 'Napa 500 mg Tablet'], [$line['uuid'], $line['product_name']]);
    }
}
