<?php

namespace Tests\Feature;

use App\Modules\NusaNet\CustomerAccess\Application\Actions\ManageCustomerAccess;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\BillingFixture;
use Tests\TestCase;

class UserGuideTest extends TestCase
{
    use BillingFixture, DatabaseTransactions;

    public function test_the_guide_and_publications_require_an_active_staff_session(): void
    {
        $this->get('/account/guide')->assertRedirect('/login');
        $this->get('/account/guide/pdf/lengkap')->assertRedirect('/login');
        $this->actingAs(User::factory()->create(['is_active' => false]))->get('/account/guide')->assertRedirect('/login');
    }

    public function test_staff_can_read_all_role_instructions_without_receiving_business_permissions(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/account/guide')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('System/Guide/Index')
            ->where('guide.title', 'Panduan pengguna NusaNet Cloud')
            ->has('guide.roles', 7)
            ->has('guide.chapters', 34)
            ->where('auth.permissions', fn ($permissions) => ! collect($permissions)->contains('tenant.payments.create'))
            ->where('ui.navigation', fn ($items) => collect($items)->contains('route', 'guide.index')));
        $this->actingAs($user)->get('/tenant/payments')->assertForbidden();
    }

    public function test_only_fixed_pdf_publications_can_be_downloaded(): void
    {
        $this->actingAs(User::factory()->create());
        foreach (['lengkap', 'super-system', 'super-admin', 'owner', 'admin', 'kasir', 'admin-jaringan'] as $edition) {
            $response = $this->get('/account/guide/pdf/'.$edition)->assertOk()->assertHeader('content-type', 'application/pdf');
            $this->assertStringStartsWith('%PDF-', file_get_contents($response->baseResponse->getFile()->getPathname()));
        }
        $this->get('/account/guide/pdf/.env')->assertNotFound();
        $this->get('/account/guide/pdf/accounts.json')->assertNotFound();
    }

    public function test_customer_bearer_tokens_do_not_open_staff_guides(): void
    {
        $fixture = $this->billingFixture();
        $account = app(ManageCustomerAccess::class)->execute($fixture['actor'], $fixture['ctx'], $fixture['customer']->id, [
            'action' => 'enable', 'revision' => 0, 'password' => 'Panduan-Uji-2026', 'password_confirmation' => 'Panduan-Uji-2026',
        ]);
        $token = $account->createToken('Panduan pelanggan uji', ['customer:self:read'], now()->addDay())->plainTextToken;
        Auth::forgetGuards();
        $this->withToken($token)->getJson('/account/guide')->assertUnauthorized();
        $this->withToken($token)->getJson('/account/guide/pdf/lengkap')->assertUnauthorized();
    }

    public function test_reading_the_guide_preserves_only_a_revalidated_operator_navigation(): void
    {
        $fixture = $this->billingFixture();
        $this->actingAs($fixture['actor'])->withSession(['current_operator_id' => $fixture['op']->id])
            ->get('/account/guide')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('ui.navigation', fn ($items) => collect($items)->contains('route', 'tenant.customers.index')));

        $this->actingAs(User::factory()->create())->withSession(['current_operator_id' => $fixture['op']->id])
            ->get('/account/guide')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('auth.permissions', fn ($permissions) => ! collect($permissions)->contains('tenant.customers.view'))
            ->where('ui.navigation', fn ($items) => ! collect($items)->contains('route', 'tenant.customers.index')));
    }
}
