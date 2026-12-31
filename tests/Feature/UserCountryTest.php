<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\AccountEraser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class UserCountryTest extends TestCase
{
    use RefreshDatabase;

    private const LAGOS = '102.89.1.1';

    private const LONDON = '81.2.69.142';

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('web')->get('/_presence-probe', fn () => 'ok');
        Http::preventStrayRequests();
        Http::fake([
            'ip-api.com/json/'.self::LAGOS.'*' => Http::response(['status' => 'success', 'countryCode' => 'NG']),
            'ip-api.com/json/'.self::LONDON.'*' => Http::response(['status' => 'success', 'countryCode' => 'GB']),
            'ip-api.com/*' => Http::response(['status' => 'fail']),
        ]);
    }

    public function test_logging_in_records_country_and_last_seen(): void
    {
        $user = User::factory()->create();
        $this->withServerVariables(['REMOTE_ADDR' => self::LAGOS]);

        Route::middleware('web')->get('/_login-probe', function () use ($user) {
            auth()->login($user);

            return 'ok';
        });
        $this->withHeader('CF-IPCountry', 'US')->get('/_login-probe')->assertOk();

        $fresh = $user->fresh();
        $this->assertSame('NG', $fresh->country_code, 'the spoofable header is ignored');
        $this->assertNotNull($fresh->last_seen_at);
        $this->assertEquals($user->updated_at, $fresh->updated_at);
    }

    public function test_updates_are_throttled_and_an_unplaced_address_keeps_the_country(): void
    {
        $user = User::factory()->create();

        $this->visitFrom($user, self::LAGOS);
        $this->visitFrom($user, self::LONDON);
        $this->assertSame('NG', $user->fresh()->country_code);

        Cache::forget("user_presence:{$user->id}");
        $this->visitFrom($user, self::LONDON);
        $this->assertSame('GB', $user->fresh()->country_code);

        Cache::forget("user_presence:{$user->id}");
        $this->visitFrom($user, '8.8.8.8');
        $this->assertSame('GB', $user->fresh()->country_code);
    }

    public function test_impersonation_is_not_recorded(): void
    {
        $user = User::factory()->create();

        $this->withSession(['impersonating_from' => 999]);
        $this->visitFrom($user, self::LONDON);

        $this->assertNull($user->fresh()->country_code);
        $this->assertNull($user->fresh()->last_seen_at);
    }

    public function test_users_page_shows_and_filters_countries(): void
    {
        Permission::findOrCreate('manage users');
        $admin = User::factory()->create(['is_staff' => true, 'name' => 'Admin Person']);
        $admin->givePermissionTo('manage users');
        $nigerian = User::factory()->create(['name' => 'Ada Lagos']);
        $nigerian->forceFill(['country_code' => 'NG', 'last_seen_at' => now()->subHours(9)])->save();
        User::factory()->create(['name' => 'Nowhere Known']);

        $this->actingAs($admin)->get(route('admin.users.index', ['sort' => 'last_seen']))->assertOk()
            ->assertSee('flagcdn.com/ng.svg')->assertSee('Nigeria (1)')->assertSee('9 hours ago');
        $this->get(route('admin.users.index', ['country' => 'NG']))
            ->assertSee('Ada Lagos')->assertDontSee('Nowhere Known');
        $this->get(route('admin.users.index', ['country' => 'unknown']))
            ->assertSee('Nowhere Known')->assertDontSee('Ada Lagos');
    }

    public function test_backfill_uses_the_login_log_but_not_impersonated_logins(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);
        $user = User::factory()->create();
        $onlyImpersonated = User::factory()->create();

        $this->logLogin($admin, self::LONDON);
        $this->logLogin($user, self::LAGOS);
        $this->logLogin($user, self::LONDON);
        $this->logLogin($onlyImpersonated, self::LONDON);

        $this->artisan('users:backfill-country', ['--sleep' => 0, '--dry-run' => true])->assertSuccessful();
        $this->assertNull($user->fresh()->country_code);

        $this->artisan('users:backfill-country', ['--sleep' => 0])->assertSuccessful();
        $this->assertSame('GB', $admin->fresh()->country_code);
        $this->assertSame('NG', $user->fresh()->country_code);
        $this->assertNotNull($user->fresh()->last_seen_at);
        $this->assertNull($onlyImpersonated->fresh()->country_code);
    }

    public function test_deleting_an_account_erases_location_data(): void
    {
        $user = User::factory()->create();
        $this->logLogin($user, self::LAGOS);
        $this->visitFrom($user, self::LAGOS);
        $this->assertSame('NG', $user->fresh()->country_code);

        app(AccountEraser::class)->erase($user->fresh());

        $row = DB::table('users')->find($user->id);
        $this->assertNull($row->country_code);
        $this->assertNull($row->last_seen_at);
        $this->assertFalse(DB::table('activity_log')->where('properties', 'like', '%'.self::LAGOS.'%')->exists());
    }

    private function visitFrom(User $user, string $ip): void
    {
        $this->actingAs($user)->withServerVariables(['REMOTE_ADDR' => $ip])->get('/_presence-probe')->assertOk();
    }

    private function logLogin(User $user, string $ip): void
    {
        activity('auth')->causedBy($user)->withProperties(['ip' => $ip])->log('Logged in');
    }
}
