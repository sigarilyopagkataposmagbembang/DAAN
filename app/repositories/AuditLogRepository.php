<?php

declare(strict_types=1);

namespace Daan\Repositories;

use PDO;

final class AuditLogRepository
{
    public function __construct(private readonly PDO $database)
    {
    }

    public function record(?string $actorId, string $action, string $entityType, ?string $entityId, array $details, ?string $ipAddress): void
    {
        $statement = $this->database->prepare(
            'INSERT INTO audit_logs (actor_user_id, action, entity_type, entity_id, details, ip_address)
             VALUES (:actor_user_id, :action, :entity_type, :entity_id, CAST(:details AS jsonb), CAST(:ip_address AS inet))'
        );
        $statement->execute([
            'actor_user_id' => $actorId,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'details' => json_encode($details, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
            'ip_address' => $ipAddress,
        ]);
    }
}
