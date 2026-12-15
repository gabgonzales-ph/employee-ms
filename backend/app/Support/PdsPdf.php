<?php

namespace App\Support;

use App\Models\PdsRecord;
use setasign\Fpdi\Fpdi;

class PdsPdf
{
    // Concept: Importing pages (FPDI manual, setSourceFile, importPage, useTemplate)
    // Goal: draw each template page, then write text on top
    // Structure: $pdf->useTemplate($pdf->importPage($n));
    // Why: the official layout stays in the template, not in code
    public static function make(PdsRecord $pds, bool $grid = false): string
    {
        $pdf = new Fpdi();
        $pdf->SetAutoPageBreak(false);
        $count = $pdf->setSourceFile(resource_path('pdf/pds_template.pdf'));

        for ($n = 1; $n <= $count; $n++) {
            $page = $pdf->importPage($n);
            $size = $pdf->getTemplateSize($page);
            $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
            $pdf->useTemplate($page);
            $pdf->SetFont('Arial', '', 8);

            if ($grid) {
                self::grid($pdf, $size['width'], $size['height']);
            }

            if ($n === 1) {
                // Placeholder positions in mm: x, y
                self::text($pdf, 45, 50, $pds->surname);
                self::text($pdf, 45, 56, $pds->first_name);
                self::text($pdf, 45, 62, $pds->middle_name);
            }
        }

        return $pdf->Output('S');
    }

    // Concept: Character encoding (PHP manual, mb_convert_encoding)
    // Goal: print names with ñ correctly
    // Why: FPDF's built-in fonts do not read UTF-8
    private static function text(Fpdi $pdf, float $x, float $y, ?string $value): void
    {
        $pdf->SetXY($x, $y);
        $pdf->Cell(0, 4, mb_convert_encoding($value ?? '', 'Windows-1252', 'UTF-8'));
    }

    // A ruler for finding positions: a line every 10 mm
    private static function grid(Fpdi $pdf, float $width, float $height): void
    {
        $pdf->SetDrawColor(255, 0, 0);
        $pdf->SetLineWidth(0.05);

        for ($x = 10; $x < $width; $x += 10) {
            $pdf->Line($x, 0, $x, $height);
            $pdf->Text($x, 4, (string) $x);
        }

        for ($y = 10; $y < $height; $y += 10) {
            $pdf->Line(0, $y, $width, $y);
            $pdf->Text(1, $y, (string) $y);
        }
    }
}