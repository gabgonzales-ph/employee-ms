<?php

namespace App\Services\PDS;

use setasign\Fpdi\Fpdi;

// Fills the four blank pages of CS Form No. 212 (Revised 2026).
// All positions are in millimetres, measured from the top left corner of the page.
// A "cell" is the space between two ruled lines of the form: text is fitted and centred inside it.
class PDSFillerService
{
    use PDS_CSC_FILLER_P1;
    use PDS_CSC_FILLER_P2;
    use PDS_CSC_FILLER_P3;
    use PDS_CSC_FILLER_P4;

    protected Fpdi $pdf;
    protected string $font = 'Arial Narrow';

    // Font sizes in points: the normal size, and the smallest allowed when text must shrink.
    protected float $fontSize = 8;
    protected float $minFontSize = 4.5;

    public function generate(array $data): string
    {
        $this->pdf = new Fpdi();

        // AddFont() takes the font folder as its 4th argument.
        $fontDir = storage_path('app/fonts') . DIRECTORY_SEPARATOR;
        $this->pdf->AddFont($this->font, '', 'arialnarrow.json', $fontDir);
        $this->pdf->AddFont($this->font, 'B', 'arialnarrowb.json', $fontDir);

        $this->pdf->SetAutoPageBreak(false);
        $this->pdf->SetMargins(0, 0, 0);

        $this->renderPage1($data);
        $this->renderPage2($data);
        $this->renderPage3($data);
        $this->renderPage4($data);

        return $this->pdf->Output('S');
    }

    // Adds one page and draws the blank form on it.
    protected function addTemplatePage(int $number): void
    {
        $this->pdf->setSourceFile(storage_path("app/pdf/pds_page_{$number}.pdf"));
        $template = $this->pdf->importPage(1);
        $size = $this->pdf->getTemplateSize($template);
        $this->pdf->AddPage('P', [$size['width'], $size['height']]);
        $this->pdf->useTemplate($template, 0, 0, $size['width'], $size['height']);
    }

    // Writes text inside a cell: wraps it, shrinks the font until it fits, and centres it vertically.
    // Text that still does not fit at the smallest size is cut off.
    protected function writeCell(
        float $x,
        float $y,
        float $w,
        float $h,
        string $text,
        string $align = 'L',
        string $style = 'B',
        string $link = ''
    ): void {
        if ($text === '') return;

        for ($size = $this->fontSize; ; $size -= 0.5) {
            $this->pdf->SetFont($this->font, $style, $size);
            $lineHeight = $size * 0.3528 * 1.05;          // points to mm, plus a little spacing
            $lines = $this->wrap($text, $w - 2);          // 1 mm padding on each side
            // Keep shrinking while a single word (such as a date) would have to be broken.
            $wordsFit = true;
            foreach (preg_split('/\s+/', trim($text)) as $word) {
                if ($this->pdf->GetStringWidth($word) > $w - 2) $wordsFit = false;
            }

            if (($wordsFit && count($lines) * $lineHeight <= $h) || $size <= $this->minFontSize) break;
        }

        $lines = array_slice($lines, 0, max(1, (int) floor($h / $lineHeight)));
        $top = $y + ($h - count($lines) * $lineHeight) / 2;

        foreach ($lines as $i => $line) {
            $this->pdf->SetXY($x, $top + $i * $lineHeight);
            $this->pdf->Cell($w, $lineHeight, $line, 0, 0, $align, false, $link);
        }
    }

    // Splits text into lines no wider than $width, breaking long words when needed.
    private function wrap(string $text, float $width): array
    {
        $lines = [];
        $line = '';

        foreach (preg_split('/\s+/', trim($text)) as $word) {
            $try = $line === '' ? $word : "$line $word";

            if ($this->pdf->GetStringWidth($try) <= $width) {
                $line = $try;
                continue;
            }

            if ($line !== '') $lines[] = $line;

            while (strlen($word) > 1 && $this->pdf->GetStringWidth($word) > $width) {
                $cut = strlen($word) - 1;
                while ($cut > 1 && $this->pdf->GetStringWidth(substr($word, 0, $cut)) > $width) $cut--;
                $lines[] = substr($word, 0, $cut);
                $word = substr($word, $cut);
            }

            $line = $word;
        }

        $lines[] = $line;

        return $lines;
    }

    // Draws a tick inside a checkbox. ($x, $y) is the top left corner of the printed box.
    protected function drawCheck(float $x, float $y): void
    {
        $this->pdf->SetDrawColor(0, 0, 0);
        $this->pdf->SetLineWidth(0.4);
        $this->pdf->Line($x + 0.5, $y + 1.5, $x + 1.2, $y + 2.3);
        $this->pdf->Line($x + 1.2, $y + 2.3, $x + 2.6, $y + 0.6);
    }
}
