<?php

use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::crm')] class extends Component
{
    public function mount(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }

    public function rendering($view): void
    {
        $view->title(__('crm.nav.settings_telegram'));
    }
};
?>

<div class="w-full space-y-6">
    <h2 class="text-2xl font-semibold text-navy-800">{{ __('crm.nav.settings_telegram') }}</h2>

    <livewire:crm.telegram-webhook />
</div>
