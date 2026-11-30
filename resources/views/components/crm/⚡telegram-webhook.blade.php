<?php

use App\Services\Telegram\TelegramClient;
use Illuminate\Support\Carbon;
use Livewire\Component;

new class extends Component
{
    public string $baseUrl = '';

    /** @var array{url: string, pending_update_count: int, last_error_date: int|null, last_error_message: string|null}|null */
    public ?array $info = null;

    public bool $checked = false;

    public ?string $notice = null;

    public ?string $failure = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->baseUrl = rtrim((string) config('app.url'), '/');
    }

    public function isConfigured(): bool
    {
        return (bool) config('telegram.bot_token') && (string) config('telegram.webhook_secret') !== '';
    }

    public function targetUrl(): string
    {
        return rtrim(trim($this->baseUrl), '/').route('telegram.webhook', absolute: false);
    }

    public function lastErrorAt(): ?string
    {
        $timestamp = $this->info['last_error_date'] ?? null;

        return $timestamp ? Carbon::createFromTimestamp($timestamp, config('app.timezone'))->format('d.m.Y H:i') : null;
    }

    public function check(TelegramClient $telegram): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->reset('notice', 'failure');
        $this->loadInfo($telegram);
    }

    public function register(TelegramClient $telegram): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->reset('notice', 'failure');

        if (! $this->isConfigured()) {
            $this->failure = __('crm.webhook.not_configured');

            return;
        }

        $this->validate(
            ['baseUrl' => ['required', 'url', 'starts_with:https://', 'max:255']],
            ['baseUrl.starts_with' => __('crm.webhook.https_required')],
            ['baseUrl' => __('crm.webhook.base_url')],
        );

        if (! $telegram->setWebhook($this->targetUrl(), (string) config('telegram.webhook_secret'))) {
            $this->failure = $telegram->lastError;

            return;
        }

        $this->loadInfo($telegram);
        $this->notice = __('crm.webhook.registered');
    }

    public function remove(TelegramClient $telegram): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->reset('notice', 'failure');

        if (! $telegram->deleteWebhook()) {
            $this->failure = $telegram->lastError;

            return;
        }

        $this->loadInfo($telegram);
        $this->notice = __('crm.webhook.removed');
    }

    private function loadInfo(TelegramClient $telegram): void
    {
        $this->info = $telegram->webhookInfo();
        $this->checked = true;

        if ($this->info === null) {
            $this->failure = $telegram->lastError;
        }
    }
};
?>

<section class="crm-card space-y-4 p-5" @if ($this->isConfigured()) wire:init="check" @endif>
    <div>
        <h3 class="font-semibold text-navy-800">{{ __('crm.webhook.title') }}</h3>
        <p class="mt-1 text-sm text-navy-600">{{ __('crm.webhook.text') }}</p>
    </div>

    @if (! $this->isConfigured())
        <p class="rounded-xl bg-red-50 p-4 text-sm text-red-700">{{ __('crm.webhook.not_configured') }}</p>
    @else
        <div class="rounded-xl bg-navy-50 p-4 text-sm">
            @if (! $checked)
                <p class="text-navy-600">{{ __('crm.webhook.checking') }}</p>
            @elseif ($info === null)
                <p class="text-navy-600">{{ __('crm.webhook.unknown') }}</p>
            @else
                <dl class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <dt class="text-navy-600">{{ __('crm.webhook.status') }}:</dt>
                        <dd>
                            @if ($info['url'] === '')
                                <span class="crm-badge bg-red-100 text-red-700">{{ __('crm.webhook.status_off') }}</span>
                            @elseif ($info['url'] === $this->targetUrl())
                                <span class="crm-badge bg-green-100 text-green-700">{{ __('crm.webhook.status_on') }}</span>
                            @else
                                <span class="crm-badge bg-gold-300/40 text-crust-700">{{ __('crm.webhook.status_other') }}</span>
                            @endif
                        </dd>
                    </div>
                    @if ($info['url'] !== '')
                        <div>
                            <dt class="text-navy-600">{{ __('crm.webhook.current_url') }}:</dt>
                            <dd class="break-all font-mono text-xs text-navy-900">{{ $info['url'] }}</dd>
                        </div>
                    @endif
                    <div class="flex flex-wrap gap-2">
                        <dt class="text-navy-600">{{ __('crm.webhook.pending') }}:</dt>
                        <dd class="font-medium text-navy-800">{{ $info['pending_update_count'] }}</dd>
                    </div>
                    @if ($info['last_error_message'])
                        <div>
                            <dt class="text-navy-600">{{ __('crm.webhook.last_error') }}:</dt>
                            <dd class="text-red-700">{{ $info['last_error_message'] }}@if ($this->lastErrorAt()) ({{ $this->lastErrorAt() }})@endif</dd>
                        </div>
                    @endif
                </dl>
            @endif
        </div>

        <form wire:submit="register" class="space-y-2">
            <label for="webhook-base-url" class="block text-sm font-medium text-navy-800">{{ __('crm.webhook.base_url') }}</label>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start">
                <div class="flex-1">
                    <input id="webhook-base-url" type="url" wire:model="baseUrl" placeholder="https://orders.example.uz" class="crm-input">
                    @error('baseUrl')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit" class="crm-btn-primary" wire:loading.attr="disabled" wire:target="register">{{ __('crm.webhook.register') }}</button>
            </div>
            <p class="text-xs text-navy-600">{{ __('crm.webhook.base_url_hint') }}</p>
        </form>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" wire:click="check" class="crm-btn-ghost" wire:loading.attr="disabled" wire:target="check">{{ __('crm.webhook.check') }}</button>
            @if ($info !== null && $info['url'] !== '')
                <x-crm.confirm action="remove" :message="__('crm.webhook.remove_confirm')" danger class="crm-btn-ghost text-red-600">{{ __('crm.webhook.remove') }}</x-crm.confirm>
            @endif
            <span wire:loading wire:target="check, register, remove" class="text-xs text-navy-600">{{ __('crm.webhook.checking') }}</span>
        </div>
    @endif

    @if ($notice)
        <p class="rounded-xl bg-green-50 p-4 text-sm text-green-700">{{ $notice }}</p>
    @endif

    @if ($failure)
        <p class="break-words rounded-xl bg-red-50 p-4 text-sm text-red-700">{{ $failure }}</p>
    @endif
</section>
