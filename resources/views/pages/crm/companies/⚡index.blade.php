<?php

use App\Models\Company;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts::crm')] class extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $code = '';

    public string $fullName = '';

    public string $inn = '';

    public string $contact = '';

    public string $name = '';

    public string $notes = '';

    public int $orderDaysAhead = 7;

    public bool $nextDayEnabled = true;

    public string $nextDayFrom = '21:00';

    public function rendering($view): void
    {
        $view->title(__('crm.companies.title'));
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    /**
     * @return LengthAwarePaginator<int, Company>
     */
    #[Computed]
    public function companies(): LengthAwarePaginator
    {
        $like = '%'.addcslashes(trim($this->search), '%_\\').'%';

        return Company::query()
            ->withCount(['locations', 'employees', 'items'])
            ->when(trim($this->search) !== '', fn ($query) => $query->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('full_name', 'like', $like)->orWhere('inn', 'like', $like)->orWhere('code', trim($this->search))))
            ->orderBy('name')
            ->paginate(15);
    }

    public function create(): void
    {
        $this->reset('editingId', 'code', 'fullName', 'inn', 'contact', 'name', 'notes', 'orderDaysAhead', 'nextDayEnabled', 'nextDayFrom');
        $this->resetValidation();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $company = Company::query()->findOrFail($id);

        $this->resetValidation();
        $this->editingId = $company->id;
        $this->code = (string) $company->code;
        $this->fullName = (string) $company->full_name;
        $this->inn = (string) $company->inn;
        $this->contact = (string) $company->contact;
        $this->name = $company->name;
        $this->notes = (string) $company->notes;
        $this->orderDaysAhead = $company->order_days_ahead;
        $this->nextDayEnabled = $company->next_day_enabled;
        $this->nextDayFrom = $company->next_day_from;
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
    }

    public function save(): void
    {
        $this->code = trim($this->code);
        $this->inn = trim($this->inn);

        $data = $this->validate([
            'code' => ['nullable', 'integer', 'min:1', Rule::unique('companies', 'code')->ignore($this->editingId)],
            'fullName' => ['nullable', 'string', 'max:255'],
            'inn' => ['nullable', 'string', 'max:20'],
            'contact' => ['nullable', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255', Rule::unique('companies', 'name')->ignore($this->editingId)],
            'notes' => ['nullable', 'string', 'max:2000'],
            'orderDaysAhead' => ['required', 'integer', 'between:0,60'],
            'nextDayEnabled' => ['boolean'],
            'nextDayFrom' => ['required', 'date_format:H:i'],
        ]);

        $data = [
            'code' => $data['code'] ?: null,
            'full_name' => trim((string) $data['fullName']) ?: null,
            'inn' => $data['inn'] ?: null,
            'contact' => trim((string) $data['contact']) ?: null,
            'name' => $data['name'],
            'notes' => $data['notes'] ?: null,
            'order_days_ahead' => $data['orderDaysAhead'],
            'next_day_enabled' => $data['nextDayEnabled'],
            'next_day_from' => $data['nextDayFrom'],
        ];

        if ($this->editingId) {
            Company::query()->findOrFail($this->editingId)->update($data);
        } else {
            Company::query()->create($data);
        }

        $this->showForm = false;
        $this->dispatch('notify', message: __('crm.common.saved'));
    }

    public function toggleActive(int $id): void
    {
        $company = Company::query()->findOrFail($id);
        $company->update(['is_active' => ! $company->is_active]);
    }
};
?>

<div class="w-full space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <h2 class="text-2xl font-semibold text-navy-800">{{ __('crm.companies.title') }}</h2>
        <button type="button" wire:click="create" class="crm-btn-gold">
            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
            {{ __('crm.companies.add') }}
        </button>
    </div>

    <input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('crm.companies.search') }}" class="crm-input max-w-md">

    <div class="crm-card overflow-hidden">
        @if ($this->companies->isEmpty())
            <p class="p-10 text-center text-navy-600">{{ __('crm.companies.empty') }}</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-navy-100">
                    <thead class="bg-navy-50/60">
                        <tr>
                            <th class="crm-th">{{ __('crm.common.name') }}</th>
                            <th class="crm-th">{{ __('crm.companies.locations') }}</th>
                            <th class="crm-th">{{ __('crm.companies.employees') }}</th>
                            <th class="crm-th">{{ __('crm.companies.items') }}</th>
                            <th class="crm-th">{{ __('crm.common.status') }}</th>
                            <th class="crm-th text-right">{{ __('crm.common.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-navy-100">
                        @foreach ($this->companies as $company)
                            <tr wire:key="company-{{ $company->id }}" class="hover:bg-navy-50/40">
                                <td class="crm-td font-medium">
                                    <a href="{{ route('crm.companies.show', $company) }}" wire:navigate class="text-navy-800 hover:text-gold-600">{{ $company->name }}</a>
                                    @if ($company->full_name)
                                        <span class="block text-xs font-normal text-navy-600">{{ $company->full_name }}</span>
                                    @endif
                                    @if ($company->code || $company->inn)
                                        <span class="block font-mono text-xs font-normal text-navy-600">
                                            @if ($company->code)1C #{{ $company->code }}@endif
                                            @if ($company->inn){{ __('crm.companies.inn') }} {{ $company->inn }}@endif
                                        </span>
                                    @endif
                                </td>
                                <td class="crm-td">{{ $company->locations_count }}</td>
                                <td class="crm-td">{{ $company->employees_count }}</td>
                                <td class="crm-td">{{ $company->items_count }}</td>
                                <td class="crm-td">
                                    <span @class(['crm-badge', 'bg-emerald-100 text-emerald-700' => $company->is_active, 'bg-navy-100 text-navy-600' => ! $company->is_active])>
                                        {{ $company->is_active ? __('crm.common.active') : __('crm.common.inactive') }}
                                    </span>
                                </td>
                                <td class="crm-td">
                                    <div class="flex justify-end gap-1">
                                        <a href="{{ route('crm.companies.show', $company) }}" wire:navigate class="crm-btn-ghost">{{ __('crm.companies.open') }}</a>
                                        <button type="button" wire:click="edit({{ $company->id }})" class="crm-btn-ghost">{{ __('crm.common.edit') }}</button>
                                        <button type="button" wire:click="toggleActive({{ $company->id }})" class="crm-btn-ghost">
                                            {{ $company->is_active ? __('crm.common.deactivate') : __('crm.common.activate') }}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{ $this->companies->links() }}

    @if ($showForm)
        <x-crm.modal :title="$editingId ? __('crm.companies.edit') : __('crm.companies.add')">
            <form wire:submit="save" class="space-y-4">
                <x-crm.field name="name" :label="__('crm.common.name')">
                    <input id="name" type="text" wire:model="name" class="crm-input" autofocus>
                </x-crm.field>
                <x-crm.field name="fullName" :label="__('crm.companies.full_name')">
                    <input id="fullName" type="text" wire:model="fullName" class="crm-input">
                </x-crm.field>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-crm.field name="code" :label="__('crm.companies.code')" :hint="__('crm.companies.code_hint')">
                        <input id="code" type="text" inputmode="numeric" wire:model="code" class="crm-input font-mono">
                    </x-crm.field>
                    <x-crm.field name="inn" :label="__('crm.companies.inn')">
                        <input id="inn" type="text" inputmode="numeric" wire:model="inn" class="crm-input font-mono">
                    </x-crm.field>
                </div>
                <x-crm.field name="contact" :label="__('crm.companies.contact')">
                    <input id="contact" type="text" wire:model="contact" class="crm-input">
                </x-crm.field>
                <x-crm.field name="notes" :label="__('crm.common.notes')">
                    <textarea id="notes" wire:model="notes" rows="3" class="crm-input"></textarea>
                </x-crm.field>
                <x-crm.field name="orderDaysAhead" :label="__('crm.companies.days_ahead')" :hint="__('crm.companies.days_ahead_hint')">
                    <input id="orderDaysAhead" type="number" min="0" max="60" wire:model="orderDaysAhead" class="crm-input">
                </x-crm.field>
                <div class="space-y-3 rounded-xl bg-navy-50/60 p-4">
                    <label class="flex items-center gap-2 text-sm font-medium text-navy-800">
                        <input type="checkbox" wire:model.live="nextDayEnabled" class="rounded border-navy-200 text-gold-500 focus:ring-gold-400">
                        {{ __('crm.companies.next_day_enabled') }}
                    </label>
                    @if ($nextDayEnabled)
                        <x-crm.field name="nextDayFrom" :label="__('crm.companies.next_day_from')" :hint="__('crm.companies.next_day_hint')">
                            <input id="nextDayFrom" type="time" wire:model="nextDayFrom" class="crm-input">
                        </x-crm.field>
                    @endif
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="closeForm" class="crm-btn-secondary">{{ __('crm.common.cancel') }}</button>
                    <button type="submit" class="crm-btn-primary">{{ __('crm.common.save') }}</button>
                </div>
            </form>
        </x-crm.modal>
    @endif
</div>
