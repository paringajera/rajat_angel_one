<?php

namespace App\Services;

use ZipArchive;
use SimpleXMLElement;
use DateTime;
use Exception;

class AngelExcelParser
{
    /**
     * Parse Excel (.xlsx) or CSV (.csv) file into array of rows with normalized headers.
     *
     * @param string $filePath
     * @return array ['headers' => array, 'rows' => array, 'normalized_headers' => array]
     */
    public function parseFile(string $filePath): array
    {
        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

        if ($extension === 'csv' || $extension === 'txt') {
            return $this->parseCsv($filePath);
        }

        return $this->parseXlsx($filePath);
    }

    /**
     * Parse CSV file
     */
    protected function parseCsv(string $filePath): array
    {
        $rows = [];
        if (($handle = fopen($filePath, 'r')) !== false) {
            while (($data = fgetcsv($handle, 4096, ',', '"', '\\')) !== false) {
                // Filter out empty trailing elements if any
                if (empty(array_filter($data, 'strlen'))) {
                    continue;
                }
                $rows[] = array_map('trim', $data);
            }
            fclose($handle);
        }

        if (empty($rows)) {
            return ['headers' => [], 'rows' => [], 'normalized_headers' => []];
        }

        $headers = array_shift($rows);
        $normalizedHeaders = array_map([$this, 'normalizeHeader'], $headers);

        $assocRows = [];
        foreach ($rows as $row) {
            $assoc = [];
            foreach ($normalizedHeaders as $idx => $normKey) {
                $assoc[$normKey] = isset($row[$idx]) ? trim($row[$idx]) : null;
            }
            $assocRows[] = $assoc;
        }

        return [
            'headers' => $headers,
            'normalized_headers' => $normalizedHeaders,
            'rows' => $assocRows,
        ];
    }

    /**
     * Parse raw CSV content string
     */
    public function parseCsvString(string $csvContent): array
    {
        $rows = [];
        $stream = fopen('php://memory', 'r+');
        fwrite($stream, $csvContent);
        rewind($stream);

        while (($data = fgetcsv($stream, 4096, ',', '"', '\\')) !== false) {
            if (empty(array_filter($data, 'strlen'))) {
                continue;
            }
            $rows[] = array_map('trim', $data);
        }
        fclose($stream);

        if (empty($rows)) {
            return ['headers' => [], 'rows' => [], 'normalized_headers' => []];
        }

        $headers = array_shift($rows);
        $normalizedHeaders = array_map([$this, 'normalizeHeader'], $headers);

        $assocRows = [];
        foreach ($rows as $row) {
            $assoc = [];
            $hasData = false;
            foreach ($normalizedHeaders as $idx => $normKey) {
                if ($normKey === '') continue;
                $val = isset($row[$idx]) ? trim($row[$idx]) : null;
                if ($val !== null && $val !== '') {
                    $hasData = true;
                }
                $assoc[$normKey] = $val;
            }
            if ($hasData) {
                $assocRows[] = $assoc;
            }
        }

        return [
            'headers' => $headers,
            'normalized_headers' => $normalizedHeaders,
            'rows' => $assocRows,
        ];
    }


    /**
     * Parse XLSX file natively using ZipArchive and XML
     */
    protected function parseXlsx(string $filePath): array
    {
        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new Exception("Unable to open XLSX file.");
        }

        // 1. Read shared strings
        $sharedStrings = [];
        $sharedStringsXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedStringsXml) {
            $xml = simplexml_load_string($sharedStringsXml);
            if ($xml) {
                foreach ($xml->si as $val) {
                    if (isset($val->t)) {
                        $sharedStrings[] = (string)$val->t;
                    } elseif (isset($val->r)) {
                        $text = '';
                        foreach ($val->r as $run) {
                            $text .= (string)$run->t;
                        }
                        $sharedStrings[] = $text;
                    } else {
                        $sharedStrings[] = '';
                    }
                }
            }
        }

        // 2. Read sheet1.xml (or first available sheet)
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        if (!$sheetXml) {
            // Find first worksheet entry
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if (str_starts_with($stat['name'], 'xl/worksheets/sheet') && str_ends_with($stat['name'], '.xml')) {
                    $sheetXml = $zip->getFromName($stat['name']);
                    break;
                }
            }
        }

        $zip->close();

        if (!$sheetXml) {
            throw new Exception("No worksheet found in XLSX file.");
        }

        $xml = simplexml_load_string($sheetXml);
        if (!$xml || !isset($xml->sheetData)) {
            throw new Exception("Invalid worksheet XML format.");
        }

        $matrix = [];
        foreach ($xml->sheetData->row as $row) {
            $rowCells = [];
            foreach ($row->c as $cell) {
                $cellRef = (string)$cell['r'];
                $cellType = (string)$cell['t'];
                $val = (string)$cell->v;

                if ($cellType === 's' && isset($sharedStrings[(int)$val])) {
                    $val = $sharedStrings[(int)$val];
                }

                // Compute column index from reference (A1 -> 0, B1 -> 1, AA1 -> 26)
                preg_match('/^([A-Z]+)(\d+)$/', $cellRef, $matches);
                $colIdx = 0;
                if (isset($matches[1])) {
                    $colStr = $matches[1];
                    for ($len = strlen($colStr), $k = 0; $k < $len; $k++) {
                        $colIdx = $colIdx * 26 + (ord($colStr[$k]) - 64);
                    }
                    $colIdx -= 1;
                }

                $rowCells[$colIdx] = trim($val);
            }

            if (!empty($rowCells)) {
                ksort($rowCells);
                // Fill array gaps with null
                $maxCol = max(array_keys($rowCells));
                $fullRow = [];
                for ($c = 0; $c <= $maxCol; $c++) {
                    $fullRow[$c] = $rowCells[$c] ?? null;
                }
                $matrix[] = $fullRow;
            }
        }

        if (empty($matrix)) {
            return ['headers' => [], 'rows' => [], 'normalized_headers' => []];
        }

        // First non-empty row as header
        $headers = array_shift($matrix);
        $headers = array_map(function ($h) {
            return $h !== null ? (string)$h : '';
        }, $headers);

        $normalizedHeaders = array_map([$this, 'normalizeHeader'], $headers);

        $assocRows = [];
        foreach ($matrix as $row) {
            $assoc = [];
            $hasData = false;
            foreach ($normalizedHeaders as $idx => $normKey) {
                if ($normKey === '') continue;
                $val = isset($row[$idx]) ? trim((string)$row[$idx]) : null;
                if ($val !== null && $val !== '') {
                    $hasData = true;
                }
                $assoc[$normKey] = $val;
            }
            if ($hasData) {
                $assocRows[] = $assoc;
            }
        }

        return [
            'headers' => $headers,
            'normalized_headers' => $normalizedHeaders,
            'rows' => $assocRows,
        ];
    }

    /**
     * Normalize header string for matching
     */
    public function normalizeHeader(string $header): string
    {
        $cleaned = strtolower(trim($header));
        // Replace special chars, parentheses, symbols with underscore
        $cleaned = preg_replace('/[^\w\s]/u', '', $cleaned);
        $cleaned = preg_replace('/\s+/', '_', $cleaned);
        return trim($cleaned, '_');
    }

    /**
     * Detect report type from normalized headers array
     */
    public function detectReportType(array $normalizedHeaders): ?string
    {
        $headerString = implode(' ', $normalizedHeaders);

        // 1. Revenue Report Drilldown
        if (
            str_contains($headerString, 'itrade_brokerage') ||
            str_contains($headerString, 'itrade_charges') ||
            str_contains($headerString, 'gross_revenue') ||
            (str_contains($headerString, 'your_share') && str_contains($headerString, 'angel'))
        ) {
            return 'revenue_drilldowns';
        }

        // 2. Active MTF Clients Report
        if (
            str_contains($headerString, 'mtf_book_size') ||
            (str_contains($headerString, 'mtf') && str_contains($headerString, 'commission'))
        ) {
            return 'mtf_clients';
        }

        // 3. Client DP Holdings Report
        if (
            str_contains($headerString, 'depository_id') ||
            str_contains($headerString, 'scrip_name') ||
            str_contains($headerString, 'free_quantity') ||
            str_contains($headerString, 'freeze_quantity') ||
            str_contains($headerString, 'pledge_quantity') ||
            str_contains($headerString, 'safe_keeping_quantity') ||
            str_contains($headerString, 'lockin_quantity')
        ) {
            return 'dp_holdings';
        }

        // 4. Scheme Holdings Report (Mutual Fund)
        if (
            str_contains($headerString, 'scheme_code') ||
            str_contains($headerString, 'fund_name') ||
            str_contains($headerString, 'invested_value') ||
            str_contains($headerString, 'current_value') ||
            str_contains($headerString, 'unrealized_pnl') ||
            str_contains($headerString, 'average_purchase_price')
        ) {
            return 'mutual_fund_holdings';
        }

        // 5. All Clients Report
        if (
            str_contains($headerString, 'equity_aum') ||
            str_contains($headerString, 'mf_aum') ||
            str_contains($headerString, 'ledger_balance') ||
            str_contains($headerString, 'pan_aadhaar') ||
            str_contains($headerString, 'client_code_generation_date') ||
            str_contains($headerString, 'deactivation_reason') ||
            str_contains($headerString, 'ddpi_status') ||
            str_contains($headerString, 'accrual_charges')
        ) {
            return 'clients';
        }

        // Fallback checks using row header matching
        foreach ($normalizedHeaders as $h) {
            if (in_array($h, ['equity_aum', 'mf_aum', 'ledger_balance', 'pan_aadhaar_seeded'])) return 'clients';
            if (in_array($h, ['mtf_book_size'])) return 'mtf_clients';
            if (in_array($h, ['scrip_name', 'depository_id'])) return 'dp_holdings';
            if (in_array($h, ['scheme_code', 'fund_name'])) return 'mutual_fund_holdings';
            if (in_array($h, ['gross_revenue', 'your_share', 'angels_share'])) return 'revenue_drilldowns';
        }

        return null;
    }

    /**
     * Clean numeric/decimal value
     */
    public function cleanDecimal($value): float
    {
        if ($value === null || $value === '' || $value === '-') {
            return 0.0;
        }
        // Remove currency symbols, commas, spaces
        $cleaned = preg_replace('/[^\d\.\-]/', '', (string)$value);
        return is_numeric($cleaned) ? (float)$cleaned : 0.0;
    }

    /**
     * Clean date string or Excel timestamp
     */
    public function cleanDate($value): ?string
    {
        if ($value === null || $value === '' || $value === '-') {
            return null;
        }

        $str = trim((string)$value);

        // Excel numeric serial date (e.g. 45427)
        if (is_numeric($str) && (float)$str > 30000 && (float)$str < 60000) {
            $days = (float)$str - 25569;
            $timestamp = $days * 86400;
            return date('Y-m-d', (int)$timestamp);
        }

        try {
            $date = new DateTime($str);
            return $date->format('Y-m-d');
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Clean datetime string
     */
    public function cleanDateTime($value): ?string
    {
        if ($value === null || $value === '' || $value === '-') {
            return null;
        }

        $str = trim((string)$value);

        if (is_numeric($str) && (float)$str > 30000 && (float)$str < 60000) {
            $days = (float)$str - 25569;
            $timestamp = $days * 86400;
            return date('Y-m-d H:i:s', (int)$timestamp);
        }

        try {
            $date = new DateTime($str);
            return $date->format('Y-m-d H:i:s');
        } catch (Exception $e) {
            return null;
        }
    }
}
