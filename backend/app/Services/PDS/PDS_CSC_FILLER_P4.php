<?php

namespace App\Services\PDS;

trait PDS_CSC_FILLER_P4
{
    // Checkboxes: question => [yes x, no x, y]
    protected array $p4Checks = [
        'q34a' => [136.9, 158.4, 14.3],
        'q34b' => [136.9, 158.4, 30.9],
        'q35a' => [136.4, 159, 46.6],
        'q35b' => [136.4, 160, 63.3],
        'q36'  => [136.2, 161.1, 84.5],
        'q37'  => [136, 161.1, 100.7],
        'q38a' => [136.4, 162.8, 114.6],
        'q38b' => [136.9, 163.5, 124.8],
        'q39'  => [136.4, 162.8, 136.9],
        'q40a' => [136.4, 163.4, 164.1],
        'q40b' => [136.4, 163.4, 172.5],
        'q40c' => [136.4, 163.4, 181.7],
    ];

    // Details, printed just above the ruled line: question => [x, line y, width]
    protected array $p4Details = [
        'q34a' => [141, 28.8, 64],
        'q34b' => [141, 43.1, 64],
        'q35a' => [141, 59.3, 64],
        'q35b' => [162, 71.5, 43],
        'q36'  => [141, 97.1, 64],
        'q37'  => [141, 110.7, 64],
        'q38a' => [162, 121.9, 43],
        'q38b' => [162, 132.9, 43],
        'q39'  => [141, 148.2, 64],
        'q40a' => [175, 171.3, 30],
        'q40b' => [175, 180.3, 30],
        'q40c' => [175, 188.2, 30],
    ];

    // References: top of each of the 3 rows, and [x, width] of each column.
    protected array $p4RefRowY = [203.4, 210.9, 218.4];

    protected array $p4RefColumns = [
        'name'    => [8, 75.5],
        'address' => [83.5, 48.6],
        'contact' => [132.1, 25],
    ];

    // Other text: key => [x, y, width, height]
    protected array $p4Cells = [
        'q35b_date_filed'   => [162, 72, 43, 4],
        'q35b_status'       => [162, 76.4, 43, 4],
        'gov_id_type'       => [37.1, 262.2, 38.3, 6.2],
        'gov_id_number'     => [37.1, 268.5, 38.3, 6.5],
        'gov_id_issuance'   => [37.1, 275.1, 38.3, 7],
    ];

    protected function renderPage4(array $data): void
    {
        $this->addTemplatePage(4);

        $ff = $data['pds_final_form'] ?? [];

        foreach ($this->p4Checks as $question => [$yesX, $noX, $y]) {
            $answer = $ff[$question] ?? null;
            if ($answer === null) continue;                 // never answered: leave both empty

            $this->drawCheck($answer ? $yesX : $noX, $y);

            if ($answer) {
                [$x, $lineY, $w] = $this->p4Details[$question];
                $this->writeCell($x, $lineY - 3.6, $w, 3.6, (string) ($ff["{$question}_details"] ?? ''));
            }
        }

        foreach ($this->p4Cells as $key => [$x, $y, $w, $h]) {
            // The two 35b extras only apply to a Yes answer.
            if (str_starts_with($key, 'q35b') && empty($ff['q35b'])) continue;

            $align = $key === 'date_accomplished' ? 'C' : 'L';
            $this->writeCell($x, $y, $w, $h, (string) ($ff[$key] ?? ''), $align);
        }

        foreach ($this->p4RefRowY as $i => $y) {
            $n = $i + 1;

            foreach ($this->p4RefColumns as $key => [$x, $w]) {
                $this->writeCell($x, $y, $w, 7.4, (string) ($ff["ref{$n}_{$key}"] ?? ''));
            }
        }
    }
}
