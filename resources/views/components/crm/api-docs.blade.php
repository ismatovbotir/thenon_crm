{{-- API reference for integrators (1C): how to authorize, then every method with its parameters and examples. --}}
@php
    $json = fn (array $data): string => json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    $order = [
        'id' => 1254,
        'uuid' => '0193a1b2-7c3d-7e4f-8a5b-6c7d8e9f0a1b',
        'one_c_number' => null,
        'preview_url' => url('/o/0193a1b2-7c3d-7e4f-8a5b-6c7d8e9f0a1b'),
        'date' => '2026-12-01',
        'status' => 'accepted',
        'company' => ['id' => 3, 'code' => 1045, 'name' => 'Burger House', 'inn' => '301234567'],
        'location' => ['id' => 12, 'name' => 'Chilonzor'],
        'completed_at' => '2026-11-30T18:42:10+05:00',
        'delivered_at' => null,
        'admin_notified_at' => '2026-11-30T18:42:11+05:00',
        'synced_1c_at' => null,
        'updated_at' => '2026-11-30T19:05:00+05:00',
        'lines' => [[
            'item_code' => '00000101',
            'name_ru' => 'Лепёшка',
            'name_uz' => 'Non',
            'unit' => 'pcs',
            'quantity' => 60,
            'is_active' => true,
            'comment' => null,
            'price' => 2500,
            'total' => 150000,
        ]],
    ];

    $endpoints = [
        [
            'key' => 'orders',
            'method' => 'GET',
            'path' => '/api/v1/orders',
            'example' => '/api/v1/orders?pending_1c=1',
            'params' => [
                ['date', 'date', false], ['from', 'date', false], ['to', 'date', false], ['status', 'string', false],
                ['company_id', 'integer', false], ['location_id', 'integer', false], ['updated_since', 'datetime', false],
                ['pending_1c', 'boolean', false], ['per_page', 'integer', false], ['page', 'integer', false],
            ],
            'request' => null,
            'response' => [
                'data' => [$order],
                'links' => ['first' => url('/api/v1/orders?page=1'), 'last' => url('/api/v1/orders?page=1'), 'prev' => null, 'next' => null],
                'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 100, 'total' => 1],
            ],
        ],
        [
            'key' => 'summary',
            'method' => 'GET',
            'path' => '/api/v1/summary',
            'example' => '/api/v1/summary?date=2026-12-01',
            'params' => [['date', 'date', false], ['from', 'date', false], ['to', 'date', false], ['company_id', 'integer', false]],
            'request' => null,
            'response' => ['data' => [
                'from' => '2026-12-01',
                'to' => '2026-12-01',
                'items' => [['item_code' => '00000101', 'name_ru' => 'Лепёшка', 'name_uz' => 'Non', 'unit' => 'pcs', 'quantity' => 480, 'locations' => 7]],
            ]],
        ],
        [
            'key' => 'items',
            'method' => 'POST',
            'path' => '/api/v1/1c/items',
            'params' => [
                ['items', 'array', true], ['items[].code', 'string', true], ['items[].name', 'string', true],
                ['items[].full_name', 'string', false], ['items[].retail_price', 'number', false],
            ],
            'request' => ['items' => [
                ['code' => '00000101', 'name' => 'Лепёшка', 'full_name' => 'Лепёшка замороженная 200 г', 'retail_price' => 2500],
                ['code' => '00000102', 'name' => 'Булочка', 'full_name' => '', 'retail_price' => null],
            ]],
            'response' => ['data' => ['created' => 1, 'updated' => 1]],
        ],
        [
            'key' => 'companies',
            'method' => 'POST',
            'path' => '/api/v1/1c/companies',
            'params' => [
                ['companies', 'array', true], ['companies[].code', 'integer', true], ['companies[].name', 'string', true],
                ['companies[].full_name', 'string', false], ['companies[].inn', 'string', false], ['companies[].contact', 'string', false],
            ],
            'request' => ['companies' => [
                ['code' => 1045, 'name' => 'Burger House', 'full_name' => 'ООО «Burger House»', 'inn' => '301234567', 'contact' => '+998 90 123 45 67, Али'],
                ['code' => 1046, 'name' => 'Pizza Mia', 'full_name' => '', 'inn' => '', 'contact' => ''],
            ]],
            'response' => ['data' => ['created' => 1, 'updated' => 1]],
        ],
        [
            'key' => 'order',
            'method' => 'POST',
            'path' => '/api/v1/1c/orders/{uuid}',
            'params' => [
                ['uuid', 'string', true], ['one_c_number', 'string', true], ['lines', 'array', false], ['lines[].item_code', 'string', true],
                ['lines[].quantity', 'integer', true], ['lines[].price', 'number', false], ['lines[].is_active', 'boolean', false],
                ['lines[].comment', 'string', false],
            ],
            'request' => ['one_c_number' => 'НФ-000777', 'lines' => [
                ['item_code' => '00000101', 'quantity' => 50, 'price' => 2500, 'is_active' => true, 'comment' => null],
            ]],
            'response' => ['data' => ['one_c_number' => 'НФ-000777', 'synced_1c_at' => '2026-11-30T19:10:00+05:00'] + $order],
        ],
    ];

    $code = 'overflow-x-auto rounded-lg bg-navy-950 p-3 font-mono text-xs leading-relaxed text-navy-50';
@endphp

<section class="crm-card space-y-4 p-5">
    <div>
        <h3 class="font-semibold text-navy-800">{{ __('api_docs.auth.title') }}</h3>
        <p class="mt-1 text-sm text-navy-600">{{ __('api_docs.auth.text') }}</p>
    </div>

    <ol class="list-decimal space-y-1 pl-5 text-sm text-navy-800">
        @foreach (__('api_docs.auth.steps') as $index => $step)
            <li wire:key="auth-step-{{ $index }}">{{ $step }}</li>
        @endforeach
    </ol>

    <div>
        <p class="text-sm font-medium text-navy-800">{{ __('api_docs.auth.headers') }}</p>
        <pre class="{{ $code }} mt-2">Authorization: Bearer thenon_xxxxxxxxxxxxxxxxxxxxxxxx
Accept: application/json
Content-Type: application/json</pre>
    </div>

    <div>
        <p class="text-sm font-medium text-navy-800">{{ __('api_docs.auth.example') }}</p>
        <pre class="{{ $code }} mt-2">curl "{{ url('/api/v1/orders') }}?pending_1c=1" \
  -H "Authorization: Bearer thenon_xxxxxxxxxxxxxxxxxxxxxxxx" \
  -H "Accept: application/json"</pre>
    </div>

    <ul class="list-disc space-y-1 pl-5 text-sm text-navy-600">
        @foreach (__('api_docs.auth.notes') as $index => $note)
            <li wire:key="auth-note-{{ $index }}">{{ $note }}</li>
        @endforeach
    </ul>
</section>

<section class="crm-card p-5">
    <h3 class="font-semibold text-navy-800">{{ __('crm.settings.endpoints') }}</h3>
    <p class="mt-1 text-sm text-navy-600">{{ __('api_docs.methods_text') }}</p>

    <div class="mt-3 rounded-xl bg-navy-50 p-4">
        <p class="text-sm text-navy-800">{{ __('api_docs.swagger.text') }}</p>
        <div class="mt-3 flex flex-wrap gap-2">
            <a href="{{ route('crm.settings.api-docs') }}" target="_blank" rel="noopener" class="crm-btn-primary">{{ __('api_docs.swagger.open') }}</a>
            <a href="{{ route('crm.settings.api-docs.spec') }}" download="the-non-openapi.yaml" class="crm-btn-secondary">{{ __('api_docs.swagger.download') }}</a>
        </div>
    </div>

    <div class="mt-3 divide-y divide-navy-100">
        @foreach ($endpoints as $endpoint)
            <details wire:key="endpoint-{{ $endpoint['key'] }}" class="group py-3 first:pt-0 last:pb-0">
                <summary class="cursor-pointer list-none">
                    <span class="flex items-start justify-between gap-3">
                        <span class="min-w-0">
                            <span class="block font-medium text-navy-800">{{ __('crm.settings.endpoint_'.$endpoint['key']) }}</span>
                            <span class="mt-1 block break-all font-mono text-xs text-navy-800">
                                <span @class(['crm-badge mr-1', 'bg-emerald-100 text-emerald-700' => $endpoint['method'] === 'GET', 'bg-gold-300/40 text-crust-700' => $endpoint['method'] === 'POST'])>{{ $endpoint['method'] }}</span>{{ url($endpoint['path']) }}
                            </span>
                        </span>
                        <svg class="mt-1 size-4 shrink-0 text-navy-600 transition group-open:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/></svg>
                    </span>
                    <span class="mt-1 block text-sm text-navy-600">{{ __('crm.settings.endpoint_'.$endpoint['key'].'_text') }}</span>
                </summary>

                <div class="mt-4 space-y-4">
                    <div>
                        <p class="text-sm font-medium text-navy-800">{{ __('api_docs.labels.'.($endpoint['method'] === 'GET' ? 'query' : 'body')) }}</p>
                        <div class="mt-2 overflow-x-auto">
                            <table class="min-w-full divide-y divide-navy-100 text-sm">
                                <thead>
                                    <tr class="text-left text-xs uppercase tracking-wide text-navy-600">
                                        <th class="py-2 pr-4 font-semibold">{{ __('api_docs.labels.field') }}</th>
                                        <th class="py-2 pr-4 font-semibold">{{ __('api_docs.labels.type') }}</th>
                                        <th class="py-2 pr-4 font-semibold">{{ __('api_docs.labels.required') }}</th>
                                        <th class="py-2 font-semibold">{{ __('api_docs.labels.description') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-navy-100">
                                    @foreach ($endpoint['params'] as [$name, $type, $required])
                                        <tr wire:key="param-{{ $endpoint['key'] }}-{{ $name }}" class="align-top">
                                            <td class="whitespace-nowrap py-2 pr-4 font-mono text-xs text-navy-900">{{ $name }}</td>
                                            <td class="whitespace-nowrap py-2 pr-4 font-mono text-xs text-navy-600">{{ $type }}</td>
                                            <td class="whitespace-nowrap py-2 pr-4 text-navy-800">{{ $required ? __('api_docs.labels.yes') : __('api_docs.labels.no') }}</td>
                                            <td class="py-2 text-navy-600">{{ __('api_docs.params.'.$endpoint['key'])[$name] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div>
                        <p class="text-sm font-medium text-navy-800">{{ __('api_docs.labels.request') }}</p>
                        <pre class="{{ $code }} mt-2">{{ $endpoint['method'] }} {{ url($endpoint['example'] ?? str_replace('{uuid}', $order['uuid'], $endpoint['path'])) }}@if ($endpoint['request'])


{{ $json($endpoint['request']) }}@endif</pre>
                    </div>

                    <div>
                        <p class="text-sm font-medium text-navy-800">{{ __('api_docs.labels.response') }}</p>
                        <pre class="{{ $code }} mt-2">{{ $json($endpoint['response']) }}</pre>
                    </div>

                    @if (__('api_docs.notes.'.$endpoint['key']) !== 'api_docs.notes.'.$endpoint['key'])
                        <ul class="list-disc space-y-1 pl-5 text-sm text-navy-600">
                            @foreach (__('api_docs.notes.'.$endpoint['key']) as $index => $note)
                                <li wire:key="note-{{ $endpoint['key'] }}-{{ $index }}">{{ $note }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </details>
        @endforeach
    </div>
</section>

<section class="crm-card p-5">
    <h3 class="font-semibold text-navy-800">{{ __('api_docs.errors.title') }}</h3>
    <p class="mt-1 text-sm text-navy-600">{{ __('api_docs.errors.text') }}</p>

    <dl class="mt-3 divide-y divide-navy-100 text-sm">
        @foreach (__('api_docs.errors.codes') as $status => $meaning)
            <div wire:key="error-{{ $status }}" class="flex gap-4 py-2">
                <dt class="w-10 shrink-0 font-mono font-semibold text-navy-800">{{ $status }}</dt>
                <dd class="text-navy-600">{{ $meaning }}</dd>
            </div>
        @endforeach
    </dl>

    <p class="mt-3 text-sm font-medium text-navy-800">{{ __('api_docs.errors.example') }}</p>
    <pre class="{{ $code }} mt-2">{{ $json(['message' => 'The items.0.name field is required.', 'errors' => ['items.0.name' => ['The items.0.name field is required.']]]) }}</pre>
</section>
