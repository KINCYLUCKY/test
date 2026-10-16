<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The settings screen and the user accounts it manages.
 */
class SettingsControllerTest extends TestCase
{
    use RefreshDatabase;

    /*
    |--------------------------------------------------------------------------
    | Access
    |--------------------------------------------------------------------------
    */

    public function test_admin_can_open_the_settings_screen(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get(route('settings.index'));

        $response->assertOk();
        $response->assertSee('Business details');
        $response->assertSee('Download database');
    }

    public function test_staff_cannot_open_the_settings_screen(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->get(route('settings.index'))->assertForbidden();
    }

    public function test_staff_cannot_save_settings(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)
            ->patch(route('settings.business'), ['business_name' => 'Hacked'])
            ->assertForbidden();

        $this->assertDatabaseMissing('settings', ['value' => 'Hacked']);
    }

    /*
    |--------------------------------------------------------------------------
    | Business details
    |--------------------------------------------------------------------------
    */

    public function test_admin_can_save_business_details(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->patch(route('settings.business'), [
            'business_name' => 'Mama Njeri Shop',
            'business_address' => 'Tom Mboya Street, Nairobi',
            'business_phone' => '0712 345 678',
            'business_email' => 'shop@example.test',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status');

        $this->assertSame('Mama Njeri Shop', Setting::get('business_name'));
        $this->assertSame('shop@example.test', Setting::get('business_email'));
    }

    public function test_business_name_is_required(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patch(route('settings.business'), ['business_name' => ''])
            ->assertSessionHasErrors('business_name');
    }

    public function test_business_email_must_be_a_valid_address(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patch(route('settings.business'), [
                'business_name' => 'Balsheet',
                'business_email' => 'not-an-email',
            ])
            ->assertSessionHasErrors('business_email');
    }

    public function test_admin_can_upload_a_logo(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patch(route('settings.business'), [
                'business_name' => 'Balsheet',
                'logo' => UploadedFile::fake()->image('logo.png', 200, 80),
            ])
            ->assertRedirect();

        $path = Setting::get('business_logo');

        $this->assertNotEmpty($path);
        Storage::disk('public')->assertExists($path);
    }

    /*
    |--------------------------------------------------------------------------
    | Tax, inventory and receipt
    |--------------------------------------------------------------------------
    */

    public function test_admin_can_save_the_vat_settings(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->patch(route('settings.tax'), [
            'vat_rate' => '16',
            'vat_registered' => '0',
        ])->assertRedirect();

        $this->assertSame('16', Setting::get('vat_rate'));
        $this->assertFalse(Setting::bool('vat_registered'));
    }

    public function test_vat_rate_must_be_within_bounds(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patch(route('settings.tax'), ['vat_rate' => '150'])
            ->assertSessionHasErrors('vat_rate');

        $this->actingAs($admin)
            ->patch(route('settings.tax'), ['vat_rate' => '-1'])
            ->assertSessionHasErrors('vat_rate');
    }

    public function test_admin_can_save_inventory_settings(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->patch(route('settings.inventory'), [
            'low_stock_threshold' => '8',
            'default_reorder_level' => '12',
        ])->assertRedirect();

        $this->assertSame('8', Setting::get('low_stock_threshold'));
        $this->assertSame('12', Setting::get('default_reorder_level'));
    }

    public function test_inventory_thresholds_must_be_whole_numbers(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patch(route('settings.inventory'), [
                'low_stock_threshold' => 'many',
                'default_reorder_level' => '5',
            ])
            ->assertSessionHasErrors('low_stock_threshold');
    }

    public function test_admin_can_save_receipt_settings(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->patch(route('settings.receipt'), [
            'receipt_footer' => 'Karibu tena!',
            'receipt_show_logo' => '1',
        ])->assertRedirect();

        $this->assertSame('Karibu tena!', Setting::get('receipt_footer'));
        $this->assertTrue(Setting::bool('receipt_show_logo'));
    }

    /*
    |--------------------------------------------------------------------------
    | User accounts
    |--------------------------------------------------------------------------
    */

    public function test_admin_can_change_a_staff_members_role(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();

        $this->actingAs($admin)
            ->patch(route('settings.users.update', $staff), [
                'role' => 'admin',
                'is_active' => '1',
            ])
            ->assertRedirect();

        $this->assertTrue($staff->fresh()->isAdmin());
    }

    public function test_admin_can_switch_a_staff_account_off(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();

        $this->actingAs($admin)
            ->patch(route('settings.users.update', $staff), [
                'role' => 'staff',
                'is_active' => '0',
            ])
            ->assertRedirect();

        $this->assertFalse($staff->fresh()->is_active);
    }

    public function test_admin_cannot_demote_their_own_account(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patch(route('settings.users.update', $admin), [
                'role' => 'staff',
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('role');

        $this->assertTrue($admin->fresh()->isAdmin());
    }

    public function test_admin_cannot_switch_off_their_own_account(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patch(route('settings.users.update', $admin), [
                'role' => 'admin',
                'is_active' => '0',
            ])
            ->assertSessionHasErrors('is_active');

        $this->assertTrue($admin->fresh()->is_active);
    }

    /*
    |--------------------------------------------------------------------------
    | Switched-off accounts
    |--------------------------------------------------------------------------
    */

    public function test_a_switched_off_account_cannot_sign_in(): void
    {
        $user = User::factory()->staff()->inactive()->create([
            'email' => 'gone@balsheet.test',
            'password' => 'password',
        ]);

        $response = $this->post('/login', [
            'email' => 'gone@balsheet.test',
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_a_switched_off_account_is_signed_out_on_its_next_request(): void
    {
        $user = User::factory()->staff()->create();

        $this->actingAs($user);

        // The admin switches the account off while the person is signed in.
        $user->update(['is_active' => false]);

        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    /*
    |--------------------------------------------------------------------------
    | Backup
    |--------------------------------------------------------------------------
    */

    public function test_admin_can_download_a_database_backup(): void
    {
        Storage::fake('local');

        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get(route('settings.backup'));

        $response->assertOk();
        $response->assertHeader('content-disposition');
    }

    public function test_staff_cannot_download_a_database_backup(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->get(route('settings.backup'))->assertForbidden();
    }

    public function test_the_backup_command_writes_a_dump_file(): void
    {
        Storage::fake('local');

        User::factory()->admin()->create();

        $this->artisan('balsheet:backup')->assertSuccessful();

        $files = Storage::disk('local')->files('backups');

        $this->assertCount(1, $files);
        $this->assertStringContainsString('INSERT INTO', Storage::disk('local')->get($files[0]));
    }
}
