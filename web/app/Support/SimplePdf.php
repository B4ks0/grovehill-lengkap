<?php

namespace App\Support;

class SimplePdf
{
    public static function make(string $title, array $lines): string
    {
        $wrapped = self::wrapLines([$title, ...$lines]);
        $pages = array_chunk($wrapped, 45);
        $objects = [];

        $objects[] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[] = '';
        $objects[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';

        $pageObjectIds = [];
        foreach ($pages as $index => $pageLines) {
            $pageObjectIds[] = count($objects) + 1;
            $contentObjectId = count($objects) + 2;
            $objects[] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R >> >> /Contents {$contentObjectId} 0 R >>";
            $objects[] = self::contentStream($pageLines, $index + 1, count($pages));
        }

        $kids = collect($pageObjectIds)->map(fn ($id) => "{$id} 0 R")->implode(' ');
        $objects[1] = "<< /Type /Pages /Kids [{$kids}] /Count ".count($pageObjectIds).' >>';

        return self::build($objects);
    }

    private static function wrapLines(array $lines): array
    {
        $wrapped = [];

        foreach ($lines as $line) {
            $line = trim((string) $line);

            if ($line === '') {
                $wrapped[] = '';

                continue;
            }

            $chunks = explode("\n", wordwrap($line, 88, "\n", true));
            foreach ($chunks as $chunk) {
                $wrapped[] = $chunk;
            }
        }

        return $wrapped;
    }

    private static function contentStream(array $lines, int $page, int $totalPages): string
    {
        $commands = ['BT', '/F1 11 Tf', '50 792 Td', '16 TL'];

        foreach ($lines as $index => $line) {
            $fontSize = $index === 0 && $page === 1 ? 17 : 11;
            $commands[] = "/F1 {$fontSize} Tf";
            $commands[] = '('.self::escape($line).') Tj';
            $commands[] = 'T*';

            if ($index === 0 && $page === 1) {
                $commands[] = 'T*';
            }
        }

        $commands[] = '/F1 9 Tf';
        $commands[] = "({$page} / {$totalPages}) Tj";
        $commands[] = 'ET';
        $stream = implode("\n", $commands);

        return '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream";
    }

    private static function escape(string $text): string
    {
        $encoded = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
        $text = $encoded === false ? $text : $encoded;

        return str_replace(['\\', '(', ')'], ['\\\\', '\(', '\)'], $text);
    }

    private static function build(array $objects): string
    {
        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $objectNumber = $index + 1;
            $pdf .= "{$objectNumber} 0 obj\n{$object}\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n";
        $pdf .= "0000000000 65535 f \n";

        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xref}\n%%EOF";

        return $pdf;
    }
}
