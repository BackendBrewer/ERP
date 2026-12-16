<?php

namespace App\Support;

use App\Models\Academy;
use Illuminate\Support\Collection;
use Mpdf\Mpdf;
use stdClass;

class ResultCardPdf
{
    private const LEFT = 10;

    private const WIDTH = 190;

    private const BOTTOM = 285;

    private float $y;

    public function __construct(
        private readonly Mpdf $pdf,
        private readonly Academy $academy,
        private readonly ResultCardDetails $details,
        private readonly stdClass $section,
        private readonly ?string $brand,
    ) {}

    public function render(Collection $results): void
    {
        $this->pdf->SetAutoPageBreak(false);
        $this->pdf->SetDrawColor(126, 143, 138);
        $this->pdf->SetLineWidth(0.18);
        foreach ($results as $result) {
            $card = $this->details->card($result);
            $this->startPage($result['student']);
            $this->identity($result, $card);
            $this->tables($result['student'], 'Assessment results', 'Total marks / Obtained marks / Percentage / Grade', $card['assessments']);
            $this->tables($result['student'], 'Result summary of current session', 'Total marks / Obtained marks / Grade', $card['history']);
            $this->signatures($result['student']);
        }
    }

    private function startPage(stdClass $student, bool $continued = false): void
    {
        $this->pdf->AddPage();
        $this->y = 10;
        if ($this->brand) {
            $this->pdf->Image('var:'.$this->brand, 26, $this->y + 1, 17, 17);
        }
        $this->pdf->SetFont('dejavusans', 'B', 13);
        $this->cell(45, $this->y, 140, 7, $this->academy->name, 'C');
        $this->pdf->SetFont('dejavusans', '', 8);
        $this->cell(45, $this->y + 7, 140, 5, $this->academy->address ?? '', 'C');
        $this->cell(45, $this->y + 12, 140, 5, $this->academy->contact ?? '', 'C');
        $this->y += 21;

        $this->pdf->SetFillColor(26, 46, 42);
        $this->pdf->SetTextColor(255);
        $this->pdf->SetFont('dejavusans', 'B', 11);
        $title = 'ASSESSMENT REPORT  |  '.strtoupper($this->details->month->format('F Y'));
        $this->cell(self::LEFT, $this->y, self::WIDTH, 9, $title, 'C', fill: true);
        $this->pdf->SetTextColor(25, 40, 37);
        $this->y += 12;
        if ($continued) {
            $this->pdf->SetFont('dejavusans', 'B', 9);
            $this->cell(self::LEFT, $this->y, self::WIDTH, 6, "$student->name  |  Student ID $student->roll_number  |  Continued");
            $this->y += 8;
        }
    }

    private function identity(array $result, array $card): void
    {
        $student = $result['student'];
        $left = [
            'Student name' => $student->name, 'Father name' => $student->father_name,
            'Student ID / Roll No.' => $student->roll_number, 'Class / Section' => "{$this->section->class_name} / {$this->section->name}",
        ];
        $right = [
            'Active days' => $card['activeDays'], 'Attendance' => $card['attended'], 'Position in section' => $result['position'],
            'Overall result' => $result['marks'].' / '.$result['maximum'].'  |  '.number_format($result['percentage'], 2).'%  |  '.$card['grade'],
        ];
        foreach ([$left, $right] as $column => $fields) {
            $x = self::LEFT + 79 * $column;
            $y = $this->y;
            foreach ($fields as $label => $value) {
                $this->pdf->SetFont('dejavusans', 'B', 7.2);
                $this->cell($x, $y, 29, 5, $label);
                $this->pdf->SetFont('dejavusans', '', 8);
                $this->cell($x + 29, $y, 50, 5, (string) $value);
                $y += 5;
            }
        }
        if ($card['photo']) {
            $this->pdf->imageVars['result-student'] = $card['photo'];
            $this->pdf->Image('var:result-student', 175, $this->y, 18, 18);
            unset($this->pdf->imageVars['result-student']);
        } else {
            $this->pdf->Circle(184, $this->y + 9, 9);
            $this->pdf->SetFont('dejavusans', '', 6);
            $this->cell(175, $this->y, 18, 18, 'No photo', 'C');
        }
        $this->y += 26;
    }

    private function tables(stdClass $student, string $title, string $legend, Collection $tables): void
    {
        if ($tables->isEmpty()) {
            $this->ensureSpace($student, 14);
            $this->heading($title.' - No processed results for this session');
            return;
        }

        foreach ($tables as $table) {
            $this->ensureSpace($student, 25);
            $this->tableHeading($title, $legend, $table['headers']);
            foreach ($table['rows'] as $row) {
                if ($this->y + 6 > self::BOTTOM) {
                    $this->startPage($student, true);
                    $this->tableHeading($title, $legend, $table['headers']);
                }
                $this->tableRow($row, $row[0] === 'Total');
            }
            $this->y += 5;
        }
    }

    private function tableHeading(string $title, string $legend, array $headers): void
    {
        $this->heading($title);
        $this->pdf->SetFont('dejavusans', '', 6.7);
        $this->cell(self::LEFT, $this->y, self::WIDTH, 4, $legend);
        $this->y += 5;
        $this->tableRow($headers, true);
    }

    private function tableRow(array $values, bool $emphasized): void
    {
        $firstWidth = count($values) > 7 ? 17 : 35;
        $width = (self::WIDTH - $firstWidth) / (count($values) - 1);
        $this->pdf->SetFont('dejavusans', $emphasized ? 'B' : '', 7);
        $this->pdf->SetFillColor(232, 239, 237);
        $x = self::LEFT;
        foreach ($values as $column => $value) {
            $size = $column ? $width : $firstWidth;
            $this->cell($x, $this->y, $size, 5.5, (string) $value, $column ? 'C' : 'L', border: true, fill: $emphasized);
            $x += $size;
        }
        $this->y += 5.5;
    }

    private function signatures(stdClass $student): void
    {
        $this->ensureSpace($student, 48);
        $this->heading('Remarks');
        $this->pdf->Rect(self::LEFT, $this->y, self::WIDTH, 16);
        $y = max($this->y + 29, 265);
        $this->pdf->SetFont('dejavusans', '', 8);
        foreach (['Teacher', 'Incharge', 'Principal'] as $index => $label) {
            $x = self::LEFT + 65 * $index;
            $this->pdf->Line($x, $y, $x + 57, $y);
            $this->cell($x, $y + 1, 57, 5, "$label's signature", 'C');
        }
    }

    private function heading(string $title): void
    {
        $this->pdf->SetFont('dejavusans', 'B', 9);
        $this->cell(self::LEFT, $this->y, self::WIDTH, 5, $title);
        $this->y += 5;
    }

    private function ensureSpace(stdClass $student, float $height): void
    {
        if ($this->y + $height > self::BOTTOM) {
            $this->startPage($student, true);
        }
    }

    private function cell(float $x, float $y, float $w, float $h, string $value, string $align = 'L', bool $border = false, bool $fill = false): void
    {
        $value = str_replace(["\r", "\n", "\t"], ' ', $value);
        $size = $this->pdf->FontSizePt;
        $textWidth = $this->pdf->GetStringWidth($value, false);
        if ($textWidth > $w - 2) {
            $this->pdf->SetFontSize($size * ($w - 2) / $textWidth);
        }
        $this->pdf->SetXY($x, $y);
        $this->pdf->Cell($w, $h, $value, (int) $border, 0, $align, (int) $fill);
        if ($this->pdf->FontSizePt !== $size) {
            $this->pdf->SetFontSize($size);
        }
    }
}
