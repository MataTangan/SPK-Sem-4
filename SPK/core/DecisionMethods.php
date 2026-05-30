<?php

declare(strict_types=1);

final class DecisionMethods
{
    public static function fetchAlternatives(PDO $pdo): array
    {
        return $pdo->query('SELECT * FROM laptops ORDER BY id ASC')->fetchAll();
    }

    public static function prepareCriteria(array $criteria): array
    {
        $totalWeight = array_sum(array_map(static fn (array $item): float => (float) $item['weight'], $criteria));
        $count = count($criteria);

        return array_map(static function (array $item) use ($totalWeight, $count): array {
            $item['normalized_weight'] = $totalWeight > 0
                ? (float) $item['weight'] / $totalWeight
                : ($count > 0 ? 1 / $count : 0);

            return $item;
        }, $criteria);
    }

    public static function calculateSAW(array $alternatives, array $criteria): array
    {
        $criteria = self::prepareCriteria($criteria);
        $bounds = self::bounds($alternatives, $criteria);
        $rows = [];

        foreach ($alternatives as $alternative) {
            $normalized = [];
            $weighted = [];
            $score = 0.0;

            foreach ($criteria as $criterion) {
                $field = $criterion['field_key'];
                $value = self::number($alternative[$field] ?? 0);
                $criterionId = (int) $criterion['id'];

                if ($criterion['attribute'] === 'cost') {
                    $rij = $value > 0 ? $bounds[$criterionId]['min'] / $value : 0.0;
                } else {
                    $max = $bounds[$criterionId]['max'];
                    $rij = $max > 0 ? $value / $max : 0.0;
                }

                $weightedValue = $rij * (float) $criterion['normalized_weight'];
                $normalized[$criterionId] = $rij;
                $weighted[$criterionId] = $weightedValue;
                $score += $weightedValue;
            }

            $rows[] = [
                'alternative' => $alternative,
                'normalized' => $normalized,
                'weighted' => $weighted,
                'score' => $score,
            ];
        }

        self::rankRows($rows, 'score');

        return [
            'criteria' => $criteria,
            'bounds' => $bounds,
            'rows' => $rows,
        ];
    }

    public static function calculateTOPSIS(array $alternatives, array $criteria): array
    {
        $criteria = self::prepareCriteria($criteria);
        $denominators = self::denominators($alternatives, $criteria);
        $weightedRows = [];

        foreach ($alternatives as $alternative) {
            $normalized = [];
            $weighted = [];

            foreach ($criteria as $criterion) {
                $criterionId = (int) $criterion['id'];
                $field = $criterion['field_key'];
                $value = self::number($alternative[$field] ?? 0);
                $rij = $denominators[$criterionId] > 0 ? $value / $denominators[$criterionId] : 0.0;

                $normalized[$criterionId] = $rij;
                $weighted[$criterionId] = $rij * (float) $criterion['normalized_weight'];
            }

            $weightedRows[] = [
                'alternative' => $alternative,
                'normalized' => $normalized,
                'weighted' => $weighted,
            ];
        }

        $ideal = self::idealSolutions($weightedRows, $criteria);
        $rows = [];

        foreach ($weightedRows as $row) {
            $distancePositive = 0.0;
            $distanceNegative = 0.0;

            foreach ($criteria as $criterion) {
                $criterionId = (int) $criterion['id'];
                $value = $row['weighted'][$criterionId] ?? 0.0;
                $distancePositive += ($value - $ideal['positive'][$criterionId]) ** 2;
                $distanceNegative += ($value - $ideal['negative'][$criterionId]) ** 2;
            }

            $distancePositive = sqrt($distancePositive);
            $distanceNegative = sqrt($distanceNegative);
            $preference = ($distancePositive + $distanceNegative) > 0
                ? $distanceNegative / ($distancePositive + $distanceNegative)
                : 0.0;

            $rows[] = [
                'alternative' => $row['alternative'],
                'normalized' => $row['normalized'],
                'weighted' => $row['weighted'],
                'distance_positive' => $distancePositive,
                'distance_negative' => $distanceNegative,
                'score' => $preference,
            ];
        }

        self::rankRows($rows, 'score');

        return [
            'criteria' => $criteria,
            'denominators' => $denominators,
            'ideal' => $ideal,
            'rows' => $rows,
        ];
    }

    public static function compare(array $sawRows, array $topsisRows): array
    {
        $topsisById = [];
        foreach ($topsisRows as $row) {
            $topsisById[(int) $row['alternative']['id']] = $row;
        }

        $comparison = [];
        foreach ($sawRows as $sawRow) {
            $id = (int) $sawRow['alternative']['id'];
            $topsisRow = $topsisById[$id] ?? null;

            $comparison[] = [
                'alternative' => $sawRow['alternative'],
                'saw_rank' => $sawRow['rank'],
                'saw_score' => $sawRow['score'],
                'topsis_rank' => $topsisRow['rank'] ?? null,
                'topsis_score' => $topsisRow['score'] ?? null,
                'rank_gap' => $topsisRow ? abs((int) $sawRow['rank'] - (int) $topsisRow['rank']) : null,
                'average_rank' => $topsisRow ? (((int) $sawRow['rank'] + (int) $topsisRow['rank']) / 2) : null,
            ];
        }

        usort($comparison, static function (array $a, array $b): int {
            return ($a['average_rank'] <=> $b['average_rank'])
                ?: ($a['saw_rank'] <=> $b['saw_rank']);
        });

        foreach ($comparison as $index => &$row) {
            $row['rank'] = $index + 1;
        }
        unset($row);

        return $comparison;
    }

    private static function bounds(array $alternatives, array $criteria): array
    {
        $bounds = [];

        foreach ($criteria as $criterion) {
            $criterionId = (int) $criterion['id'];
            $values = array_map(
                static fn (array $alternative): float => self::number($alternative[$criterion['field_key']] ?? 0),
                $alternatives
            );

            $bounds[$criterionId] = [
                'min' => count($values) > 0 ? min($values) : 0,
                'max' => count($values) > 0 ? max($values) : 0,
            ];
        }

        return $bounds;
    }

    private static function denominators(array $alternatives, array $criteria): array
    {
        $denominators = [];

        foreach ($criteria as $criterion) {
            $criterionId = (int) $criterion['id'];
            $sumSquares = 0.0;

            foreach ($alternatives as $alternative) {
                $sumSquares += self::number($alternative[$criterion['field_key']] ?? 0) ** 2;
            }

            $denominators[$criterionId] = sqrt($sumSquares);
        }

        return $denominators;
    }

    private static function idealSolutions(array $weightedRows, array $criteria): array
    {
        $positive = [];
        $negative = [];

        foreach ($criteria as $criterion) {
            $criterionId = (int) $criterion['id'];
            $values = array_map(
                static fn (array $row): float => (float) ($row['weighted'][$criterionId] ?? 0),
                $weightedRows
            );

            if (count($values) === 0) {
                $positive[$criterionId] = 0.0;
                $negative[$criterionId] = 0.0;
                continue;
            }

            if ($criterion['attribute'] === 'cost') {
                $positive[$criterionId] = min($values);
                $negative[$criterionId] = max($values);
            } else {
                $positive[$criterionId] = max($values);
                $negative[$criterionId] = min($values);
            }
        }

        return ['positive' => $positive, 'negative' => $negative];
    }

    private static function rankRows(array &$rows, string $scoreKey): void
    {
        usort($rows, static fn (array $a, array $b): int => $b[$scoreKey] <=> $a[$scoreKey]);

        foreach ($rows as $index => &$row) {
            $row['rank'] = $index + 1;
        }
        unset($row);
    }

    private static function number(mixed $value): float
    {
        return max(0.0, (float) $value);
    }
}
