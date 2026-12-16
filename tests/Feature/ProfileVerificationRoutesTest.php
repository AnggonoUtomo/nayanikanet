<?php

namespace Tests\Feature;

use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProfileVerificationRoutesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_unverified_existing_account_receives_the_profile_verification_routes(): void
    {
        $actor = User::factory()->create(['email_verified_at' => null, 'email_verification_required' => false]);

        $this->actingAs($actor, 'web')->get('/account/profile')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('System/Account/Profile')
                ->where('profile.email_verified_at', null)
                ->where('ziggy.routes', fn ($routes) => data_get($routes, ['verification.notice', 'uri']) === 'email/verify'
                    && data_get($routes, ['verification.notice', 'methods']) === ['GET', 'HEAD']
                    && data_get($routes, ['verification.send', 'uri']) === 'email/verification-notification'
                    && data_get($routes, ['verification.send', 'methods']) === ['POST']));
    }
}
