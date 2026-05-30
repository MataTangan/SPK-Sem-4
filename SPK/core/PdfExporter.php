<?php

declare(strict_types=1);

final class PdfExporter
{
    private array $pages = [''];
    private int $pageIndex = 0;
    private float $y = 800;

    public static function downloadRanking(string $title, array $rows, string $filename): never
    {
        $pdf = new self();
        $pdf->line($title, 16);
        $pdf->line('Sistem Pendukung Keputusan Pemilihan Laptop', 11);
        $pdf->line('Dicetak: ' . date('d-m-Y H:i'), 9);
        $pdf->space(10);
        $pdf->line(str_pad('Rank', 6) . str_pad('Brand', 14) . str_pad('Model', 58) . str_pad('SAW', 12) . 'TOPSIS', 9);
        $pdf->line(str_repeat('-', 105), 9);

        foreach ($rows as $row) {
            $alt = $row['alternative'];
            $sawText = array_key_exists('saw_score', $row) && $row['saw_score'] !== null
                ? number_format((float) $row['saw_score'], 5, '.', '')
                : '-';
            $topsisText = array_key_exists('topsis_score', $row) && $row['topsis_score'] !== null
                ? number_format((float) $row['topsis_score'], 5, '.', '')
                : '-';
            $line = str_pad((string) ($row['rank'] ?? '-'), 6)
                . str_pad(self::clip((string) $alt['brand'], 12), 14)
                . str_pad(self::clip((string) $alt['model'], 56), 58)
                . str_pad($sawText, 12)
                . $topsisText;

            $pdf->line($line, 8);
        }

        $content = $pdf->render();

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($content));
        echo $content;
        exit;
    }

    private function line(string $text, int $size = 10, int $left = 50): void
    {
        foreach ($this->wrap($text, $size) as $part) {
            if ($this->y < 45) {
                $this->newPage();
            }

            $safe = self::escapePdf(self::ascii($part));
            $this->pages[$this->pageIndex] .= "BT /F1 {$size} Tf {$left} {$this->y} Td ({$safe}) Tj ET\n";
            $this->y -= $size + 5;
        }
    }

    private function space(int $height): void
    {
        $this->y -= $height;
    }

    private function newPage(): void
    {
        $this->pages[] = '';
        $this->pageIndex++;
        $this->y = 800;
    }

    private function wrap(string $text, int $size): array
    {
        $limit = $size >= 12 ? 72 : 108;
        $lines = [];

        foreach (explode("\n", $text) as $line) {
            $line = trim($line);
            if ($line === '') {
                $lines[] = '';
                continue;
            }

            while (strlen($line) > $limit) {
                $cut = strrpos(substr($line, 0, $limit), ' ');
                $cut = $cut === false ? $limit : $cut;
                $lines[] = substr($line, 0, $cut);
                $line = trim(substr($line, $cut));
            }
            $lines[] = $line;
        }

        return $lines;
    }

    private function render(): string
    {
        $objects = [];
        $pageRefs = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';

        foreach ($this->pages as $index => $stream) {
            $pageId = 4 + ($index * 2);
            $contentId = $pageId + 1;
            $pageRefs[] = $pageId . ' 0 R';
            $objects[$pageId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R >> >> /Contents {$contentId} 0 R >>";
            $objects[$contentId] = "<< /Length " . strlen($stream) . " >>\nstream\n{$stream}endstream";
        }

        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $pageRefs) . '] /Count ' . count($this->pages) . ' >>';
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefPosition = strlen($pdf);
        $pdf .= "xref\n0 " . (max(array_keys($objects)) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";

        for ($i = 1; $i <= max(array_keys($objects)); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i] ?? 0);
        }

        $pdf .= "trailer\n<< /Size " . (max(array_keys($objects)) + 1) . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xrefPosition}\n%%EOF";

        return $pdf;
    }

    private static function escapePdf(string $text): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }

    private static function ascii(string $text): string
    {
        $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        $text = $converted !== false ? $converted : $text;

        return preg_replace('/[^\x20-\x7E]/', ' ', $text) ?? '';
    }

    private static function clip(string $text, int $length): string
    {
        $text = self::ascii($text);
        if (strlen($text) <= $length) {
            return $text;
        }

        return substr($text, 0, max(0, $length - 3)) . '...';
    }
}
