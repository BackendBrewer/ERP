<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use Throwable;
use ZipArchive;

final class CommunicationSheet
{
    /** @return list<string> */
    public function studentIds(UploadedFile $file): array
    {
        $xlsx = strtolower($file->getClientOriginalExtension()) === 'xlsx';
        $path = $file->getPathname();
        if ($xlsx) {
            $this->checkArchive($path);
        }
        $reader = $xlsx ? new XlsxReader() : new CsvReader();
        $ids = [];
        $count = 0;
        $hasHeader = false;
        try {
            $reader->open($path);
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $number => $row) {
                    $values = $row->toArray();
                    $value = $values[0] ?? null;
                    if (! $hasHeader) {
                        if (! is_string($value) || strtolower(trim($value, "\xEF\xBB\xBF \t")) !== 'student_id') {
                            $this->invalid('The first column must be named student_id. Download the example sheet.');
                        }
                        $hasHeader = true;
                        continue;
                    }
                    if ($value === null || $value === '') {
                        continue;
                    }
                    if (++$count > 250) {
                        $this->invalid('Upload at most 250 student IDs at a time.');
                    }
                    $id = is_int($value) || is_string($value) ? trim((string) $value) : '';
                    if (! preg_match('/\A[0-9]{1,20}\z/', $id)) {
                        $this->invalid('Invalid Student ID: use plain digits and preserve leading zeroes as text (sheet row '.$number.').');
                    }
                    $ids['id:'.$id] = $id;
                }
                break;
            }
        } catch (ValidationException $error) {
            throw $error;
        } catch (Throwable) {
            $this->invalid('This sheet could not be read. Re-save it as a standard XLSX or UTF-8 CSV file.');
        } finally {
            $reader->close();
        }
        if ($ids === []) {
            $this->invalid('Enter at least one Student ID in the first sheet.');
        }
        return array_values($ids);
    }

    private function checkArchive(string $path): void
    {
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            $this->invalid('Invalid XLSX file.');
        }
        try {
            if ($zip->numFiles > 120 || $zip->locateName('[Content_Types].xml') === false) {
                $this->invalid('Use a standard single-list XLSX file.');
            }
            $size = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entry = $zip->statIndex($i);
                $size += $entry['size'] ?? 0;
                if ($entry === false || $size > 4 * 1024 * 1024) {
                    $this->invalid('The Excel workbook exceeds the unpacked size limit.');
                }
            }
        } finally {
            $zip->close();
        }
    }

    private function invalid(string $message): never
    {
        throw ValidationException::withMessages(['sheet' => $message]);
    }
}
