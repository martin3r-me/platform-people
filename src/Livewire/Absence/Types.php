<?php

namespace Platform\People\Livewire\Absence;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Platform\People\Models\AbsenceType;

/**
 * Settings: Abwesenheitstypen (Urlaub, krank, Kind krank …) als Lookup pflegen.
 */
class Types extends Component
{
    public bool $showModal = false;
    public ?int $editingId = null;
    public array $form = ['name' => '', 'sort_order' => '', 'is_active' => true];

    protected function teamId(): int
    {
        return (int) Auth::user()->currentTeam->id;
    }

    public function openCreate(): void
    {
        $this->editingId = null;
        $this->form = ['name' => '', 'sort_order' => '', 'is_active' => true];
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $t = AbsenceType::forTeam($this->teamId())->findOrFail($id);
        $this->editingId = $id;
        $this->form = ['name' => $t->name, 'sort_order' => (string) $t->sort_order, 'is_active' => (bool) $t->is_active];
        $this->showModal = true;
    }

    public function save(): void
    {
        $teamId = $this->teamId();
        $this->validate([
            'form.name'       => 'required|string|max:100',
            'form.sort_order' => 'nullable|integer|min:0|max:65000',
        ]);
        $name = trim($this->form['name']);
        $dup = AbsenceType::forTeam($teamId)->where('name', $name)->when($this->editingId, fn ($q) => $q->where('id', '!=', $this->editingId))->exists();
        if ($dup) {
            $this->addError('form.name', 'Diesen Typ gibt es schon.');

            return;
        }

        $data = [
            'team_id'    => $teamId,
            'name'       => $name,
            'sort_order' => $this->form['sort_order'] !== '' ? (int) $this->form['sort_order'] : (int) AbsenceType::forTeam($teamId)->max('sort_order') + 10,
            'is_active'  => (bool) $this->form['is_active'],
        ];

        if ($this->editingId) {
            AbsenceType::forTeam($teamId)->findOrFail($this->editingId)->update($data);
        } else {
            AbsenceType::create($data);
        }
        $this->showModal = false;
        $this->editingId = null;
        $this->dispatch('toast', message: 'Gespeichert');
    }

    public function delete(int $id): void
    {
        $t = AbsenceType::forTeam($this->teamId())->findOrFail($id);
        if ($t->absences()->exists()) {
            $this->dispatch('toast', message: 'Typ wird verwendet — bitte deaktivieren statt löschen');

            return;
        }
        $t->delete();
        $this->dispatch('toast', message: 'Gelöscht');
    }

    public function render()
    {
        $teamId = $this->teamId();
        AbsenceType::ensureDefaults($teamId);

        return view('people::livewire.absence.types', [
            'types' => AbsenceType::forTeam($teamId)->withCount('absences')->orderBy('sort_order')->orderBy('name')->get(),
        ])->layout('platform::layouts.app');
    }
}
