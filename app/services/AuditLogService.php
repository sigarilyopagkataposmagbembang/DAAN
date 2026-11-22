<?php

declare(strict_types=1);

namespace Daan\Services;

use Daan\Repositories\AuditLogRepository;
use InvalidArgumentException;

final class AuditLogService
{
    public function __construct(private readonly AuditLogRepository $logs)
    {
    }

    public function recordAdminAction(string $action, string $entityType, ?string $entityId = null, array $details = []): void
    {
        $actor = $_SESSION['user'] ?? null;
        if (!is_array($actor) || ($actor['role'] ?? null) !== 'administrator' || !is_string($actor['id'] ?? null)) {
            throw new InvalidArgumentException('An authenticated administrator is required to record an administrative action.');
        }

        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
        if (!is_string($ipAddress) || filter_var($ipAddress, FILTER_VALIDATE_IP) === false) {
            $ipAddress = null;
        }

        $this->logs->record($actor['id'], $action, $entityType, $entityId, $details, $ipAddress);
    }
}
