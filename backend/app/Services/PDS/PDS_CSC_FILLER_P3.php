<?php

namespace App\Services\PDS;

trait PDS_CSC_FILLER_P3
{
    // Columns: key => [x, width]
    protected array $p3LdColumns = [
        'title'        => [4.6, 89.9],
        'date_from'    => [94.5, 15.9],
        'date_to'      => [110.4, 15.8],
        'hours'        => [126.2, 15.8],
        'ld_type'      => [142, 17.4],
        'conducted_by' => [159.4, 52.1],
    ];

    protected array $p3VwColumns = [
        'org_name_address' => [4.6, 89.9],
        'date_from'        => [94.5, 15.9],
        'date_to'          => [110.4, 15.8],
        'hours'            => [126.2, 15.8],
        'position'         => [142, 69.5],
    ];

    protected array $p3OtherColumns = [
        'special_skills'            => [4.6, 52.9],
        'non_academic_distinctions' => [57.5, 101.9],
        'organization_memberships'  => [159.4, 52.1],
    ];

    protected function renderPage3(array $data): void
    {
        $this->addTemplatePage(3);

        // Revised 2026 form: Learning and Development is on top, Voluntary Work below it.
        $this->writeRows($data['learning_developments'] ?? [], $this->p3LdColumns, 29.1, 6.6, 17);
        $this->writeRows($data['voluntary_works'] ?? [], $this->p3VwColumns, 170.9, 6.6, 9);

        // Other information: three separate lists, 7 rows each.
        foreach ($this->p3OtherColumns as $key => [$x, $w]) {
            $items = array_slice(array_values($data['other_information'][$key] ?? []), 0, 7);

            foreach ($items as $i => $item) {
                $this->writeCell($x, 249 + $i * 6.6, $w, 6.6, (string) $item);
            }
        }
    }
}
