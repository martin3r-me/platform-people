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

class UpdateAbsenceTypeTool implements ToolContract, ToolMetadataContract
{
    use FormatsAbsences;
    use HasStandardizedWriteOperations;
    use ResolvesPeopleTeam;

    public function getName(): string
    {
        return 'people.absence_types.PATCH';
    }

    public function getDescription(): string
    {
        return 'PATCH /people/absence-types/{id} - Benennt einen Abwesenheitstyp um, sortiert oder (de)aktiviert ihn.';
    }

    public function getSchema(): array
    {
        return $this->mergeWriteSchema([
            'properties' => [
                'team_id' => $this->teamProperty(),
                'absence_type_id' => ['type' => 'integer', 'description' => 'ID des Typs (ERFORDERLICH). Nutze people.absence_types.GET.'],
                'name' => ['type' => 'string', 'description' => 'Optional: neuer Name.'],
                'sort_order' => ['type' => 'integer', 'description' => 'Optional: Sortierung.'],
                'is_active' => ['type' => 'boolean', 'description' => 'Optional: aktiv/inaktiv.'],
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

            $update = [];
            if (array_key_exists('name', $arguments)) {
                $name = trim((string) $arguments['name']);
                if ($name === '') {
                    return ToolResult::error('VALIDATION_ERROR', 'name darf nicht leer sein.');
                }
                if (AbsenceType::forTeam($rootTeamId)->where('name', $name)->where('id', '!=', $type->id)->exists()) {
                    return ToolResult::error('VALIDATION_ERROR', "Abwesenheitstyp '{$name}' existiert bereits.");
                }
                $update['name'] = $name;
            }
            if (array_key_exists('sort_order', $arguments)) {
                $update['sort_order'] = (int) $arguments['sort_order'];
            }
            if (array_key_exists('is_active', $arguments)) {
                $update['is_active'] = (bool) $arguments['is_active'];
            }
            if ($update) {
                $type->update($update);
            }
            $type->refresh();

            return ToolResult::success($this->formatType($type) + ['message' => 'Abwesenheitstyp aktualisiert.']);
        } catch (\Throwable $e) {
            return ToolResult::error('EXECUTION_ERROR', 'Fehler beim Aktualisieren des Abwesenheitstyps: ' . $e->getMessage());
        }
    }

    public function getMetadata(): array
    {
        return [
            'category' => 'action',
            'tags' => ['people', 'absences', 'update'],
            'read_only' => false,
            'requires_auth' => true,
            'requires_team' => true,
            'risk_level' => 'write',
            'idempotent' => true,
        ];
    }
}
