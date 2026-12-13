<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class MemberNoteTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_signed_in_member_owns_the_note_regardless_of_the_previous_page(): void
    {
        $member = $this->createUser(1);
        $other = $this->createUser(2);

        $this->actingAs($member)->from(route('user', $other))
            ->post(route('user_note'), ['user_note' => 'My message'])
            ->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('My message', $member->refresh()->user_note);
        $this->assertNotNull($member->user_note_date);
        $this->assertNull($other->refresh()->user_note);
        $this->assertNull($other->user_note_date);

        $this->post(route('user_note'), ['user_id' => $member->id, 'user_note' => ''])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertNull($member->refresh()->user_note);
    }

    #[TestWith([false])]
    #[TestWith([true])]
    public function test_only_a_super_admin_can_change_another_members_note(bool $isAdmin): void
    {
        $member = $this->createUser(1);
        $member->user_note = 'Original message';
        $member->user_note_date = '1405-01-01';
        $member->save();
        $this->actingAs($this->createUser(2, $isAdmin));

        $this->post(route('user_note'), ['user_id' => $member->id, 'user_note' => 'Replacement'])
            ->assertForbidden();
        $this->assertSame('Original message', $member->refresh()->user_note);
        $this->assertSame('1405-01-01', $member->user_note_date);
    }

    public function test_the_account_page_allows_only_super_admins_to_edit_another_members_note(): void
    {
        $member = $this->createUser(1);
        $this->actingAs($this->createUser(2, true))->get(route('user', $member))
            ->assertOk()->assertDontSee('name="user_note"', false);

        $superAdmin = $this->createUser(3, true, true);
        $this->actingAs($superAdmin)->get(route('user', $member))->assertOk()
            ->assertSee('name="user_id" value="'.$member->id.'"', false)
            ->assertSee('name="user_note"', false);
        $this->post(route('user_note'), ['user_id' => $member->id, 'user_note' => 'Updated message'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('Updated message', $member->refresh()->user_note);
        $this->assertNotNull($member->user_note_date);
        $this->assertNull($superAdmin->refresh()->user_note);
    }

    private function createUser(int $account, bool $isAdmin = false, bool $isSuperAdmin = false): User
    {
        return User::create([
            'username' => "member{$account}", 'acc_id' => $account,
            'f_name' => 'Test', 'l_name' => "Member{$account}", 'phone_number' => '00000000000',
            'password' => bcrypt('test-only'), 'is_admin' => $isAdmin, 'is_super_admin' => $isSuperAdmin,
        ]);
    }
}
