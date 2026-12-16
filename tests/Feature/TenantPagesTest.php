<?php

namespace Tests\Feature;

use App\Livewire\Tenant\Accounts\Form;
use App\Livewire\Tenant\Journal;
use App\Livewire\Tenant\Settings\Company;
use App\Models\Account;
use App\Models\Currency;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Ledger\Posting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Feature\Concerns\UsesClient;
use Tests\TestCase;

/** Every client page answers for the owner, and the cashier is kept out of management pages. */
class TenantPagesTest extends TestCase
{
    use UsesClient;

    private string $base = 'http://phpunit_pages.localhost';

    protected function setUp(): void
    {
        parent::setUp();
        $this->makeClient('phpunit_pages');
        $this->client->run(function () {
            $this->actingAs(User::where('email', 'owner@test.af')->first());
            $a = Account::create(['number' => 2, 'type' => 'customer', 'name' => 'Kamal', 'whatsapp' => '+93700000000']);
            $p = app(Posting::class);
            $p->entry($a, Currency::where('code', 'USD')->first(), '100', 'credit', true, 'first');
            $p->exchange($a, Currency::where('code', 'USD')->first(), '10', Currency::where('code', 'AFN')->first(), '700', 'account');
            $p->hawalaIn(Account::system(Account::CASH), Currency::where('code', 'USD')->first(), '50', '0', ['receiver_name' => 'Gul']);
        });
        auth()->forgetGuards();
    }

    protected function tearDown(): void
    {
        $this->dropClient();
        parent::tearDown();
    }

    private function as(string $email): static
    {
        $user = $this->client->run(fn () => User::where('email', $email)->first());

        return $this->actingAs($user);
    }

    public function test_guest_is_sent_to_login_and_can_sign_in(): void
    {
        $this->get($this->base.'/')->assertRedirect($this->base.'/login');
        $this->get($this->base.'/login')->assertOk()->assertSee('Test Sarafi');
        $this->post($this->base.'/login', ['email' => 'owner@test.af', 'password' => 'secret123'])->assertRedirect($this->base);
    }

    public function test_owner_sees_every_page(): void
    {
        $this->as('owner@test.af');
        $accountId = $this->client->run(fn () => Account::where('number', 2)->value('id'));
        $usd = $this->client->run(fn () => Currency::where('code', 'USD')->value('id'));
        foreach (['/', '/more', '/accounts', '/accounts/new', "/accounts/{$accountId}", "/accounts/{$accountId}/edit", '/entry', '/entry?mode=transfer',
            '/journal', '/exchanges', '/exchanges/new', '/hawalas', '/hawalas?tab=all', '/hawalas/new', '/expenses', '/reports', '/administration', '/reports/cash',
            '/reports/balances', '/reports/profit', '/notifications', '/profile', '/settings', '/settings/currencies', '/settings/grades',
            '/settings/users', '/settings/roles', '/settings/activity', '/manifest.webmanifest', '/lookup/accounts?q=Kam'] as $path) {
            $this->get($this->base.$path)->assertOk();
        }
        $this->get($this->base."/accounts/{$accountId}/statement.csv?c={$usd}")->assertOk()->assertDownload();
        $this->get($this->base.'/lookup/accounts?q=Kam')->assertJsonFragment(['name' => 'Kamal']);
    }

    public function test_cashier_cannot_open_management_pages(): void
    {
        $this->as('cashier@test.af');
        $this->get($this->base.'/entry')->assertOk();
        foreach (['/settings', '/settings/users', '/settings/roles', '/reports/profit', '/administration'] as $path) {
            $this->get($this->base.$path)->assertForbidden();
        }
    }

    public function test_journal_shows_today_yesterday_and_the_difference(): void
    {
        $this->client->run(function () {
            $this->actingAs(User::where('email', 'owner@test.af')->first());
            $usd = Currency::where('code', 'USD')->first();
            $a = Account::where('number', 2)->first();
            app(Posting::class)->entry($a, $usd, '40', 'debit', true, 'yesterday', now()->subDay()->setTime(10, 0));
            Livewire::test(Journal::class)
                ->assertViewHas('days', function ($d) {
                    $usd = collect($d['rows'])->first(fn ($r) => $r['currency']->code === 'USD');

                    // today: 100 credit and 10 USD sold in an account exchange; yesterday: 40 debit
                    return $usd['today']['cr'] === '100.0000' && $usd['today']['dr'] === '10.0000'
                        && $usd['prev']['dr'] === '40.0000' && $usd['diff']['bal'] === '130.0000';
                });
        });
    }

    public function test_hub_pages_show_only_the_cards_the_user_may_open(): void
    {
        $this->as('owner@test.af');
        $this->get($this->base.'/reports')->assertOk()->assertSee(__('Profit & loss'))->assertSee(__('Debtors & creditors'));
        $this->get($this->base.'/administration')->assertOk()->assertSee(__('Roles & permissions'))->assertSee(__('Currencies & rates'));
        $this->get($this->base.'/')->assertSee(route('administration', [], false), false);

        $this->as('cashier@test.af');
        $page = $this->get($this->base.'/');
        $page->assertOk()->assertDontSee('/administration"', false);
        if ($this->client->run(fn () => User::where('email', 'cashier@test.af')->first()->can('reports.view'))) {
            $this->get($this->base.'/reports')->assertOk()->assertDontSee(__('Profit & loss'));
        }
    }

    public function test_expired_subscription_is_blocked(): void
    {
        Subscription::where('tenant_id', 'phpunit_pages')->update(['ends_at' => now()->subDay()]);
        Cache::forget('tenant:phpunit_pages:subscription');
        $this->as('owner@test.af');
        $this->get($this->base.'/')->assertRedirect($this->base.'/subscription-expired');
        $this->get($this->base.'/subscription-expired')->assertOk();
    }

    public function test_an_account_is_saved_with_one_whatsapp_number_and_no_grade(): void
    {
        $this->client->run(function () {
            $this->actingAs(User::where('email', 'owner@test.af')->first());
            Livewire::test(Form::class)
                ->assertDontSee(__('Grade'))
                ->set('name', 'Gul Agha')->set('whatsapp', '+93 700 111 222')
                ->call('save')->assertHasNoErrors();
            $a = Account::where('name', 'Gul Agha')->first();
            $this->assertSame('+93 700 111 222', $a->whatsapp);
            $this->assertSame('+93 700 111 222', $a->phone);
            $this->assertNull($a->grade_id);
        });
    }

    public function test_company_settings_keep_logo_phones_email_and_address(): void
    {
        Storage::fake('local');
        $this->client->run(function () {
            $this->actingAs(User::where('email', 'owner@test.af')->first());
            $png = UploadedFile::fake()->image('logo.png', 900, 600);
            Livewire::test(Company::class)
                ->set('logo', $png)->assertHasNoErrors()
                ->set('phones', ['+93 700 000 001', ''])->call('addPhone')->set('phones.2', '+93 700 000 002')
                ->set('company_email', 'info@sarafi.af')->set('company_address', 'Sarai Shahzada, Kabul')
                ->call('save')->assertHasNoErrors();

            $this->assertSame(['+93 700 000 001', '+93 700 000 002'], Setting::list('company_phones'));
            $this->assertSame('info@sarafi.af', Setting::get('company_email'));
            $this->assertNotNull(Setting::get('logo_version'));
            [$w, $h] = getimagesizefromstring(Storage::disk('local')->get('branding/logo.png'));
            $this->assertSame([512, 341], [$w, $h]);
        });
        $this->get($this->base.'/brand/logo.png')->assertOk()->assertHeader('Content-Type', 'image/png');
    }
}
