<?php

declare(strict_types=1);

namespace Daan\Services;

use RuntimeException;

final class UploadPolicyService
{
    private const MAX_BYTES = 5_242_880;
    private const ALLOWED_TYPES = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    /**
     * Validates an uploaded file and returns safe storage metadata.
     *
     * @return array{storage_name: string, mime_type: string, size_bytes: int}
     */
    public function validate(array $file): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null)) {
            throw new RuntimeException('The upload did not complete successfully.');
        }

        $temporaryPath = $file['tmp_name'];
        if (!is_uploaded_file($temporaryPath)) {
            throw new RuntimeException('The uploaded file could not be verified.');
        }

        $size = filesize($temporaryPath);
        if (!is_int($size) || $size < 1 || $size > self::MAX_BYTES) {
            throw new RuntimeException('Files must be between 1 byte and 5 MB.');
        }

        $fileInfo = new \finfo(FILEINFO_MIME_TYPE);
        $mimeType = $fileInfo->file($temporaryPath);
        if (!is_string($mimeType) || !isset(self::ALLOWED_TYPES[$mimeType])) {
            throw new RuntimeException('Only PDF, JPEG, and PNG files are accepted.');
        }

        return [
            'storage_name' => bin2hex(random_bytes(16)) . '.' . self::ALLOWED_TYPES[$mimeType],
            'mime_type' => $mimeType,
            'size_bytes' => $size,
        ];
    }
}
