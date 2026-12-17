<?php

namespace App\Services\PositionForm;

use setasign\Fpdi\Fpdi;

// Fills the two blank pages of the Position Description Form (DBM-CSC Form No. 1, Revised Version No. 1, s. 2017).
// The blank template is storage/app/pdf/pdf_template.pdf.
// All positions are in millimetres from the top left corner of the page (215.9 x 355.6 mm).
//
// Text that does not fit its box, even at the smallest font size, is never cut off:
// the box prints "See continuation sheet." and the full text goes on an extra page at the end.
class PositionFormFillerService
{
    protected Fpdi $pdf;
    protected string $font = 'Arial Narrow';

    protected float $fontSize = 8;       // normal size, in points
    protected float $minFontSize = 6;    // smallest size before a continuation sheet is used

    // Text for the continuation sheet: [label, text]
    protected array $overflow = [];

    // Item 4 check boxes: value => [x, y] of the box image on the template.
    protected array $lguTypeBoxes = [
        'Province' => [30.2, 71.9], 'City' => [30.2, 75.4], 'Municipality' => [30.2, 79.0],
    ];
    protected array $lguClassBoxes = [
        '1st' => [92.6, 71.9], '2nd' => [92.6, 75.4], '3rd' => [92.6, 79.0], '4th' => [92.6, 82.5],
        '5th' => [148.8, 71.9], '6th' => [148.8, 75.4], 'Special' => [148.8, 79.0],
    ];

    // Items 17 and 18: field => [occasional x, frequent x, y] of the box images.
    protected array $contactBoxes = [
        'contact_executive'       => [66.1, 92.1, 220.1],
        'contact_supervisors'     => [66.1, 92.1, 224.1],
        'contact_non_supervisors' => [66.1, 92.1, 228.1],
        'contact_staff'           => [66.1, 92.1, 232.1],
        'contact_public'          => [157.3, 182.0, 220.1],
        'contact_agencies'        => [157.3, 182.0, 224.1],
        'work_office'             => [66.1, 92.1, 240.5],
        'work_field'              => [66.1, 92.1, 244.5],
    ];

    // $data is built by PositionFormExportData::make() and is already in Windows-1252.
    // $template and $fontDir can be given for tests; by default they come from Laravel's storage folder.
    public function generate(array $data, ?string $template = null, ?string $fontDir = null): string
    {
        $template ??= storage_path('app/pdf/pdf_template.pdf');
        $fontDir ??= storage_path('app/fonts');
        $fontDir = rtrim($fontDir, '/\\') . DIRECTORY_SEPARATOR;

        $this->overflow = [];
        $this->pdf = new Fpdi();
        $this->pdf->AddFont($this->font, '', 'arialnarrow.json', $fontDir);
        $this->pdf->AddFont($this->font, 'B', 'arialnarrowb.json', $fontDir);
        $this->pdf->SetAutoPageBreak(false);
        $this->pdf->SetMargins(0, 0, 0);

        $this->page1($data, $template);
        $this->page2($data, $template);
        $this->continuationSheet($data);

        return $this->pdf->Output('S');
    }

    // ---------------------------------------------------------------- page 1

    protected function page1(array $d, string $template): void
    {
        $this->addTemplatePage($template, 1);

        // 1 to 3: the title box is on the right of the form heading.
        $this->field('1. Position title', $d['title'], 104.5, 30.4, 92.7, 17.0);
        $this->field('2. Item number', $d['item_number'], 13.3, 51.6, 90.9, 13.9);
        $this->field('3. Salary grade', $d['salary_grade'], 104.5, 51.6, 92.7, 13.9);

        // 4: governmental unit and class
        if (isset($this->lguTypeBoxes[$d['lgu_type']])) {
            $this->tick(...$this->lguTypeBoxes[$d['lgu_type']]);
        }
        if (isset($this->lguClassBoxes[$d['lgu_class']])) {
            $this->tick(...$this->lguClassBoxes[$d['lgu_class']]);
        }

        $this->field('5. Department, corporation or agency', $d['agency'], 13.3, 99.2, 90.9, 13.7);
        $this->field('6. Bureau or office', $d['bureau_office'], 104.5, 99.2, 92.7, 13.7);
        $this->field('7. Department / branch / division', $d['division'], 13.3, 117.2, 90.9, 13.7);
        $this->field('8. Workstation / place of work', $d['workstation'], 104.5, 117.2, 92.7, 13.7);

        $this->field('9. Present appropriation act', $d['present_approp_act'], 13.3, 135.7, 40.5, 13.6);
        $this->field('10. Previous appropriation act', $d['previous_approp_act'], 54.1, 135.7, 50.1, 13.6);
        $this->field('11. Salary authorized', $d['salary_authorized'], 104.5, 135.7, 44.4, 13.6);
        $this->field('12. Other compensation', $d['other_compensation'], 149.2, 135.7, 48.0, 13.6);

        $this->field('13. Immediate supervisor', $d['immediate_supervisor_title'], 13.3, 154.4, 90.9, 13.7);
        $this->field('14. Next higher supervisor', $d['higher_supervisor_title'], 104.5, 154.4, 92.7, 13.7);

        $this->supervised($d['supervised']);

        $this->field('16. Machines, equipment and tools', $d['equipment_used'], 13.3, 199.2, 184.0, 13.7, 'T');

        // 17 and 18: Occasional / Frequent boxes
        foreach ($this->contactBoxes as $key => [$occasionalX, $frequentX, $y]) {
            $value = $d[$key] ?? null;
            if ($value === 'Occasional') $this->tick($occasionalX, $y);
            if ($value === 'Frequent') $this->tick($frequentX, $y);
        }

        // 17b "Others": the text sits on the ruled line. 18 "Other/s": under its label.
        $this->field('17b. Others (please specify)', $d['contact_others_specify'], 149.2, 228.4, 48.0, 4.2, 'C', false);
        $this->field('18. Other working conditions', $d['work_others_specify'], 105.0, 246.0, 92.0, 7.2, 'T', false);

        $this->field('19. Function of the unit or section', $d['unit_function'], 13.3, 257.8, 184.0, 13.5, 'T');
    }

    // Item 15: up to seven rows of "position title | item number". More than seven are listed
    // only by item number and title, as the form says, in one running list.
    protected function supervised(array $rows): void
    {
        $x = 13.3; $y = 181.1; $w = 184.0; $h = 13.6;

        if (! $rows) {
            // Nobody supervised: one N/A under each column heading, not one across the dividing line.
            $this->field('15. Position title', 'N/A', 13.3, $y, 90.9, $h, 'T');
            $this->field('15. Item number', 'N/A', 104.5, $y, 92.7, $h, 'T');
            return;
        }

        if (count($rows) <= 7) {
            $fitted = $this->rows(
                '15. Directly supervised positions',
                array_map(fn ($r) => [$r['title'], $r['item']], $rows),
                [[13.3, 90.9], [104.5, 92.7]],
                $y, $h, ['L', 'L'],
                false,
            );
            if ($fitted) return;
            // Not enough height for that many rows: use the compact list below.
        }

        $list = implode('; ', array_map(fn ($r) => "{$r['item']} - {$r['title']}", $rows));
        $this->field('15. Directly supervised positions', $list, $x, $y, $w, $h, 'T');
    }

    // ---------------------------------------------------------------- page 2

    protected function page2(array $d, string $template): void
    {
        $this->addTemplatePage($template, 2);

        $this->field('20. Job summary', $d['job_summary'], 13.3, 21.8, 184.0, 66.6, 'T');

        $this->field('21a. Education', $d['qs_education'], 13.3, 97.6, 40.5, 29.8, 'T');
        $this->field('21b. Experience', $d['qs_experience'], 54.1, 97.6, 50.1, 29.8, 'T');
        $this->field('21c. Training', $d['qs_training'], 104.5, 97.6, 44.4, 29.8, 'T');
        $this->field('21d. Eligibility', $d['qs_eligibility'], 149.2, 97.6, 48.0, 29.8, 'T');

        $this->rows('21e. Core competencies', $d['core'], [[13.3, 135.6], [149.2, 48.0]], 131.9, 29.8, ['L', 'C']);
        $this->rows('21f. Leadership competencies', $d['leadership'], [[13.3, 135.6], [149.2, 48.0]], 166.5, 29.8, ['L', 'C']);

        // 22: percentage, duty, competency level
        $this->rows(
            '22. Duties and responsibilities',
            $d['duties'],
            [[13.3, 40.5], [54.1, 95.0], [149.2, 48.0]],
            208.9, 21.2, ['C', 'L', 'C'],
        );

        // 23: left blank. The employee and supervisor write their name, date and signature by hand.
    }

    // ---------------------------------------------------------------- drawing helpers

    protected function addTemplatePage(string $template, int $page): void
    {
        $this->pdf->setSourceFile($template);
        $tpl = $this->pdf->importPage($page);
        $size = $this->pdf->getTemplateSize($tpl);
        $this->pdf->AddPage('P', [$size['width'], $size['height']]);
        $this->pdf->useTemplate($tpl, 0, 0, $size['width'], $size['height']);
    }

    // Ticks the check box whose image is at ($x, $y) on the template. The box is drawn
    // about 2.9 mm right and 3.0 mm below the image corner (the image has white padding).
    protected function tick(float $x, float $y): void
    {
        $cx = $x + 2.9;
        $cy = $y + 3.0;
        $this->pdf->SetDrawColor(0, 0, 0);
        $this->pdf->SetLineWidth(0.45);
        $this->pdf->Line($cx - 1.2, $cy + 0.1, $cx - 0.3, $cy + 1.2);
        $this->pdf->Line($cx - 0.3, $cy + 1.2, $cx + 1.4, $cy - 1.3);
    }

    // One text field. $valign is C (centred) or T (top). When $queue is false the text is
    // cut at the smallest size instead of going to the continuation sheet (used for short lines).
    protected function field(
        string $label,
        string $text,
        float $x, float $y, float $w, float $h,
        string $valign = 'C',
        bool $queue = true,
        string $style = '',
    ): void {
        if (trim($text) === '') return;

        if ($this->fit($text, $x, $y, $w, $h, $valign, $style)) return;

        if ($queue) {
            $this->overflow[] = [$label, $text];
            $this->fit('See continuation sheet.', $x, $y, $w, $h, $valign, 'I');
            return;
        }

        $this->fit($text, $x, $y, $w, $h, $valign, $style, true);     // force: shrink to the minimum and cut
    }

    // Tries font sizes from the normal size down to the minimum. Draws and returns true when the text fits.
    protected function fit(string $text, float $x, float $y, float $w, float $h, string $valign, string $style, bool $force = false): bool
    {
        $min = $force ? 4.5 : $this->minFontSize;

        for ($size = $this->fontSize; $size >= $min - 0.001; $size -= 0.5) {
            $this->pdf->SetFont($this->font, $style === 'I' ? '' : $style, $size);
            $lineH = $size * 0.3528 * 1.05;
            $lines = $this->wrap($text, $w - 2);

            if (count($lines) * $lineH <= $h + 0.01 || ($force && $size - 0.5 < $min)) {
                $lines = array_slice($lines, 0, max(1, (int) floor($h / $lineH)));
                $top = $valign === 'C' ? $y + ($h - count($lines) * $lineH) / 2 : $y + 0.6;
                $align = $valign === 'C' ? 'C' : 'L';

                foreach ($lines as $i => $line) {
                    $this->pdf->SetXY($x, $top + $i * $lineH);
                    $this->pdf->Cell($w, $lineH, $line, 0, 0, $align);
                }
                return true;
            }
        }

        return false;
    }

    // A block of rows (duties, competencies, supervised positions). Each row is an array of cells,
    // one per column. $cols = [[x, width], ...]. Same shrink rule; if it does not fit, the whole
    // block goes to the continuation sheet.
    protected function rows(string $label, array $rows, array $cols, float $y, float $h, array $aligns, bool $queue = true): bool
    {
        if (! $rows) {
            // Nothing to list: one N/A in the first column.
            $this->fit('N/A', $cols[0][0], $y, $cols[0][1], $h, 'T', '');
            return true;
        }

        for ($size = $this->fontSize; $size >= $this->minFontSize - 0.001; $size -= 0.5) {
            $this->pdf->SetFont($this->font, '', $size);
            $lineH = $size * 0.3528 * 1.05;

            $wrapped = [];
            $total = 0;
            foreach ($rows as $row) {
                $cells = [];
                $lines = 1;
                foreach (array_values($row) as $i => $cell) {
                    $cells[$i] = $this->wrap((string) $cell, $cols[$i][1] - 2);
                    $lines = max($lines, count($cells[$i]));
                }
                $wrapped[] = [$cells, $lines];
                $total += $lines * $lineH + 0.4;                  // 0.4 mm between rows
            }

            if ($total > $h + 0.01) continue;

            $top = $y + 0.6;
            foreach ($wrapped as [$cells, $lines]) {
                foreach ($cells as $i => $cellLines) {
                    foreach ($cellLines as $n => $line) {
                        $this->pdf->SetXY($cols[$i][0], $top + $n * $lineH);
                        $this->pdf->Cell($cols[$i][1], $lineH, $line, 0, 0, $aligns[$i]);
                    }
                }
                $top += $lines * $lineH + 0.4;
            }
            return true;
        }

        if (! $queue) return false;

        // Too much for the box: print the whole block on the continuation sheet.
        $text = implode("\n", array_map(fn ($r) => implode('  |  ', array_values($r)), $rows));
        $this->overflow[] = [$label, $text];
        $this->fit('See continuation sheet.', $cols[0][0], $y, $cols[0][1] + ($cols[1][1] ?? 0), $h, 'T', 'I');

        return true;
    }

    // Wraps text to a width. A newline in the text starts a new line; a word wider than the line is broken.
    protected function wrap(string $text, float $width): array
    {
        $out = [];

        foreach (preg_split('/\r\n|\r|\n/', trim($text)) as $paragraph) {
            $line = '';

            foreach (preg_split('/\s+/', trim($paragraph)) as $word) {
                $try = $line === '' ? $word : "$line $word";

                if ($this->pdf->GetStringWidth($try) <= $width) {
                    $line = $try;
                    continue;
                }

                if ($line !== '') $out[] = $line;

                while (strlen($word) > 1 && $this->pdf->GetStringWidth($word) > $width) {
                    $cut = strlen($word) - 1;
                    while ($cut > 1 && $this->pdf->GetStringWidth(substr($word, 0, $cut)) > $width) $cut--;
                    $out[] = substr($word, 0, $cut);
                    $word = substr($word, $cut);
                }

                $line = $word;
            }

            $out[] = $line;
        }

        return $out;
    }

    // ---------------------------------------------------------------- continuation sheet

    // Extra page(s) with the full text of anything that did not fit its box. Added only when needed.
    protected function continuationSheet(array $d): void
    {
        if (! $this->overflow) return;

        $this->pdf->SetAutoPageBreak(true, 15);
        $this->pdf->SetMargins(15, 15, 15);
        $this->pdf->AddPage('P', [215.9, 355.6]);

        $this->pdf->SetFont($this->font, 'B', 11);
        $this->pdf->Cell(0, 6, 'POSITION DESCRIPTION FORM - CONTINUATION SHEET', 0, 1, 'C');
        $this->pdf->SetFont($this->font, '', 9);
        $this->pdf->Cell(0, 5, "{$d['title']} (Item No. {$d['item_number']})", 0, 1, 'C');
        $this->pdf->Ln(4);

        foreach ($this->overflow as [$label, $text]) {
            $this->pdf->SetFont($this->font, 'B', 9);
            $this->pdf->Cell(0, 5, $label, 0, 1);
            $this->pdf->SetFont($this->font, '', 9);
            $this->pdf->MultiCell(0, 4.2, $text);
            $this->pdf->Ln(3);
        }
    }
}
