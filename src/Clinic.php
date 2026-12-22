<?php

declare(strict_types=1);

namespace App;

use Oushodh\Client;
use Oushodh\Exception\OushodhException;
use PDO;

/** The page and three routes. Each returns [status, content type, body]. */
final class Clinic
{
    private const MAX = 500;

    public function __construct(private PDO $db, private Client $client, private string $pageFile = __DIR__ . '/../public/page.html')
    {
    }

    /** @return array{0: int, 1: string, 2: string} */
    public function handle(string $method, string $path, array $query = [], string $body = ''): array
    {
        if ($method === 'GET' && $path === '/') {
            return [200, 'text/html; charset=utf-8', (string) file_get_contents($this->pageFile)];
        }
        [$status, $data] = match (true) {
            $method === 'GET' && $path === '/search' => $this->search((string) ($query['q'] ?? '')),
            $method === 'POST' && $path === '/prescriptions' => $this->save(json_decode($body, true)),
            $method === 'GET' && preg_match('#^/prescriptions/(\d+)$#', $path, $m) === 1 => $this->show((int) $m[1]),
            default => [404, ['error' => 'not found']],
        };

        return [$status, 'application/json', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)];
    }

    /** One row is one brand in one strength and form. The rows are answered, not stored. */
    private function search(string $q): array
    {
        if (mb_strlen(trim($q)) < 2) {
            return [400, ['error' => 'q needs at least 2 characters']];
        }
        try {
            $result = $this->client->search(trim($q), limit: 10);
        } catch (OushodhException $e) {
            error_log('search failed: ' . $e->getMessage());

            return [502, ['error' => 'Search is not available now. Try again in a moment.']];
        }

        return [200, ['items' => array_map(fn($m) => [
            'uuid' => $m->uuid, 'product_name' => $m->productName, 'generic_name' => $m->genericName,
            'strength' => $m->strength, 'dosage_form' => $m->dosageForm, 'manufacturer' => $m->manufacturer?->name,
        ], $result->items)]];
    }

    private function save(mixed $in): array
    {
        $lines = is_array($in) ? ($in['lines'] ?? null) : null;
        if (!is_array($in) || !self::text($in['patient_ref'] ?? null) || !is_array($lines) || $lines === []) {
            return [400, ['error' => 'patient_ref and at least one line are required']];
        }
        foreach ($lines as $l) {
            if (!is_array($l) || !self::text($l['uuid'] ?? null) || !self::text($l['product_name'] ?? null)
                || !self::text($l['dose'] ?? null) || !is_string($l['directions'] ?? null) || mb_strlen($l['directions']) > self::MAX) {
                return [400, ['error' => 'each line needs uuid, product_name, dose and directions']];
            }
        }

        $this->db->beginTransaction();
        $this->db->prepare('INSERT INTO prescriptions (patient_ref, created_at) VALUES (?, ?)')
            ->execute([trim($in['patient_ref']), gmdate('Y-m-d\TH:i:s\Z')]);
        $id = (int) $this->db->lastInsertId();
        $add = $this->db->prepare('INSERT INTO prescription_lines (prescription_id, oushodh_uuid, product_name, dose, directions) VALUES (?, ?, ?, ?, ?)');
        foreach ($lines as $l) {
            $add->execute([$id, $l['uuid'], $l['product_name'], trim($l['dose']), trim($l['directions'])]);
        }
        $this->db->commit();

        return [201, ['id' => $id]];
    }

    private function show(int $id): array
    {
        $stmt = $this->db->prepare('SELECT id, patient_ref, created_at FROM prescriptions WHERE id = ?');
        $stmt->execute([$id]);
        $rx = $stmt->fetch();
        if ($rx === false) {
            return [404, ['error' => 'no such prescription']];
        }
        $lines = $this->db->prepare('SELECT oushodh_uuid AS uuid, product_name, dose, directions FROM prescription_lines WHERE prescription_id = ? ORDER BY id');
        $lines->execute([$id]);

        return [200, $rx + ['lines' => $lines->fetchAll()]];
    }

    private static function text(mixed $v): bool
    {
        return is_string($v) && trim($v) !== '' && mb_strlen($v) <= self::MAX;
    }
}
