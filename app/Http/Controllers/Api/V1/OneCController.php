<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\OrderResource;
use App\Models\Company;
use App\Models\Item;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Endpoints 1C calls on its own schedule: it sends the item and company lists, fetches the orders an operator has
 * confirmed, and answers each one with its document number and any edits. 1C always wins on conflicts.
 */
class OneCController extends Controller
{
    /**
     * Create or update items by code. 1C sends only the code, name, full name and retail price. Its name is the
     * Russian name; the Uzbek name starts as a copy and is then translated in the CRM, so it is never overwritten.
     * Everything else about an item (unit, order step, category, picture, active or not) is managed in the CRM.
     */
    public function items(Request $request): JsonResponse
    {
        $request->merge(['items' => $this->withTextCodes($request->input('items'))]);

        $data = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:1000'],
            'items.*.code' => ['required', 'string', 'max:50', 'distinct'],
            'items.*.name' => ['required', 'string', 'max:255'],
            'items.*.full_name' => ['nullable', 'string', 'max:255'],
            'items.*.retail_price' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
        ]);

        $created = 0;
        $updated = 0;

        DB::transaction(function () use ($data, &$created, &$updated): void {
            foreach ($data['items'] as $row) {
                $item = Item::query()->firstOrNew(['code' => $row['code']]);
                $isNew = ! $item->exists;
                $name = trim($row['name']);

                $item->fill([
                    'name_ru' => $name,
                    'full_name' => $this->textOrNull($row['full_name'] ?? null),
                    'retail_price' => $row['retail_price'] ?? null,
                ]);

                if ($isNew) {
                    $item->name_uz = $name;
                }

                $item->save();
                $isNew ? $created++ : $updated++;
            }
        });

        Log::info('1C items import', compact('created', 'updated'));

        return response()->json(['data' => compact('created', 'updated')]);
    }

    /**
     * 1C may send a code as a number; codes are kept as text so leading zeros survive.
     */
    private function withTextCodes(mixed $rows): mixed
    {
        if (! is_array($rows)) {
            return $rows;
        }

        return array_map(function (mixed $row): mixed {
            if (is_array($row) && is_int($row['code'] ?? null)) {
                $row['code'] = (string) $row['code'];
            }

            return $row;
        }, $rows);
    }

    /**
     * Create or update companies by their 1C code. 1C sends only the code, name, full name, INN and one contact
     * string; the last three may be empty. A company that was entered by hand (no code yet) is linked when its name
     * matches exactly. Everything else about a company (locations, employees, ordering rules, active or not) is
     * managed in the CRM and never touched here.
     */
    public function companies(Request $request): JsonResponse
    {
        $data = $request->validate([
            'companies' => ['required', 'array', 'min:1', 'max:1000'],
            'companies.*.code' => ['required', 'integer', 'min:1', 'distinct'],
            'companies.*.name' => ['required', 'string', 'max:255', 'distinct'],
            'companies.*.full_name' => ['nullable', 'string', 'max:255'],
            'companies.*.inn' => ['nullable', 'string', 'max:20'],
            'companies.*.contact' => ['nullable', 'string', 'max:255'],
        ]);

        $created = 0;
        $updated = 0;

        DB::transaction(function () use ($data, &$created, &$updated): void {
            foreach ($data['companies'] as $index => $row) {
                $name = trim($row['name']);

                $company = Company::query()->where('code', $row['code'])->first()
                    ?? Company::query()->whereNull('code')->where('name', $name)->first()
                    ?? new Company;

                if (Company::query()->where('name', $name)->whereKeyNot($company->id ?? 0)->exists()) {
                    throw ValidationException::withMessages([
                        "companies.{$index}.name" => "Another company is already named \"{$name}\".",
                    ]);
                }

                $isNew = ! $company->exists;

                $company->fill([
                    'code' => $row['code'],
                    'name' => $name,
                    'full_name' => $this->textOrNull($row['full_name'] ?? null),
                    'inn' => $this->textOrNull($row['inn'] ?? null),
                    'contact' => $this->textOrNull($row['contact'] ?? null),
                ])->save();

                $isNew ? $created++ : $updated++;
            }
        });

        Log::info('1C companies import', compact('created', 'updated'));

        return response()->json(['data' => compact('created', 'updated')]);
    }

    private function textOrNull(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /**
     * 1C's answer for one order, identified by our uuid: its document number, and optionally the full list of lines
     * as 1C holds them (also used later when someone edits the document in 1C). Only lines can change, never the
     * status. Repeating the same call changes nothing more.
     */
    public function order(Request $request, Order $order): JsonResponse|OrderResource
    {
        if ($order->status === OrderStatus::Draft) {
            return response()->json(['message' => 'The order is still a draft.'], 422);
        }

        $data = $request->validate([
            'one_c_number' => ['required', 'string', 'max:50'],
            'lines' => ['nullable', 'array', 'max:500'],
            'lines.*.item_code' => ['required', 'string', 'distinct', Rule::exists('items', 'code')],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'lines.*.price' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'lines.*.is_active' => ['nullable', 'boolean'],
            'lines.*.comment' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($order, $data): void {
            if (isset($data['lines'])) {
                $this->replaceLines($order, $data['lines']);
            }

            $order->update(['one_c_number' => $data['one_c_number'], 'synced_1c_at' => $order->synced_1c_at ?? now()]);
        });

        Log::info('1C order update', ['order_id' => $order->id, 'one_c_number' => $data['one_c_number'], 'lines' => isset($data['lines'])]);

        return new OrderResource($order->fresh(['location.company', 'lines.item']));
    }

    /**
     * 1C is the source of truth: its lines are applied as sent, and any line it no longer lists is switched off.
     *
     * @param  list<array<string, mixed>>  $lines
     */
    private function replaceLines(Order $order, array $lines): void
    {
        $items = Item::query()->whereIn('code', collect($lines)->pluck('item_code'))->pluck('id', 'code');
        $kept = [];

        foreach ($lines as $line) {
            $itemId = $items[$line['item_code']];
            $kept[] = $itemId;

            $values = [
                'quantity' => $line['quantity'],
                'is_active' => (bool) ($line['is_active'] ?? true),
            ];

            if (array_key_exists('price', $line)) {
                $values['price'] = $line['price'];
            }

            if (array_key_exists('comment', $line)) {
                $values['comment'] = $line['comment'];
            }

            $order->lines()->updateOrCreate(['item_id' => $itemId], $values);
        }

        $order->lines()->whereNotIn('item_id', $kept)->update(['is_active' => false]);
    }
}
