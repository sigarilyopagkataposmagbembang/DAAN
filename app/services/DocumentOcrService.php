<?php

declare(strict_types=1);

namespace Daan\Services;

final class DocumentOcrService
{
    public function process(string $filePath, string $mimeType): array
    {
        $text = '';
        $provider = 'unavailable';

        if ($mimeType === 'application/pdf') {
            $pdftotext = $this->configuredExecutable('PDFTOTEXT_PATH', 'pdftotext');
            if ($pdftotext !== null) {
                $command = escapeshellarg($pdftotext) . ' -enc UTF-8 ' . escapeshellarg($filePath) . ' -';
                $result = $this->runCommand($command);
                if ($result['exit_code'] === 0 && trim($result['output']) !== '') {
                    $text = trim($result['output']);
                    $provider = 'pdftotext';
                }
            }
        }

        if ($text === '') {
            $tesseract = $this->configuredExecutable('TESSERACT_PATH', 'tesseract');
            if ($tesseract === null) {
                throw new \RuntimeException('OCR service is unavailable. Configure TESSERACT_PATH or install Tesseract.');
            }
            $language = trim((string) ($_ENV['OCR_LANGUAGE'] ?? getenv('OCR_LANGUAGE') ?: 'eng'));
            if (!preg_match('/^[a-z0-9+_-]{1,40}$/i', $language)) {
                $language = 'eng';
            }
            $command = escapeshellarg($tesseract)
                . ' ' . escapeshellarg($filePath) . ' stdout'
                . ' -l ' . escapeshellarg($language)
                . ' 2>NUL';
            $result = $this->runCommand($command);
            if ($result['exit_code'] !== 0) {
                throw new \RuntimeException('OCR processing failed. Verify that Tesseract and the selected language are installed.');
            }
            $text = trim($result['output']);
            $provider = 'tesseract';
        }

        if ($text === '') {
            throw new \RuntimeException('No readable text was found in the document.');
        }

        return [
            'text' => mb_substr($text, 0, 100000),
            'provider' => $provider,
            'fields' => $this->extractFields($text),
        ];
    }

    public function extractFields(string $text): array
    {
        $normalized = preg_replace('/[ \t]+/', ' ', $text) ?? $text;
        $fields = [];

        $patterns = [
            'receipt_number' => '/(?:OR(?:\s*(?:No\.?|Number))?|Official Receipt)\s*[:#]?\s*([A-Z0-9-]{4,30})/i',
            'plate_number' => '/(?:plate(?:\s*number)?|plate\s*no\.?)\s*[:#]?\s*([A-Z0-9][A-Z0-9 -]{3,12})/i',
            'engine_number' => '/engine(?:\s*(?:no\.?|number))?\s*[:#]?\s*([A-Z0-9-]{4,30})/i',
            'chassis_number' => '/(?:chassis|vin)(?:\s*(?:no\.?|number))?\s*[:#]?\s*([A-Z0-9-]{4,30})/i',
            'license_number' => '/(?:license(?:\s*no\.?|number)?|dl\s*no\.?)\s*[:#]?\s*([A-Z0-9-]{4,30})/i',
            'top_reference' => '/(?:TOP|Temporary Operator[\'s]* Permit)(?:\s*(?:No\.?|Reference))?\s*[:#]?\s*([A-Z0-9-]{4,30})/i',
            'registration_date' => '/(?:registration|issued|inspection)\s*(?:date)?\s*[:#]?\s*(\d{1,2}[\/.-]\d{1,2}[\/.-]\d{2,4})/i',
            'valid_until' => '/(?:valid(?:ity)?\s*(?:until|to)|expiration\s*date)\s*[:#]?\s*(\d{1,2}[\/.-]\d{1,2}[\/.-]\d{2,4})/i',
            'amount_paid' => '/(?:amount(?:\s*paid)?|total(?:\s*amount)?|fee)\s*[:P₱#]*\s*([0-9][0-9,]*(?:\.[0-9]{2})?)/i',
        ];

        foreach ($patterns as $fieldName => $pattern) {
            $value = null;
            if (preg_match($pattern, $normalized, $matches) === 1) {
                $value = trim((string) ($matches[1] ?? ''));
                $fields[$fieldName] = [
                    'value' => $value !== '' ? $value : null,
                    'confidence' => $value !== '' ? 70 : null,
                ];
            } else {
                $fields[$fieldName] = ['value' => null, 'confidence' => null];
            }
        }

        $fields['document_text'] = ['value' => mb_substr($normalized, 0, 500), 'confidence' => 100];
        return $fields;
    }

    private function configuredExecutable(string $environmentKey, string $defaultName): ?string
    {
        $configured = trim((string) ($_ENV[$environmentKey] ?? getenv($environmentKey) ?: ''));
        if ($configured !== '') {
            return is_file($configured) ? $configured : null;
        }
        $where = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN'
            ? 'where ' . escapeshellarg($defaultName)
            : 'command -v ' . escapeshellarg($defaultName);
        $lookup = $this->runCommand($where);
        return $lookup['exit_code'] === 0 && trim($lookup['output']) !== ''
            ? trim(preg_split('/[\r\n]+/', $lookup['output'])[0])
            : null;
    }

    private function runCommand(string $command): array
    {
        $descriptorSpec = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];
        $process = proc_open($command, $descriptorSpec, $pipes);
        if (!is_resource($process)) {
            return ['exit_code' => 127, 'output' => ''];
        }
        fclose($pipes[0]);
        $output = stream_get_contents($pipes[1]);
        $error = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);
        return ['exit_code' => $exitCode, 'output' => trim(($output ?: '') . "\n" . ($error ?: ''))];
    }
}
