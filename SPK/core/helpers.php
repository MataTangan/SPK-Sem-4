<?php

declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function renderFlash(): void
{
    if (empty($_SESSION['flash'])) {
        return;
    }

    foreach ($_SESSION['flash'] as $flash) {
        $type = e($flash['type']);
        $message = e($flash['message']);
        echo <<<HTML
        <div class="alert alert-{$type} alert-dismissible fade show glass-alert" role="alert">
            {$message}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        HTML;
    }

    unset($_SESSION['flash']);
}

function appUrl(string $path = ''): string
{
    return $path;
}

function formatMoney(mixed $value): string
{
    return 'Rp ' . number_format((float) $value, 0, ',', '.');
}

function formatScore(mixed $value, int $decimals = 5): string
{
    return number_format((float) $value, $decimals, ',', '.');
}

function criteriaFields(): array
{
    return [
        'harga' => 'Harga',
        'rating' => 'Rating',
        'ram_gb' => 'RAM (GB)',
        'storage_gb' => 'Storage (GB)',
        'cpu_cores' => 'Jumlah Core CPU',
        'gpu_type' => 'GPU Type',
    ];
}

function attributeOptions(): array
{
    return [
        'benefit' => 'Benefit',
        'cost' => 'Cost',
    ];
}

function getCriteria(PDO $pdo, bool $onlyActive = true): array
{
    $sql = 'SELECT * FROM criteria';
    if ($onlyActive) {
        $sql .= ' WHERE is_active = 1';
    }
    $sql .= ' ORDER BY sort_order ASC, id ASC';

    return $pdo->query($sql)->fetchAll();
}

function getLaptopCount(PDO $pdo): int
{
    return (int) $pdo->query('SELECT COUNT(*) FROM laptops')->fetchColumn();
}

function getAverageStats(PDO $pdo): array
{
    $sql = 'SELECT 
                COALESCE(AVG(harga), 0) AS avg_harga,
                COALESCE(AVG(rating), 0) AS avg_rating,
                COALESCE(AVG(ram_gb), 0) AS avg_ram,
                COALESCE(AVG(storage_gb), 0) AS avg_storage
            FROM laptops';

    return $pdo->query($sql)->fetch() ?: [
        'avg_harga' => 0,
        'avg_rating' => 0,
        'avg_ram' => 0,
        'avg_storage' => 0,
    ];
}

function importLaptopCsv(PDO $pdo, string $csvPath, bool $truncate = false): array
{
    if (!is_readable($csvPath)) {
        throw new RuntimeException('File CSV tidak dapat dibaca.');
    }

    $handle = fopen($csvPath, 'rb');
    if ($handle === false) {
        throw new RuntimeException('File CSV gagal dibuka.');
    }

    $header = fgetcsv($handle, null, ',', '"', '\\');
    $expected = ['Brand', 'Model', 'C1_Harga', 'C2_Rating', 'C3_RAM_GB', 'C4_Storage_GB', 'C5_NumCores', 'C6_GPU_Type'];

    if ($header === false || array_map('trim', $header) !== $expected) {
        fclose($handle);
        throw new RuntimeException('Format header CSV tidak sesuai dataset laptop.');
    }

    try {
        if ($truncate) {
            $pdo->exec('TRUNCATE TABLE laptops');
        }

        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            'INSERT INTO laptops (brand, model, harga, rating, ram_gb, storage_gb, cpu_cores, gpu_type)
             VALUES (:brand, :model, :harga, :rating, :ram_gb, :storage_gb, :cpu_cores, :gpu_type)'
        );

        $inserted = 0;
        $skipped = 0;

        while (($row = fgetcsv($handle, null, ',', '"', '\\')) !== false) {
            if (count($row) < 8 || trim((string) $row[1]) === '') {
                $skipped++;
                continue;
            }

            $stmt->execute([
                'brand' => trim((string) $row[0]),
                'model' => trim((string) $row[1]),
                'harga' => max(0, (float) $row[2]),
                'rating' => max(0, (float) $row[3]),
                'ram_gb' => max(0, (int) $row[4]),
                'storage_gb' => max(0, (int) $row[5]),
                'cpu_cores' => max(0, (int) $row[6]),
                'gpu_type' => max(0, (int) $row[7]),
            ]);
            $inserted++;
        }

        $pdo->commit();
        fclose($handle);

        return ['inserted' => $inserted, 'skipped' => $skipped];
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        fclose($handle);
        throw $exception;
    }
}

function validateLaptopPayload(array $data): array
{
    $errors = [];
    $payload = [
        'brand' => trim((string) ($data['brand'] ?? '')),
        'model' => trim((string) ($data['model'] ?? '')),
        'harga' => (float) ($data['harga'] ?? 0),
        'rating' => (float) ($data['rating'] ?? 0),
        'ram_gb' => (int) ($data['ram_gb'] ?? 0),
        'storage_gb' => (int) ($data['storage_gb'] ?? 0),
        'cpu_cores' => (int) ($data['cpu_cores'] ?? 0),
        'gpu_type' => (int) ($data['gpu_type'] ?? 0),
    ];

    if ($payload['brand'] === '') {
        $errors[] = 'Brand wajib diisi.';
    }
    if ($payload['model'] === '') {
        $errors[] = 'Model wajib diisi.';
    }
    if ($payload['harga'] <= 0) {
        $errors[] = 'Harga harus lebih dari 0.';
    }
    if ($payload['rating'] < 0 || $payload['rating'] > 100) {
        $errors[] = 'Rating harus berada pada rentang 0 sampai 100.';
    }
    foreach (['ram_gb' => 'RAM', 'storage_gb' => 'Storage', 'cpu_cores' => 'Core CPU', 'gpu_type' => 'GPU Type'] as $field => $label) {
        if ($payload[$field] <= 0) {
            $errors[] = $label . ' harus lebih dari 0.';
        }
    }

    return [$payload, $errors];
}

function validateCriteriaPayload(array $data): array
{
    $fields = criteriaFields();
    $attributes = attributeOptions();
    $errors = [];
    $payload = [
        'code' => strtoupper(trim((string) ($data['code'] ?? ''))),
        'name' => trim((string) ($data['name'] ?? '')),
        'field_key' => trim((string) ($data['field_key'] ?? '')),
        'attribute' => trim((string) ($data['attribute'] ?? 'benefit')),
        'weight' => (float) ($data['weight'] ?? 0),
        'sort_order' => (int) ($data['sort_order'] ?? 0),
        'is_active' => isset($data['is_active']) ? 1 : 0,
    ];

    if ($payload['code'] === '') {
        $errors[] = 'Kode kriteria wajib diisi.';
    }
    if ($payload['name'] === '') {
        $errors[] = 'Nama kriteria wajib diisi.';
    }
    if (!array_key_exists($payload['field_key'], $fields)) {
        $errors[] = 'Field data laptop tidak valid.';
    }
    if (!array_key_exists($payload['attribute'], $attributes)) {
        $errors[] = 'Atribut kriteria tidak valid.';
    }
    if ($payload['weight'] < 0) {
        $errors[] = 'Bobot tidak boleh negatif.';
    }

    return [$payload, $errors];
}

function renderPagination(int $total, int $perPage, int $currentPage, array $query = []): string
{
    $pages = (int) ceil(max(1, $total) / $perPage);
    if ($pages <= 1) {
        return '';
    }

    $html = '<nav aria-label="Pagination"><ul class="pagination pagination-sm mb-0">';
    $start = max(1, $currentPage - 2);
    $end = min($pages, $currentPage + 2);

    for ($page = $start; $page <= $end; $page++) {
        $query['page'] = $page;
        $active = $page === $currentPage ? ' active' : '';
        $url = '?' . http_build_query($query);
        $html .= '<li class="page-item' . $active . '"><a class="page-link" href="' . e($url) . '">' . $page . '</a></li>';
    }

    $html .= '</ul></nav>';

    return $html;
}

function truncateText(string $text, int $length = 80): string
{
    if (mb_strlen($text) <= $length) {
        return $text;
    }

    return mb_substr($text, 0, $length - 3) . '...';
}

function topBrands(PDO $pdo, int $limit = 6): array
{
    $stmt = $pdo->prepare('SELECT brand, COUNT(*) AS total FROM laptops GROUP BY brand ORDER BY total DESC, brand ASC LIMIT :limit');
    $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}
