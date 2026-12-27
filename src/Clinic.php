<?php

declare(strict_types=1);

namespace App;

use Oushodh\Client;
use Oushodh\Exception\OushodhException;
use PDO;

/** The pages and the routes. Without a key there is no client: the pages still open, and say what to do. */
final class Clinic
{
    private const MAX = 500;
    private const NO_KEY = 'Set OUSHODH_API_KEY in .env, then start again. Get a free key: https://app.oushodh.dev/keys';

    public function __construct(private PDO $db, private ?Client $client)
    {
    }

    /** @param array<mixed> $query */
    public function handle(string $method, string $path, array $query = [], string $body = ''): Response
    {
        return match (true) {
            $method === 'GET' && $path === '/' => $this->index(),
            $method === 'GET' && $path === '/new' => $this->page('new', 'Write a prescription'),
            $method === 'GET' && $path === '/search' => $this->search($query['q'] ?? null),
            $method === 'POST' && $path === '/prescriptions' => $this->save(json_decode($body, true)),
            $method === 'GET' && preg_match('#^/prescriptions/(\d{1,18})$#', $path, $m) === 1 => $this->show((int) $m[1]),
            $method === 'GET' && preg_match('#^/prescriptions/(\d{1,18})/page$#', $path, $m) === 1 => $this->showPage((int) $m[1]),
            default => $this->page('not-found', 'Not found', [], 404),
        };
    }

    private function index(): Response
    {
        return $this->page('prescriptions', 'Prescriptions', ['prescriptions' => $this->db->query(<<<'SQL'
            SELECT p.*, (SELECT COUNT(*) FROM prescription_lines l WHERE l.prescription_id = p.id) AS medicines
            FROM prescriptions p ORDER BY p.id DESC LIMIT 20
        SQL)]);
    }

    /** One row is one brand in one strength and form. The rows are answered, not stored. */
    private function search(mixed $q): Response
    {
        $q = is_string($q) ? trim($q) : '';
        if (mb_strlen($q) < 3 || mb_strlen($q) > 100) {
            return self::error(400, 'Type at least 3 letters.');
        }
        if (!$this->client) {
            return self::error(503, self::NO_KEY);
        }
        try {
            $items = $this->client->search($q, limit: 10)->items;
        } catch (OushodhException $e) {
            error_log('Oushodh: search failed: ' . $e->getMessage());

            return self::error(502, 'Search is not available right now. Try again in a moment.');
        }

        return Response::json(['items' => array_map(
            fn($m) => (new Medicine($m))->row() + ['strength' => $m->strength, 'dosage_form' => $m->dosageForm],
            $items,
        )]);
    }

    private function save(mixed $in): Response
    {
        $lines = is_array($in) ? ($in['lines'] ?? null) : null;
        if (!is_array($in) || !self::text($in['patient_ref'] ?? null) || !is_array($lines) || $lines === []) {
            return self::error(400, 'patient_ref and at least one line are required');
        }
        foreach ($lines as $l) {
            if (!is_array($l) || !is_string($l['uuid'] ?? null) || !preg_match('/^[0-9a-f]{8}(-[0-9a-f]{4}){3}-[0-9a-f]{12}$/D', $l['uuid']) || !self::text($l['product_name'] ?? null)
                || !self::text($l['dose'] ?? null) || !is_string($l['directions'] ?? null) || mb_strlen($l['directions']) > self::MAX) {
                return self::error(400, 'each line needs uuid, product_name, dose and directions');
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

        return Response::json(['id' => $id], 201);
    }

    private function show(int $id): Response
    {
        $rx = $this->find($id);

        return $rx ? Response::json($rx) : self::error(404, 'no such prescription');
    }

    private function showPage(int $id): Response
    {
        $rx = $this->find($id);

        return $rx
            ? $this->page('prescription', "Prescription $id", ['rx' => $rx, 'medicines' => $this->medicines($rx['lines'])])
            : $this->page('not-found', 'Not found', [], 404);
    }

    /**
     * The details of each line's medicine, read live and not saved. A lookup takes 10 IDs, and each ID is one request.
     *
     * @param list<array<string, string>> $lines
     * @return array<string, Medicine>
     */
    private function medicines(array $lines): array
    {
        $found = [];
        try {
            foreach (array_chunk(array_values(array_unique(array_column($lines, 'uuid'))), 10) as $uuids) {
                foreach ($this->client?->lookupMedicines($uuids)->items ?? [] as $item) {
                    if (!$item->medicine) {
                        continue;
                    }
                    $found[$item->ref] = new Medicine($item->medicine);
                    // Two records were merged: the answer carries the ID to keep. The name stays as the doctor saw it.
                    if ($item->medicine->uuid !== $item->ref) {
                        $this->db->prepare('UPDATE prescription_lines SET oushodh_uuid = ? WHERE oushodh_uuid = ?')
                            ->execute([$item->medicine->uuid, $item->ref]);
                    }
                }
            }
        } catch (OushodhException $e) {
            error_log('Oushodh: no details: ' . $e->getMessage());
        }

        return $found;
    }

    /** @return array{id: int, patient_ref: string, created_at: string, lines: list<array<string, string>>}|null */
    private function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id, patient_ref, created_at FROM prescriptions WHERE id = ?');
        $stmt->execute([$id]);
        $rx = $stmt->fetch();
        if ($rx === false) {
            return null;
        }
        $lines = $this->db->prepare('SELECT oushodh_uuid AS uuid, product_name, dose, directions FROM prescription_lines WHERE prescription_id = ? ORDER BY id');
        $lines->execute([$id]);

        return $rx + ['lines' => $lines->fetchAll()];
    }

    /** @param array<string, mixed> $vars */
    private function page(string $view, string $title, array $vars = [], int $status = 200): Response
    {
        return new Response(View::page($view, $title, $this->client !== null, $vars), $status);
    }

    private static function error(int $status, string $message): Response
    {
        return Response::json(['error' => $message], $status);
    }

    private static function text(mixed $v): bool
    {
        return is_string($v) && trim($v) !== '' && mb_strlen($v) <= self::MAX;
    }
}
