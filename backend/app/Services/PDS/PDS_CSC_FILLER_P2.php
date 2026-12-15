<?php

namespace App\Services\PDS;

trait PDS_CSC_FILLER_P2
{
    // Columns: key => [x, width]
    protected array $p2CseColumns = [
        'career_service'       => [7, 62.3],
        'rating'               => [69.3, 21.8],
        'date_of_examination'  => [91.1, 23.3],
        'place_of_examination' => [114.4, 61.7],
        'license_number'       => [176.1, 18.9],
        'license_validity'     => [195, 13.5],
    ];

    protected array $p2WeColumns = [
        'date_from'             => [6.5, 16.4],
        'date_to'               => [22.9, 16.5],
        'position_title'        => [39.4, 51.7],
        'department_agency'     => [91.1, 53.2],
        'monthly_salary'        => [144.3, 14.3],
        'salary_grade'          => [158.6, 17.5],
        'status_of_appointment' => [176.1, 18.9],
        'is_government_service' => [195, 13.5],
    ];

    protected function renderPage2(array $data): void
    {
        $this->addTemplatePage(2);

        // 7 eligibility rows from y = 48.8, 24 work experience rows from y = 135.1.
        $this->writeRows($data['civil_service_eligibilities'] ?? [], $this->p2CseColumns, 48.8, 7.93, 7);
        $this->writeRows($data['work_experiences'] ?? [], $this->p2WeColumns, 135.1, 7.06, 24);
    }

    // Writes a table: one row per entry. Entries past the last row of the form are not printed.
    protected function writeRows(array $rows, array $columns, float $top, float $rowHeight, int $maxRows): void
    {
        foreach (array_slice(array_values($rows), 0, $maxRows) as $i => $row) {
            foreach ($columns as $key => [$x, $w]) {
                $value = (string) ($row[$key] ?? '');
                if (in_array($key, ['date_from', 'date_to'])) $value = $this->formDate($value);

                // Long text columns read from the left; short values are centred.
                $align = $w > 40 ? 'L' : 'C';
                $this->writeCell($x, $top + $i * $rowHeight, $w, $rowHeight, $value, $align);
            }
        }
    }
}
