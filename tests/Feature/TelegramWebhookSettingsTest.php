<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class TelegramWebhookSettingsTest extends TestCase
{
    use RefreshDatabase;

    private const string TARGET = 'https://orders.example.uz/telegram/webhook';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.url' => 'https://orders.example.uz',
            'telegram.bot_token' => 'TEST-TOKEN',
            'telegram.webhook_secret' => 's3cret-value',
        ]);
    }

    /**
     * @param  array<string, mixed>  $info
     */
    private function fakeTelegram(array $info = []): void
    {
        Http::fake([
            'api.telegram.org/*/getWebhookInfo' => Http::response(['ok' => true, 'result' => $info + ['url' => '', 'pending_update_count' => 0]]),
            'api.telegram.org/*' => Http::response(['ok' => true, 'result' => true]),
        ]);
    }

    public function test_only_admins_can_use_the_webhook_tool(): void
    {
        $this->fakeTelegram();
        $this->actingAs(User::factory()->create());

        Livewire::test('crm.telegram-webhook')->assertForbidden();

        Http::assertNothingSent();
    }

    public function test_telegram_settings_page_shows_the_webhook_tool_to_admins_only(): void
    {
        $this->fakeTelegram();

        $this->actingAs(User::factory()->create());
        $this->get(route('crm.settings.telegram'))->assertForbidden();

        $this->actingAs(User::factory()->admin()->create());
        $this->get(route('crm.settings.telegram'))->assertOk()->assertSee(__('crm.webhook.title'));
        $this->get(route('crm.settings'))->assertOk()
            ->assertDontSee(__('crm.webhook.title'))
            ->assertSee(route('crm.settings.telegram'));
    }

    public function test_admin_sees_the_current_webhook_state(): void
    {
        $this->fakeTelegram([
            'url' => self::TARGET,
            'pending_update_count' => 3,
            'last_error_date' => 1795000000,
            'last_error_message' => 'Wrong response from the webhook: 500 Internal Server Error',
        ]);
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test('crm.telegram-webhook')
            ->call('check')
            ->assertSet('info.url', self::TARGET)
            ->assertSee(__('crm.webhook.status_on'))
            ->assertSee('Wrong response from the webhook: 500 Internal Server Error')
            ->assertDontSee('TEST-TOKEN')
            ->assertDontSee('s3cret-value');
    }

    public function test_admin_registers_the_webhook_with_the_secret(): void
    {
        $this->fakeTelegram(['url' => self::TARGET]);
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test('crm.telegram-webhook')
            ->set('baseUrl', 'https://orders.example.uz/')
            ->call('register')
            ->assertHasNoErrors()
            ->assertSet('notice', __('crm.webhook.registered'))
            ->assertSet('info.url', self::TARGET);

        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/botTEST-TOKEN/setWebhook')
            && $request['url'] === self::TARGET
            && $request['secret_token'] === 's3cret-value');
    }

    public function test_webhook_address_must_be_https(): void
    {
        $this->fakeTelegram();
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test('crm.telegram-webhook')
            ->set('baseUrl', 'http://orders.example.uz')
            ->call('register')
            ->assertHasErrors('baseUrl');

        Http::assertNothingSent();
    }

    public function test_webhook_cannot_be_registered_without_token_and_secret(): void
    {
        $this->fakeTelegram();
        config(['telegram.webhook_secret' => null]);
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test('crm.telegram-webhook')
            ->assertSee(__('crm.webhook.not_configured'))
            ->call('register')
            ->assertSet('failure', __('crm.webhook.not_configured'));

        Http::assertNothingSent();
    }

    public function test_admin_removes_the_webhook(): void
    {
        $this->fakeTelegram();
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test('crm.telegram-webhook')
            ->call('remove')
            ->assertSet('notice', __('crm.webhook.removed'))
            ->assertSet('info.url', '')
            ->assertSee(__('crm.webhook.status_off'));

        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/deleteWebhook'));
    }

    public function test_telegram_rejection_is_shown_to_the_admin(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(
            ['ok' => false, 'error_code' => 400, 'description' => 'Bad Request: bad webhook: Failed to resolve host'],
            400,
        )]);
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test('crm.telegram-webhook')
            ->call('register')
            ->assertSet('notice', null)
            ->assertSee('Failed to resolve host');
    }
}
