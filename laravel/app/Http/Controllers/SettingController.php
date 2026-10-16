<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateBusinessSettingsRequest;
use App\Http\Requests\UpdateInventorySettingsRequest;
use App\Http\Requests\UpdateReceiptSettingsRequest;
use App\Http\Requests\UpdateTaxSettingsRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\Setting;
use App\Models\User;
use App\Services\DatabaseBackup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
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
     * The settings screen: business, tax, inventory, receipt, users and backup.
     */
    public function index(): View
    {
        return view('settings.index', [
            'settings' => $this->settings(),
            'users' => User::query()->orderBy('role')->orderBy('name')->get(),
            'logoUrl' => $this->logoUrl(),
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
