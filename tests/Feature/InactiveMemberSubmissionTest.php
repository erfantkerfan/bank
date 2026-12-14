<?php

namespace Tests\Feature;

use App\User;
use Dom\HTMLDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class InactiveMemberSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public static function submissions(): array
    {
        return [
            'payment' => ['payment_create', 'payments', [
                'online_payment' => '0', 'payment' => '500', 'payment_cost' => null,
                'loan_payment' => null, 'loan_payment_force' => null,
            ]],
            'loan' => ['loan_create', 'loans', ['loan' => 500]],
            'withdrawal' => ['request_create', 'requests', ['type' => -1, 'fee' => '500']],
            'account closure' => ['request_create', 'requests', ['type' => 0]],
        ];
    }

    #[DataProvider('submissions')]
    public function test_deactivation_blocks_further_submissions_in_an_existing_session(
        string $route, string $table, array $payload
    ): void {
        $member = $this->createUser(1);
        $payload['user_id'] = $member->id;
        $this->actingAs($member)->from('/home')->post(route($route), $payload)
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas($table, ['user_id' => $member->id]);

        User::whereKey($member->id)->update(['active' => false]);
        $this->post(route($route), $payload + ['active' => 1])->assertForbidden();
        $this->assertDatabaseCount($table, 1);
    }

    #[DataProvider('submissions')]
    public function test_delegated_submissions_require_both_accounts_to_be_active(
        string $route, string $table, array $payload
    ): void {
        $member = $this->createUser(1, active: false);
        $admin = $this->createUser(2, superAdmin: true);
        $payload['user_id'] = $member->id;
        $this->actingAs($admin)->from('/home');

        $this->post(route($route), $payload)->assertForbidden();
        $this->assertDatabaseCount($table, 0);

        $member->update(['active' => true]);
        $this->post(route($route), $payload)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas($table, ['user_id' => $member->id]);

        User::whereKey($admin->id)->update(['active' => false]);
        $this->post(route($route), $payload)->assertForbidden();
        $this->assertDatabaseCount($table, 1);
    }

    #[DataProvider('submissions')]
    public function test_active_member_cannot_submit_for_another_active_member(
        string $route, string $table, array $payload
    ): void
    {
        $member = $this->createUser(1);
        $other = $this->createUser(2);
        $this->actingAs($member)->from('/home')
            ->post(route($route), $payload + ['user_id' => $other->id])->assertForbidden();
        $this->assertDatabaseCount($table, 0);
    }

    #[DataProvider('submissions')]
    public function test_a_form_targets_its_displayed_member_after_another_account_is_opened(
        string $route, string $table, array $payload
    ): void {
        $member = $this->createUser(1);
        $other = $this->createUser(2);
        $this->actingAs($this->createUser(3, superAdmin: true));

        $page = $this->get(route('user', $member))->assertOk();
        $document = HTMLDocument::createFromString($page->getContent(), LIBXML_NOERROR);
        $selector = 'form[action="'.route($route).'"]';
        if (isset($payload['type'])) {
            $selector .= ':has(input[name="type"][value="'.$payload['type'].'"])';
        }
        $target = $document->querySelector($selector.' input[type="hidden"][name="user_id"]');
        $this->assertNotNull($target);
        $this->assertSame((string) $member->id, $target->getAttribute('value'));

        $this->get(route('user', $other))->assertOk();
        $this->post(route($route), $payload + ['user_id' => $target->getAttribute('value')])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas($table, ['user_id' => $member->id]);
        $this->assertDatabaseCount($table, 1);
    }

    public function test_a_submission_without_an_account_cannot_use_the_previous_page_as_its_target(): void
    {
        $member = $this->createUser(1);
        $this->actingAs($this->createUser(2, superAdmin: true))->from(route('user', $member))
            ->post(route('loan_create'), ['loan' => 500])->assertSessionHasErrors('user_id');
        $this->assertDatabaseCount('loans', 0);
    }

    public function test_inactive_member_can_still_view_their_account_and_write_a_note(): void
    {
        $member = $this->createUser(1, active: false);
        $this->actingAs($member)->get(route('home'))->assertOk()
            ->assertDontSee(route('loan_create'))
            ->assertDontSee(route('payment_create'))
            ->assertDontSee(route('request_create'));
        $this->post(route('user_note'), ['user_note' => 'Membership question'])->assertRedirect();
        $this->assertSame('Membership question', $member->refresh()->user_note);
    }

    private function createUser(int $account, bool $active = true, bool $superAdmin = false): User
    {
        return User::create([
            'username' => "member{$account}", 'acc_id' => $account,
            'f_name' => 'Test', 'l_name' => "Member{$account}", 'phone_number' => '00000000000',
            'password' => bcrypt('test-only'), 'active' => $active,
            'is_admin' => $superAdmin, 'is_super_admin' => $superAdmin,
        ]);
    }
}
