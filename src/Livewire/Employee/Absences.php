<?php

namespace Platform\People\Livewire\Employee;

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Platform\People\Models\Absence;
use Platform\People\Models\AbsenceType;
use Platform\People\Models\Employee;

/**
 * Karte „Abwesenheiten" im Mitarbeiter-Steckbrief (V1: dokumentieren, kein Workflow, keine Krankheitsgründe).
 */
class Absences extends Component
{
    #[Locked]
    public int $employeeId;

    public bool $showModal = false;
    public ?int $editingId = null;
    public array $form = [];

    public function mount(int $employeeId): void
    {
        $this->employeeId = $this->employee()->id;
        $this->form = $this->emptyForm();
    }

    protected function teamId(): int
    {
        return (int) Auth::user()->currentTeam->id;
    }

    protected function employee(?int $id = null): Employee
    {
        return Employee::forTeam($this->teamId())->findOrFail($id ?? $this->employeeId);
    }

    protected function emptyForm(): array
    {
        return ['absence_type_id' => '', 'starts_on' => '', 'ends_on' => '', 'half_day_start' => false, 'half_day_end' => false, 'note' => ''];
    }

    public function openCreate(): void
    {
        $this->editingId = null;
        $this->form = $this->emptyForm();
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $a = Absence::forTeam($this->teamId())->where('employee_id', $this->employeeId)->findOrFail($id);
        $this->editingId = $id;
        $this->form = [
            'absence_type_id' => (string) $a->absence_type_id,
            'starts_on'       => $a->starts_on->toDateString(),
            'ends_on'         => $a->ends_on->toDateString(),
            'half_day_start'  => (bool) $a->half_day_start,
            'half_day_end'    => (bool) $a->half_day_end,
            'note'            => $a->note ?? '',
        ];
        $this->showModal = true;
    }

    public function save(): void
    {
        $teamId = $this->teamId();
        $this->validate([
            'form.absence_type_id' => 'required|integer',
            'form.starts_on'       => 'required|date',
            'form.ends_on'         => 'nullable|date|after_or_equal:form.starts_on',
            'form.note'            => 'nullable|string|max:1000',
        ]);
        abort_unless(AbsenceType::forTeam($teamId)->where('id', (int) $this->form['absence_type_id'])->exists(), 422);

        $data = [
            'team_id'         => $teamId,
            'employee_id'     => $this->employeeId,
            'absence_type_id' => (int) $this->form['absence_type_id'],
            'starts_on'       => $this->form['starts_on'],
            'ends_on'         => $this->form['ends_on'] ?: $this->form['starts_on'],
            'half_day_start'  => (bool) $this->form['half_day_start'],
            'half_day_end'    => (bool) $this->form['half_day_end'],
            'note'            => trim((string) $this->form['note']) ?: null,
        ];

        if ($this->editingId) {
            Absence::forTeam($teamId)->where('employee_id', $this->employeeId)->where('id', $this->editingId)->firstOrFail()->update($data);
        } else {
            Absence::create($data);
        }

        $this->showModal = false;
        $this->editingId = null;
        $this->dispatch('toast', message: 'Gespeichert');
    }

    public function delete(int $id): void
    {
        Absence::forTeam($this->teamId())->where('employee_id', $this->employeeId)->where('id', $id)->firstOrFail()->delete();
        $this->dispatch('toast', message: 'Gelöscht');
    }

    public function render()
    {
        $teamId = $this->teamId();
        AbsenceType::ensureDefaults($teamId);

        return view('people::livewire.employee.absences', [
            'absences' => Absence::forTeam($teamId)->where('employee_id', $this->employeeId)->with('type')->orderByDesc('starts_on')->limit(50)->get(),
            'types'    => AbsenceType::forTeam($teamId)->active()->orderBy('sort_order')->orderBy('name')
                ->get()->map(fn ($t) => ['value' => (string) $t->id, 'label' => $t->name])->all(),
        ]);
    }
}
