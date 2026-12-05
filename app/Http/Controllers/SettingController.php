<?php

namespace App\Http\Controllers;

use App\Enums\BulkDeleteType;
use App\Http\Requests\BulkDeleteRequest;
use App\Http\Requests\UpdateBusinessSettingsRequest;
use App\Http\Requests\UpdateInventorySettingsRequest;
use App\Http\Requests\UpdateReceiptSettingsRequest;
use App\Http\Requests\UpdateTaxSettingsRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\User;
use App\Services\DatabaseBackup;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * The shop's control room. Administrators only - the whole controller sits
 * inside the "admin" middleware group in routes/web.php.
 *
 * Settings are stored as simple key/value rows, so this controller is mostly a
 * tidy way to read a group of keys, write them back and show a form.
 */
class SettingController extends Controller
{
    /**
     * How many records the bulk delete list shows at a time.
     */
    private const BULK_PER_PAGE = 20;

    /**
     * The settings screen: business, tax, inventory, receipt, users, bulk
     * delete and backup.
     */
    public function index(Request $request): View
    {
        $bulkType = $this->bulkType($request);
        $bulkSearch = $this->bulkSearch($request);

        return view('settings.index', [
            'settings' => $this->settings(),
            'users' => User::query()->orderBy('role')->orderBy('name')->get(),
            'logoUrl' => $this->logoUrl(),
            'bulkType' => $bulkType,
            'bulkSearch' => $bulkSearch,
            'bulkRecords' => $this->bulkRecords($bulkType, $bulkSearch),
            'bulkTypes' => BulkDeleteType::cases(),
        ]);
    }

    /**
     * Save the business name, contact details and logo.
     */
    public function updateBusiness(UpdateBusinessSettingsRequest $request): RedirectResponse
    {
        $data = $request->validated();

        Setting::set('business_name', $data['business_name']);
        Setting::set('business_address', $data['business_address'] ?? '');
        Setting::set('business_phone', $data['business_phone'] ?? '');
        Setting::set('business_email', $data['business_email'] ?? '');

        if ($request->hasFile('logo')) {
            // Replace the old artwork rather than leaving it on disk forever.
            $this->deleteLogo();
            Setting::set('business_logo', $request->file('logo')->store('branding', 'public'));
        }

        return back()->with('status', 'Business details saved.');
    }

    /**
     * Save the VAT rate and whether the shop is VAT-registered.
     */
    public function updateTax(UpdateTaxSettingsRequest $request): RedirectResponse
    {
        Setting::set('vat_rate', (string) $request->validated('vat_rate'));
        Setting::set('vat_registered', $request->boolean('vat_registered') ? '1' : '0');

        return back()->with('status', 'Tax settings saved.');
    }

    /**
     * Save the stock thresholds.
     */
    public function updateInventory(UpdateInventorySettingsRequest $request): RedirectResponse
    {
        Setting::set('low_stock_threshold', (string) $request->integer('low_stock_threshold'));
        Setting::set('default_reorder_level', (string) $request->integer('default_reorder_level'));

        return back()->with('status', 'Inventory settings saved.');
    }

    /**
     * Save the receipt footer and the logo switch.
     */
    public function updateReceipt(UpdateReceiptSettingsRequest $request): RedirectResponse
    {
        Setting::set('receipt_footer', $request->validated('receipt_footer') ?? '');
        Setting::set('receipt_show_logo', $request->boolean('receipt_show_logo') ? '1' : '0');

        return back()->with('status', 'Receipt settings saved.');
    }

    /**
     * Change a staff member's role or switch their account on or off.
     */
    public function updateUser(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $user->update([
            'role' => $request->validated('role'),
            'is_active' => $request->boolean('is_active'),
        ]);

        $summary = $user->is_active ? 'is active again' : 'has been switched off';

        return back()->with('status', $user->name.' '.$summary.'.');
    }

    /**
     * Delete the ticked records in one go.
     *
     * The shop's everyday rules still apply, record by record: a customer who
     * still owes money and a supplier still attached to products are skipped
     * rather than forced, and the reason comes back in the flash message.
     * Products and customers are only soft deleted, so past receipts keep
     * their meaning.
     */
    public function bulkDelete(BulkDeleteRequest $request): RedirectResponse
    {
        $type = BulkDeleteType::from($request->string('bulk')->toString());
        $ids = $request->array('ids');

        // The same query the screen used, so a stale or hand-edited id can
        // never reach a record the tool does not deal in.
        $records = $this->bulkQuery($type, '')->whereIn('id', $ids)->get();

        $deleted = 0;
        $skipped = [];

        foreach ($records as $record) {
            $this->authorize('delete', $record);

            if ($reason = $type->blockReason($record)) {
                $skipped[] = $record->name.' ('.$reason.')';

                continue;
            }

            $record->delete();
            $deleted++;
        }

        return redirect()
            ->route('settings.index', ['tab' => 'bulk', 'bulk' => $type->value])
            ->with($deleted > 0 ? 'status' : 'error', $this->bulkSummary($type, $deleted, $skipped));
    }

    /**
     * Build a fresh SQL backup and send it to the administrator's browser.
     *
     * The file is deleted from the server once the browser has it, so the
     * disk does not slowly fill with old copies.
     */
    public function downloadBackup(DatabaseBackup $backup): BinaryFileResponse
    {
        return response()
            ->download($backup->run())
            ->deleteFileAfterSend();
    }

    /*
    |--------------------------------------------------------------------------
    | Bulk delete
    |--------------------------------------------------------------------------
    */

    /**
     * The chosen record type, falling back to products when the query string
     * carries something unexpected.
     */
    private function bulkType(Request $request): BulkDeleteType
    {
        return BulkDeleteType::tryFrom((string) $request->input('bulk', ''))
            ?? BulkDeleteType::Products;
    }

    /**
     * The search term typed into the bulk delete filter.
     */
    private function bulkSearch(Request $request): string
    {
        return trim((string) $request->input('bulk_search', ''));
    }

    /**
     * The query behind the bulk delete list for one record type.
     *
     * @return Builder<Model>
     */
    private function bulkQuery(BulkDeleteType $type, string $search): Builder
    {
        $model = $type->model();

        $query = $model::query()->search($search)->orderBy('name');

        // The supplier rows say how many products each one supplies, so the
        // count is fetched in the same query rather than one per row.
        if ($type === BulkDeleteType::Suppliers) {
            $query->withCount('products');
        }

        return $query;
    }

    /**
     * A page of records, ready for the bulk delete table.
     *
     * Each record is turned into a plain array here so the Blade view stays a
     * simple loop instead of a stack of "is this a product or a customer?"
     * branches.
     *
     * @return LengthAwarePaginator<int, array{id: int, title: string, subtitle: string, meta: string, blocked: bool, reason: string|null}>
     */
    private function bulkRecords(BulkDeleteType $type, string $search): LengthAwarePaginator
    {
        return $this->bulkQuery($type, $search)
            ->paginate(self::BULK_PER_PAGE)
            ->withQueryString()
            ->through(fn (Model $record): array => $this->presentBulkRecord($record));
    }

    /**
     * Everything one bulk delete row needs to describe its record.
     *
     * "blocked" marks a record the shop's own rules will not let us remove - a
     * customer who still owes money, or a supplier still attached to products -
     * so its checkbox is disabled before the form is ever sent.
     *
     * @return array{id: int, title: string, subtitle: string, meta: string, blocked: bool, reason: string|null}
     */
    private function presentBulkRecord(Model $record): array
    {
        if ($record instanceof Customer) {
            $blocked = $record->owesMoney();

            return [
                'id' => $record->id,
                'title' => $record->name,
                'subtitle' => $record->phone ?: 'No phone number',
                'meta' => $blocked
                    ? 'Owes '.format_ksh($record->credit_balance)
                    : 'No outstanding balance',
                'blocked' => $blocked,
                'reason' => $blocked ? 'Settle the debt before archiving' : null,
            ];
        }

        if ($record instanceof Supplier) {
            $count = (int) $record->products_count;

            return [
                'id' => $record->id,
                'title' => $record->name,
                'subtitle' => $record->phone ?: 'No phone number',
                'meta' => $count.' '.Str::plural('product', $count).' supplied',
                'blocked' => $count > 0,
                'reason' => $count > 0 ? 'Reassign their products first' : null,
            ];
        }

        /** @var Product $record */
        return [
            'id' => $record->id,
            'title' => $record->name,
            'subtitle' => $record->sku,
            'meta' => $record->stock_quantity > 0
                ? $record->stock_quantity.' in stock'
                : 'Out of stock',
            'blocked' => false,
            'reason' => null,
        ];
    }

    /**
     * The flash message that follows a bulk delete.
     *
     * @param  array<int, string>  $skipped
     */
    private function bulkSummary(BulkDeleteType $type, int $deleted, array $skipped): string
    {
        $parts = [];

        if ($deleted > 0) {
            $noun = Str::plural(Str::singular($type->label()), $deleted);

            $parts[] = $deleted.' '.$noun.' '.$type->verb();
        }

        if ($skipped !== []) {
            $shown = array_slice($skipped, 0, 3);
            $extra = count($skipped) - count($shown);

            $parts[] = count($skipped).' skipped: '.implode(', ', $shown)
                .($extra > 0 ? ' and '.$extra.' more' : '');
        }

        return $parts === [] ? 'Nothing to delete.' : implode('. ', $parts).'.';
    }

    /*
    |--------------------------------------------------------------------------
    | Reading and files
    |--------------------------------------------------------------------------
    */

    /**
     * Every editable setting, with the same defaults the seeder writes.
     *
     * @return array<string, string|int|bool>
     */
    private function settings(): array
    {
        return [
            'business_name' => (string) Setting::get('business_name', config('app.name', 'Balsheet')),
            'business_address' => (string) Setting::get('business_address', ''),
            'business_phone' => (string) Setting::get('business_phone', ''),
            'business_email' => (string) Setting::get('business_email', ''),
            'business_logo' => (string) Setting::get('business_logo', ''),
            'vat_rate' => (string) Setting::get('vat_rate', '16'),
            'vat_registered' => Setting::bool('vat_registered', true),
            'low_stock_threshold' => (int) Setting::get('low_stock_threshold', '5'),
            'default_reorder_level' => (int) Setting::get('default_reorder_level', '5'),
            'receipt_footer' => (string) Setting::get('receipt_footer', ''),
            'receipt_show_logo' => Setting::bool('receipt_show_logo', true),
        ];
    }

    /**
     * The public URL of the uploaded logo, or null when none is set.
     */
    private function logoUrl(): ?string
    {
        $path = (string) Setting::get('business_logo', '');

        return $path !== '' ? Storage::disk('public')->url($path) : null;
    }

    /**
     * Remove the current logo file from disk, if there is one.
     */
    private function deleteLogo(): void
    {
        $path = (string) Setting::get('business_logo', '');

        if ($path !== '' && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
