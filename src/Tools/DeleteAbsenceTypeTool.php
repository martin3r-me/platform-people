<?php

namespace Platform\People\Tools;

use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\Core\Tools\Concerns\HasStandardizedWriteOperations;
use Platform\People\Models\AbsenceType;
use Platform\People\Tools\Concerns\FormatsAbsences;
use Platform\People\Tools\Concerns\ResolvesPeopleTeam;

class DeleteAbsenceTypeTool implements ToolContract, ToolMetadataContract
{
    use FormatsAbsences;
    use HasStandardizedWriteOperations;
    use ResolvesPeopleTeam;

    public function getName(): string
    {
        return 'people.absence_types.DELETE';
    }

    public function getDescription(): string
    {
        return 'DELETE /people/absence-types/{id} - Löscht einen Abwesenheitstyp (soft delete). Nur ohne zugeordnete Abwesenheiten, sonst is_active=false setzen.';
    }

    public function getSchema(): array
    {
        return $this->mergeWriteSchema([
            'properties' => [
                'team_id' => $this->teamProperty(),
                'absence_type_id' => ['type' => 'integer', 'description' => 'ID des Typs (ERFORDERLICH).'],
            ],
            'required' => ['absence_type_id'],
        ]);
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        try {
            $resolved = $this->resolveTeamAndRoot($arguments, $context);
            if ($resolved['error']) {
                return $resolved['error'];
            }
            $rootTeamId = (int) $resolved['root_team_id'];

            $type = AbsenceType::forTeam($rootTeamId)->find((int) ($arguments['absence_type_id'] ?? 0));
            if (!$type) {
                return ToolResult::error('NOT_FOUND', 'Abwesenheitstyp nicht gefunden.');
            }
            if ($type->absences()->exists()) {
                return ToolResult::error('VALIDATION_ERROR', 'Typ wird von Abwesenheiten verwendet. Bitte is_active=false setzen.');
            }
            $type->delete();

            return ToolResult::success(['id' => $type->id, 'message' => 'Abwesenheitstyp gelöscht (soft delete).']);
        } catch (\Throwable $e) {
            return ToolResult::error('EXECUTION_ERROR', 'Fehler beim Löschen des Abwesenheitstyps: ' . $e->getMessage());
        }
    }

    public function getMetadata(): array
    {
        return [
            'category' => 'action',
            'tags' => ['people', 'absences', 'delete'],
            'read_only' => false,
            'requires_auth' => true,
            'requires_team' => true,
            'risk_level' => 'write',
            'idempotent' => true,
        ];
    }
}
