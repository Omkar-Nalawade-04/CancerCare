<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Pure-PHP PDF 1.4 Generator for Branded CancerCare AI Reports & Prescriptions.
 * Produces valid, downloadable multi-line PDF documents with zero external dependencies.
 */
class PDFReportGenerator
{
    public static function generate(string $docTitle, string $docRef, string $patientRef, string $date, string $author, string $category, array $sections, string $disclaimer = ''): string
    {
        $lines = [];
        $lines[] = ['font' => 'F2', 'size' => 16, 'color' => '0.09 0.23 0.34', 'text' => 'CancerCare AI — ' . $docTitle];
        $lines[] = ['font' => 'F1', 'size' => 9,  'color' => '0.44 0.50 0.59', 'text' => 'Intelligent Multi-Cancer Assessment & Healthcare Management System'];
        $lines[] = ['font' => 'F1', 'size' => 9,  'color' => '0.13 0.65 0.60', 'text' => str_repeat('-', 92)];
        $lines[] = ['font' => 'F2', 'size' => 10, 'color' => '0.14 0.22 0.27', 'text' => "Document Ref: $docRef   |   Date: $date"];
        $lines[] = ['font' => 'F1', 'size' => 10, 'color' => '0.14 0.22 0.27', 'text' => "Patient: $patientRef   |   Category: $category"];
        $lines[] = ['font' => 'F1', 'size' => 10, 'color' => '0.14 0.22 0.27', 'text' => "Issued / Authorized By: $author"];
        $lines[] = ['font' => 'F1', 'size' => 9,  'color' => '0.44 0.50 0.59', 'text' => str_repeat('-', 92)];
        $lines[] = ['font' => 'F1', 'size' => 10, 'color' => '0 0 0', 'text' => ''];

        foreach ($sections as $heading => $body) {
            $lines[] = ['font' => 'F2', 'size' => 11, 'color' => '0.09 0.23 0.34', 'text' => (string) $heading];
            $wrapped = wordwrap((string) $body, 88, "\n", true);
            foreach (explode("\n", $wrapped) as $lineText) {
                $lines[] = ['font' => 'F1', 'size' => 10, 'color' => '0.14 0.22 0.27', 'text' => $lineText];
            }
            $lines[] = ['font' => 'F1', 'size' => 9, 'color' => '0 0 0', 'text' => ''];
        }

        if ($disclaimer !== '') {
            $lines[] = ['font' => 'F1', 'size' => 8, 'color' => '0.44 0.50 0.59', 'text' => str_repeat('-', 92)];
            $wrappedDisc = wordwrap('IMPORTANT DISCLAIMER: ' . $disclaimer, 96, "\n", true);
            foreach (explode("\n", $wrappedDisc) as $dLine) {
                $lines[] = ['font' => 'F1', 'size' => 8, 'color' => '0.60 0.20 0.20', 'text' => $dLine];
            }
        }

        // Build PDF content stream
        $stream = "BT\n";
        $y = 760;
        foreach ($lines as $item) {
            if ($y < 50) {
                break;
            }
            $escaped = self::escapePdfText($item['text']);
            $stream .= sprintf("%s rg\n/%s %d Tf\n1 0 0 1 50 %d Tm\n(%s) Tj\n", $item['color'], $item['font'], $item['size'], $y, $escaped);
            $y -= ($item['size'] + 5);
        }
        $stream .= "ET\n";

        $objects = [];
        $objects[] = "1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n";
        $objects[] = "2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj\n";
        $objects[] = "3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R /F2 6 0 R >> >> >> endobj\n";
        $objects[] = "4 0 obj << /Length " . strlen($stream) . " >> stream\n" . $stream . "endstream\nendobj\n";
        $objects[] = "5 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj\n";
        $objects[] = "6 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >> endobj\n";

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $obj) {
            $offsets[] = strlen($pdf);
            $pdf .= $obj;
        }
        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer << /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n$xrefOffset\n%%EOF\n";

        return $pdf;
    }

    private static function escapePdfText(string $text): string
    {
        $clean = preg_replace('/[^\x20-\x7E]/', ' ', $text) ?? '';
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $clean);
    }
}

