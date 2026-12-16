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

class ListAbsencesTool implements ToolContract, ToolMetadataContract
{
    use FormatsAbsences;
    use HasStandardizedWriteOperations;
    use ResolvesPeopleTeam;

    public function getName(): string
    {
        return 'people.absences.GET';
    }

    public function getDescription(): string
    {
        return 'GET /people/absences - Listet dokumentierte Abwesenheiten (Filter: employee_id, absence_type_id, Zeitraum from/to als Überschneidung), neueste zuerst.';
    }

    public function getSchema(): array
    {
        return $this->mergeWriteSchema([
            'properties' => [
                'team_id' => $this->teamProperty(),
                'employee_id' => ['type' => 'integer', 'description' => 'Optional: nur dieser Mitarbeiter.'],
                'absence_type_id' => ['type' => 'integer', 'description' => 'Optional: nur dieser Typ.'],
                'from' => ['type' => 'string', 'description' => 'Optional (YYYY-MM-DD): Abwesenheiten, die an/nach diesem Tag enden.'],
                'to' => ['type' => 'string', 'description' => 'Optional (YYYY-MM-DD): Abwesenheiten, die an/vor diesem Tag beginnen.'],
                'limit' => ['type' => 'integer', 'description' => 'Optional. Default 100, max 500.'],
            ],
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

            $q = Absence::forTeam($rootTeamId)->with(['employee', 'type'])->orderByDesc('starts_on')->orderByDesc('id');
            foreach (['employee_id', 'absence_type_id'] as $field) {
                if (!empty($arguments[$field])) {
                    $q->where($field, (int) $arguments[$field]);
                }
            }
            if (!empty($arguments['from'])) {
                $q->whereDate('ends_on', '>=', (string) $arguments['from']);
            }
            if (!empty($arguments['to'])) {
                $q->whereDate('starts_on', '<=', (string) $arguments['to']);
            }

            $limit = max(1, min(500, (int) ($arguments['limit'] ?? 100)));
            $items = $q->limit($limit)->get()->map(fn ($a) => $this->formatAbsence($a))->values()->toArray();

            return ToolResult::success([
                'data' => $items,
                'count' => count($items),
                'team_id' => $resolved['team_id'],
                'root_team_id' => $rootTeamId,
            ]);
        } catch (\Throwable $e) {
            return ToolResult::error('EXECUTION_ERROR', 'Fehler beim Laden der Abwesenheiten: ' . $e->getMessage());
        }
    }

    public function getMetadata(): array
    {
        return [
            'category' => 'read',
            'tags' => ['people', 'absences'],
            'read_only' => true,
            'requires_auth' => true,
            'requires_team' => true,
            'risk_level' => 'safe',
            'idempotent' => true,
        ];
    }
}
