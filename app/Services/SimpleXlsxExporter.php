<?php

namespace App\Services;

use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class SimpleXlsxExporter
{
    private const MAX_CELL_LENGTH = 32767;

    /**
     * Build a real OOXML (.xlsx) workbook and stream it as a file download.
     *
     * @param  array<int, string>  $headers
     * @param  iterable<int, array<int, string|int|float|bool|null>>  $rows
     * @param  array<int, float|int>  $columnWidths
     */
    public function streamDownload(
        string $filename,
        array $headers,
        iterable $rows,
        string $sheetName = 'Sheet1',
        array $columnWidths = []
    ): StreamedResponse {
        $xlsxPath = $this->createFile($headers, $rows, $sheetName, $columnWidths);

        return response()->streamDownload(function () use ($xlsxPath) {
            try {
                readfile($xlsxPath);
            } finally {
                @unlink($xlsxPath);
            }
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Write a valid .xlsx archive to a temporary file and return its path.
     * Caller is responsible for deleting the returned file.
     *
     * @param  array<int, string>  $headers
     * @param  iterable<int, array<int, string|int|float|bool|null>>  $rows
     * @param  array<int, float|int>  $columnWidths
     */
    public function createFile(
        array $headers,
        iterable $rows,
        string $sheetName = 'Sheet1',
        array $columnWidths = []
    ): string {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('PHP ZipArchive extension is required to generate Excel (.xlsx) files.');
        }

        $safeSheetName = $this->sanitizeSheetName($sheetName);
        $sheetXmlPath = $this->writeTempFile('xlsx_sheet_');
        $xlsxPath = $this->writeTempFile('xlsx_out_');

        try {
            $colCount = max(count($headers), 1);
            $lastCol = $this->columnLetter($colCount);
            $resolvedWidths = $this->resolveColumnWidths($headers, $columnWidths);

            $rowHandle = fopen($sheetXmlPath, 'wb');
            if ($rowHandle === false) {
                throw new RuntimeException('Unable to create temporary worksheet buffer.');
            }

            try {
                // Write worksheet XML body to a separate temp fragment so dimension/autoFilter know total row count.
                $bodyXmlPath = $this->writeTempFile('xlsx_body_');
                $bodyHandle = fopen($bodyXmlPath, 'wb');
                if ($bodyHandle === false) {
                    @unlink($bodyXmlPath);
                    throw new RuntimeException('Unable to create temporary worksheet row buffer.');
                }

                $rowNumber = 1;
                try {
                    // Header row (style 1)
                    fwrite($bodyHandle, '<row r="1" ht="26" customHeight="1">');
                    foreach (array_values($headers) as $index => $header) {
                        $cellRef = $this->columnLetter($index + 1) . '1';
                        $text = $this->escapeXmlText((string) $header);
                        fwrite($bodyHandle, '<c r="' . $cellRef . '" s="1" t="inlineStr"><is><t xml:space="preserve">' . $text . '</t></is></c>');
                    }
                    fwrite($bodyHandle, '</row>');

                    foreach ($rows as $row) {
                        $rowNumber++;
                        fwrite($bodyHandle, '<row r="' . $rowNumber . '">');
                        $values = array_values($row);
                        for ($i = 0; $i < $colCount; $i++) {
                            $value = $values[$i] ?? null;
                            $cellRef = $this->columnLetter($i + 1) . $rowNumber;
                            fwrite($bodyHandle, $this->buildCellXml($cellRef, $value));
                        }
                        fwrite($bodyHandle, '</row>');
                    }
                } finally {
                    fclose($bodyHandle);
                }

                $dimension = 'A1:' . $lastCol . $rowNumber;

                fwrite($rowHandle, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>');
                fwrite($rowHandle, '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">');
                fwrite($rowHandle, '<dimension ref="' . $dimension . '"/>');
                fwrite($rowHandle, '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>');
                fwrite($rowHandle, '<sheetFormatPr defaultRowHeight="20"/>');
                fwrite($rowHandle, '<cols>');
                foreach ($resolvedWidths as $index => $width) {
                    $colIndex = $index + 1;
                    fwrite($rowHandle, '<col min="' . $colIndex . '" max="' . $colIndex . '" width="' . number_format($width, 2, '.', '') . '" customWidth="1"/>');
                }
                fwrite($rowHandle, '</cols>');
                fwrite($rowHandle, '<sheetData>');

                $copyHandle = fopen($bodyXmlPath, 'rb');
                if ($copyHandle !== false) {
                    stream_copy_to_stream($copyHandle, $rowHandle);
                    fclose($copyHandle);
                }
                @unlink($bodyXmlPath);

                fwrite($rowHandle, '</sheetData>');
                fwrite($rowHandle, '<autoFilter ref="' . $dimension . '"/>');
                fwrite($rowHandle, '</worksheet>');
            } finally {
                fclose($rowHandle);
            }

            $zip = new ZipArchive();
            if ($zip->open($xlsxPath, ZipArchive::OVERWRITE | ZipArchive::CREATE) !== true) {
                throw new RuntimeException('Unable to create Excel archive.');
            }

            $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
            $zip->addFromString('_rels/.rels', $this->rootRelsXml());
            $zip->addFromString('xl/workbook.xml', $this->workbookXml($safeSheetName));
            $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml());
            $zip->addFromString('xl/styles.xml', $this->stylesXml());
            $zip->addFile($sheetXmlPath, 'xl/worksheets/sheet1.xml');

            if (!$zip->close()) {
                throw new RuntimeException('Failed to finalize Excel archive.');
            }

            return $xlsxPath;
        } catch (\Throwable $e) {
            @unlink($xlsxPath);
            throw $e;
        } finally {
            @unlink($sheetXmlPath);
        }
    }

    private function buildCellXml(string $cellRef, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '<c r="' . $cellRef . '" s="0"/>';
        }

        if (is_int($value)) {
            return '<c r="' . $cellRef . '" s="2"><v>' . $value . '</v></c>';
        }

        if (is_float($value) && is_finite($value)) {
            return '<c r="' . $cellRef . '" s="3"><v>' . $value . '</v></c>';
        }

        if (is_bool($value)) {
            $text = $value ? 'Yes' : 'No';
            return '<c r="' . $cellRef . '" s="0" t="inlineStr"><is><t>' . $text . '</t></is></c>';
        }

        // Write text as inlineStr so phone numbers (+91...) and values starting with =, +, -, @
        // are always treated strictly as literal text and never executed as Excel formulas.
        $text = $this->escapeXmlText((string) $value);
        return '<c r="' . $cellRef . '" s="0" t="inlineStr"><is><t xml:space="preserve">' . $text . '</t></is></c>';
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, float|int>  $columnWidths
     * @return array<int, float>
     */
    private function resolveColumnWidths(array $headers, array $columnWidths): array
    {
        $resolved = [];
        foreach (array_values($headers) as $index => $header) {
            if (isset($columnWidths[$index]) && $columnWidths[$index] > 0) {
                $resolved[] = (float) $columnWidths[$index];
            } else {
                $estimated = max(14, min(48, mb_strlen((string) $header) + 6));
                $resolved[] = (float) $estimated;
            }
        }
        return $resolved;
    }

    private function sanitizeSheetName(string $name): string
    {
        $cleaned = preg_replace('/[\\\\\\/\\?\\*\\[\\]:]/', ' ', $name) ?? 'Sheet1';
        $cleaned = trim(str_replace("'", '', $cleaned));
        if ($cleaned === '') {
            return 'Sheet1';
        }
        return mb_substr($cleaned, 0, 31);
    }

    private function escapeXmlText(string $value): string
    {
        // Strip control characters prohibited in XML 1.0 (preserving tab, LF, CR)
        $cleaned = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';
        // Normalize CRLF/CR line endings to LF for Excel compatibility
        $cleaned = str_replace(["\r\n", "\r"], "\n", $cleaned);
        if (mb_strlen($cleaned, 'UTF-8') > self::MAX_CELL_LENGTH) {
            $cleaned = mb_substr($cleaned, 0, self::MAX_CELL_LENGTH, 'UTF-8');
        }
        return htmlspecialchars($cleaned, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function columnLetter(int $index): string
    {
        $letter = '';
        while ($index > 0) {
            $index--;
            $letter = chr(65 + ($index % 26)) . $letter;
            $index = intdiv($index, 26);
        }
        return $letter;
    }

    private function writeTempFile(string $prefix): string
    {
        $path = tempnam(sys_get_temp_dir(), $prefix);
        if ($path === false) {
            throw new RuntimeException('Unable to allocate temporary file for Excel export.');
        }
        return $path;
    }

    private function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    private function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function workbookXml(string $sheetName): string
    {
        $escapedName = $this->escapeXmlText($sheetName);
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>'
            . '<sheet name="' . $escapedName . '" sheetId="1" r:id="rId1"/>'
            . '</sheets>'
            . '</workbook>';
    }

    private function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    private function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="1">'
            . '<numFmt numFmtId="164" formatCode="0.0"/>'
            . '</numFmts>'
            . '<fonts count="2">'
            . '<font><sz val="11"/><color rgb="FF1E293B"/><name val="Calibri"/><family val="2"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/><family val="2"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF107C41"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left/><right/><top/><bottom style="thin"><color rgb="FF0B5D30"/></bottom><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>'
            . '</cellStyleXfs>'
            . '<cellXfs count="4">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="3" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            . '</cellXfs>'
            . '<cellStyles count="1">'
            . '<cellStyle name="Normal" xfId="0" builtinId="0"/>'
            . '</cellStyles>'
            . '</styleSheet>';
    }
}
