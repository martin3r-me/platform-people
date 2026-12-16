<?php

namespace Platform\People\Tools;

use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\Core\Tools\Concerns\HasStandardizedWriteOperations;
use Platform\People\Models\Absence;
use Platform\People\Tools\Concerns\FormatsAbsences;
use Platform\People\Tools\Concerns\ResolvesPeopleTeam;

class DeleteAbsenceTool implements ToolContract, ToolMetadataContract
{
    use FormatsAbsences;
    use HasStandardizedWriteOperations;
    use ResolvesPeopleTeam;

    public function getName(): string
    {
        return 'people.absences.DELETE';
    }

    public function getDescription(): string
    {
        return 'DELETE /people/absences/{id} - Löscht eine Abwesenheit (soft delete).';
    }

    public function getSchema(): array
    {
        return $this->mergeWriteSchema([
            'properties' => [
                'team_id' => $this->teamProperty(),
                'absence_id' => ['type' => 'integer', 'description' => 'ID der Abwesenheit (ERFORDERLICH).'],
            ],
            'required' => ['absence_id'],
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

            $absence = Absence::forTeam($rootTeamId)->find((int) ($arguments['absence_id'] ?? 0));
            if (!$absence) {
                return ToolResult::error('NOT_FOUND', 'Abwesenheit nicht gefunden.');
            }
            $absence->delete();

            return ToolResult::success(['id' => $absence->id, 'message' => 'Abwesenheit gelöscht (soft delete).']);
        } catch (\Throwable $e) {
            return ToolResult::error('EXECUTION_ERROR', 'Fehler beim Löschen der Abwesenheit: ' . $e->getMessage());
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
