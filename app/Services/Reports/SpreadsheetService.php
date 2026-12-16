<?php

namespace App\Services\Reports;

use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Baca/tulis berkas tabular tanpa dependency tambahan.
 * - Impor : CSV, TSV, TXT, XLSX
 * - Ekspor: CSV (UTF-8 BOM, langsung rapi di Excel) dan XLSX native
 */
class SpreadsheetService
{
    public const MAX_ROWS = 2000;

    public function read(UploadedFile $file): array
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $path = $file->getRealPath();

        $rows = match ($ext) {
            'xlsx' => $this->readXlsx($path),
            'csv', 'txt', 'tsv' => $this->readCsv($path),
            default => throw new \RuntimeException('Format tidak didukung. Gunakan CSV, TSV, atau XLSX.'),
        };

        return $this->normalize($rows);
    }

    // ------------------------------------------------------------------
    // Baca
    // ------------------------------------------------------------------

    private function readCsv(string $path): array
    {
        $content = file_get_contents($path);
        if ($content === false) {
            throw new \RuntimeException('Berkas tidak dapat dibaca.');
        }

        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        if (! mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }

        $firstLine = strtok($content, "\r\n") ?: '';
        $delimiter = ',';
        if (substr_count($firstLine, ';') > substr_count($firstLine, ',')) {
            $delimiter = ';';
        } elseif (substr_count($firstLine, "\t") > substr_count($firstLine, ',')) {
            $delimiter = "\t";
        }

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $content);
        rewind($handle);

        $rows = [];
        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            $rows[] = $row;
        }
        fclose($handle);

        return $rows;
    }

    private function readXlsx(string $path): array
    {
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \RuntimeException('Berkas XLSX tidak dapat dibuka.');
        }

        $shared = [];
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXml !== false) {
            $dom = new \DOMDocument();
            if (@$dom->loadXML($sharedXml)) {
                $xp = new \DOMXPath($dom);
                $xp->registerNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
                foreach ($xp->query('//m:si') as $si) {
                    $text = '';
                    foreach ($xp->query('.//m:t', $si) as $t) {
                        $text .= $t->textContent;
                    }
                    $shared[] = $text;
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        if ($sheetXml === false) {
            // Sebagian aplikasi menamai sheet berbeda; pakai worksheet pertama yang ada.
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if (is_string($name) && str_starts_with($name, 'xl/worksheets/') && str_ends_with($name, '.xml')) {
                    $sheetXml = $zip->getFromName($name);
                    break;
                }
            }
        }
        $zip->close();

        if ($sheetXml === false) {
            throw new \RuntimeException('Worksheet XLSX tidak ditemukan.');
        }

        $dom = new \DOMDocument();
        if (! @$dom->loadXML($sheetXml)) {
            throw new \RuntimeException('Isi XLSX tidak valid.');
        }
        $xp = new \DOMXPath($dom);
        $xp->registerNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');

        $rows = [];
        foreach ($xp->query('//m:sheetData/m:row') as $rowNode) {
            $cells = [];
            $max = 0;
            foreach ($xp->query('m:c', $rowNode) as $cell) {
                $ref = $cell->getAttribute('r');
                $type = $cell->getAttribute('t');
                $col = $this->columnIndex($ref);
                $max = max($max, $col);

                $value = '';
                if ($type === 'inlineStr') {
                    foreach ($xp->query('.//m:t', $cell) as $t) {
                        $value .= $t->textContent;
                    }
                } else {
                    $v = $xp->query('m:v', $cell)->item(0);
                    $raw = $v?->textContent ?? '';
                    $value = $type === 's' ? ($shared[(int) $raw] ?? '') : $raw;
                    if ($type === 'b') {
                        $value = $raw === '1' ? '1' : '0';
                    }
                }
                $cells[$col] = $value;
            }

            $line = [];
            for ($i = 0; $i <= $max; $i++) {
                $line[] = $cells[$i] ?? '';
            }
            $rows[] = $line;
        }

        return $rows;
    }

    private function normalize(array $rows): array
    {
        $clean = [];
        foreach ($rows as $row) {
            $row = array_map(fn ($v) => trim((string) $v), $row);
            if (count(array_filter($row, fn ($v) => $v !== '')) === 0) {
                continue;
            }
            $clean[] = $row;
        }

        if ($clean === []) {
            return ['headers' => [], 'rows' => []];
        }

        $headers = array_map(fn ($h) => $this->normalizeHeader($h), array_shift($clean));
        while ($headers !== [] && end($headers) === '') {
            array_pop($headers);
        }

        if (count($clean) > self::MAX_ROWS) {
            throw new \RuntimeException('Maksimal '.self::MAX_ROWS.' baris per impor.');
        }

        return ['headers' => $headers, 'rows' => $clean];
    }

    public function normalizeHeader(string $header): string
    {
        $header = strtolower(trim($header));
        $header = preg_replace('/[^a-z0-9]+/', '_', $header) ?? '';

        return trim($header, '_');
    }

    // ------------------------------------------------------------------
    // Tulis
    // ------------------------------------------------------------------

    public function buildCsv(array $headers, array $rows): string
    {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, $headers);
        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }
        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        return $content === false ? '' : $content;
    }

    public function csvDownload(string $filename, array $headers, array $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            echo $this->buildCsv($headers, $rows);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function buildXlsx(string $sheetName, array $headers, array $rows): string
    {
        $sheet = $this->sheetXml($headers, $rows);
        $sheetName = $this->safeSheetName($sheetName);

        $tmp = tempnam(sys_get_temp_dir(), 'nxlsx');
        if ($tmp === false) {
            throw new \RuntimeException('Tidak dapat membuat berkas sementara.');
        }

        $zip = new \ZipArchive();
        if ($zip->open($tmp, \ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Tidak dapat membuat arsip XLSX.');
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
        $zip->addFromString('_rels/.rels', $this->rootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->workbookXml($sheetName));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml());
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
        $zip->close();

        $content = file_get_contents($tmp);
        @unlink($tmp);
        if ($content === false) {
            throw new \RuntimeException('Gagal membaca berkas XLSX sementara.');
        }

        return $content;
    }

    public function xlsxDownload(string $filename, string $sheetName, array $headers, array $rows)
    {
        $content = $this->buildXlsx($sheetName, $headers, $rows);
        $tmp = tempnam(sys_get_temp_dir(), 'nxdl');
        file_put_contents($tmp, $content);

        return response()->download($tmp, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    private function sheetXml(array $headers, array $rows): string
    {
        $all = array_merge([$headers], $rows);
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';

        foreach ($all as $r => $row) {
            $xml .= '<row r="'.($r + 1).'">';
            foreach (array_values($row) as $c => $value) {
                $ref = $this->columnLetter($c).($r + 1);
                if (is_int($value) || is_float($value)) {
                    $xml .= '<c r="'.$ref.'"><v>'.$value.'</v></c>';
                } else {
                    $text = $this->xmlText((string) $value);
                    if ($text !== '') {
                        $xml .= '<c r="'.$ref.'" t="inlineStr"><is><t xml:space="preserve">'.$text.'</t></is></c>';
                    }
                }
            }
            $xml .= '</row>';
        }

        return $xml.'</sheetData></worksheet>';
    }

    private function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'</Types>';
    }

    private function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private function workbookXml(string $sheetName): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="'.$this->xmlText($sheetName).'" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>';
    }

    private function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'</Relationships>';
    }

    private function xmlText(string $value): string
    {
        $value = preg_replace('/[^\x09\x0A\x0D\x20-\x7E\x{80}-\x{10FFFF}]/u', '', $value) ?? '';

        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function safeSheetName(string $name): string
    {
        $name = preg_replace('/[\[\]:*?\/\\\\]/', ' ', $name) ?? 'Data';
        $name = trim(mb_substr($name, 0, 31));

        return $name === '' ? 'Data' : $name;
    }

    private function columnIndex(string $ref): int
    {
        if (! preg_match('/([A-Z]+)(\d+)/', strtoupper($ref), $m)) {
            return 0;
        }

        $index = 0;
        foreach (str_split($m[1]) as $char) {
            $index = $index * 26 + (ord($char) - 64);
        }

        return $index - 1;
    }

    private function columnLetter(int $index): string
    {
        $letter = '';
        $index++;
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $letter = chr(65 + $mod).$letter;
            $index = intdiv($index - 1, 26);
        }

        return $letter;
    }
}
