<?php

namespace App\Services\PDS;

trait PDS_CSC_FILLER_P1
{
    // Text fields: key => [x, y, width, height]
    protected array $p1Cells = [
        'last_name'            => [41, 42.5, 171, 6.2],
        'first_name'           => [41, 48.8, 120, 6.2],
        'suffix'               => [200, 48.8, 34, 6.2],
        'middle_name'          => [41, 55.1, 171, 5.9],
        'date_of_birth'        => [41, 61.2, 48.5, 10],
        'birth_place'          => [41, 71.3, 48.5, 7],
        'civil_status_other'   => [54, 93.4, 34, 4.4],
        'height_cm'            => [41, 98.8, 48.5, 6.8],
        'weight_kg'            => [41, 105.6, 48.5, 6.2],
        'blood_type'           => [41, 111.8, 48.5, 7],
        'umid_no'              => [41, 118.8, 48.5, 6.9],
        'pagibig_no'           => [41, 125.7, 48.5, 7],
        'philhealth_no'        => [41, 132.7, 48.5, 7],
        'philsys_no'           => [41, 139.7, 48.5, 7],
        'tin_no'               => [41, 146.7, 48.5, 7],
        'employee_id'          => [41, 153.7, 48.5, 6.9],

        'citizenship_country'  => [137, 78.5, 68, 6.5],

        'res_house'            => [121, 85.2, 40, 4.3],
        'res_street'           => [161, 85.2, 51, 4.3],
        'res_subdivision'      => [121, 92, 40, 4.2],
        'res_barangay'         => [161, 92, 51, 4.2],
        'res_city'             => [121, 98.7, 40, 4.4],
        'res_province'         => [161, 98.7, 51, 4.4],
        'res_zip'              => [121, 105.5, 91, 6.3],
        'perm_house'           => [121, 111.8, 40, 4.4],
        'perm_street'          => [161, 111.8, 51, 4.4],
        'perm_subdivision'     => [121, 118.7, 40, 4.4],
        'perm_barangay'        => [161, 118.7, 51, 4.4],
        'perm_city'            => [121, 125.6, 40, 4.4],
        'perm_province'        => [161, 125.6, 51, 4.4],
        'perm_zip'             => [121, 132.7, 91, 7],

        'telephone_no'         => [121, 139.7, 91, 6.9],
        'mobile_no'            => [121, 146.6, 91, 7],

        'spouse_surname'       => [41, 165.3, 79.5, 5.8],
        'spouse_first_name'    => [41, 171.1, 48.5, 5.9],
        'spouse_suffix'        => [105.7, 171.1, 15, 5.9],
        'spouse_middle_name'   => [41, 177, 79.5, 5.8],
        'spouse_occupation'    => [41, 182.8, 79.5, 5.9],
        'spouse_employer'      => [41, 188.7, 79.5, 5.9],
        'spouse_business_addr' => [41, 194.6, 79.5, 5.9],
        'spouse_telephone'     => [41, 200.5, 79.5, 5.9],
        'father_surname'       => [41, 212.3, 79.5, 5.9],
        'father_first_name'    => [41, 218.2, 48.5, 5.9],
        'father_suffix'        => [105.7, 219.5, 15, 4.6],
        'father_middle_name'   => [41, 224.1, 79.5, 5.9],
        'mother_surname'       => [41, 236, 79.5, 5.8],
        'mother_first_name'    => [41, 241.8, 79.5, 5.8],
        'mother_middle_name'   => [41, 247.6, 79.5, 5.9],
    ];

    // Checkboxes: key => [x, y] of the printed box
    protected array $p1Checks = [
        'chk_male'      => [42.7, 79.9],
        'chk_female'    => [71.8, 79.9],
        'chk_single'    => [42.7, 85.9],
        'chk_married'   => [71.8, 85.9],
        'chk_widowed'   => [42.7, 89.8],
        'chk_separated' => [71.8, 89.8],
        'chk_other'     => [42.7, 94],
        'chk_filipino'  => [139.4, 64.2],
        'chk_dual'      => [157.3, 64.2],
        'chk_by_birth'  => [163.5, 68.6],
        'chk_by_nat'    => [179.4, 68.6],
    ];

    // Children: top of each row (13 rows).
    protected array $p1ChildRowY = [171.1, 177, 182.8, 188.7, 194.6, 200.5, 206.4, 212.3, 218.2, 224.1, 230, 236, 241.8];

    // Education: top of each level's row, and [x, width] of each column.
    protected array $p1EduRowY = ['elem' => 271.4, 'sec' => 279.4, 'voc' => 287.4, 'col' => 295.4, 'grad' => 303.4];

    protected array $p1EduColumns = [
        'school' => [40, 49.5],
        'degree' => [89.5, 46.3],
        'from'   => [135.8, 12.6],
        'to'     => [148.4, 12.4],
        'units'  => [160.8, 18.7],
        'year'   => [179.5, 15],
        'honors' => [194.5, 17.2],
    ];

    protected function renderPage1(array $data): void
    {
        $this->addTemplatePage(1);

        foreach ($this->p1Cells as $key => [$x, $y, $w, $h]) {
            $this->writeCell($x, $y, $w, $h, (string) ($data[$key] ?? ''));
        }

        foreach ($this->p1Checks as $key => [$x, $y]) {
            if (! empty($data[$key])) $this->drawCheck($x, $y);
        }

        // Email: blue, underlined, clickable.
        $email = (string) ($data['email'] ?? '');
        if ($email !== '') {
            $this->pdf->SetTextColor(0, 0, 255);
            $this->writeCell(121, 153.6, 91, 6.9, $email, 'L', 'U', 'mailto:' . $email);
            $this->pdf->SetTextColor(0, 0, 0);
        }

        foreach ($data['children'] ?? [] as $i => $child) {
            if (! isset($this->p1ChildRowY[$i])) break;
            $y = $this->p1ChildRowY[$i];
            $this->writeCell(121, $y, 58.5, 5.8, (string) ($child['name'] ?? ''));
            $this->writeCell(179.5, $y, 32.2, 5.8, $this->formDate($child['date_of_birth'] ?? ''), 'C');
        }

        foreach ($this->p1EduRowY as $level => $y) {
            foreach ($this->p1EduColumns as $key => [$x, $w]) {
                $align = in_array($key, ['school', 'degree']) ? 'L' : 'C';
                $this->writeCell($x, $y, $w, 8, (string) ($data["edu_{$level}"][$key] ?? ''), $align);
            }
        }
    }

    // "2019-03-17" becomes "17/03/2019". Text such as "Present" or "N/A" is kept as it is.
    protected function formDate(mixed $value): string
    {
        $value = (string) ($value ?? '');

        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) ? "$m[3]/$m[2]/$m[1]" : $value;
    }
}
