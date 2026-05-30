<?php

declare(strict_types=1);

require_once __DIR__ . '/core/init.php';
require_once __DIR__ . '/core/DecisionMethods.php';
require_once __DIR__ . '/core/PdfExporter.php';

if (!$pdo) {
    http_response_code(500);
    echo 'Database belum terhubung.';
    exit;
}

$method = strtolower((string) ($_GET['method'] ?? 'compare'));
$alternatives = DecisionMethods::fetchAlternatives($pdo);
$criteria = getCriteria($pdo);

if (!$alternatives || !$criteria) {
    http_response_code(422);
    echo 'Data laptop atau kriteria belum tersedia.';
    exit;
}

$saw = DecisionMethods::calculateSAW($alternatives, $criteria);
$topsis = DecisionMethods::calculateTOPSIS($alternatives, $criteria);

if ($method === 'saw') {
    $rows = array_map(static function (array $row): array {
        $row['saw_score'] = $row['score'];
        return $row;
    }, array_slice($saw['rows'], 0, 50));
    PdfExporter::downloadRanking('Ranking Laptop Metode SAW', $rows, 'ranking_saw.pdf');
}

if ($method === 'topsis') {
    $rows = array_map(static function (array $row): array {
        $row['topsis_score'] = $row['score'];
        return $row;
    }, array_slice($topsis['rows'], 0, 50));
    PdfExporter::downloadRanking('Ranking Laptop Metode TOPSIS', $rows, 'ranking_topsis.pdf');
}

$comparison = array_slice(DecisionMethods::compare($saw['rows'], $topsis['rows']), 0, 50);
PdfExporter::downloadRanking('Perbandingan Ranking Laptop SAW vs TOPSIS', $comparison, 'ranking_saw_topsis.pdf');
