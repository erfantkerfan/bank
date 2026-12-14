<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_saves_both_notes_cheques_and_an_emergency_only_schedule(): void
    {
        $member = $this->registerMember([
            'note' => 'Management note', 'user_note' => 'Member note',
            'Cheque' => '00123', 'Cheque_force' => '00456',
            'start_date_force' => '1405-01-05', 'period_force' => '3',
        ]);

        $this->assertSame('Management note', $member->note);
        $this->assertSame('Member note', $member->user_note);
        $this->assertNotNull($member->user_note_date);
        $this->assertSame('00123', $member->cheque);
        $this->assertSame('00456', $member->cheque_force);
        $this->assertSame('', $member->start_date);
        $this->assertNull($member->end_date);
        $this->assertSame('1405/01/05', $member->start_date_force);
        $this->assertSame('1405/03/05', $member->end_date_force);
    }

    public function test_an_ordinary_schedule_does_not_set_emergency_dates(): void
    {
        $member = $this->registerMember(['start_date' => '1405-03-01', 'period' => '2']);

        $this->assertSame('1405/03/01', $member->start_date);
        $this->assertSame('1405/04/01', $member->end_date);
        $this->assertSame('', $member->start_date_force);
        $this->assertNull($member->end_date_force);
    }

    private function registerMember(array $details): User
    {
        $admin = User::create([
            'username' => 'admin', 'acc_id' => 1, 'f_name' => 'Test', 'l_name' => 'Admin',
            'phone_number' => '00000000000', 'password' => bcrypt('test-only'), 'is_admin' => 1, 'is_super_admin' => 1,
        ]);
        $this->actingAs($admin)->post(route('register'), $details + [
            'username' => 'member', 'acc_id' => 2, 'f_name' => 'Test', 'l_name' => 'Member',
            'phone_number' => '00000000000', 'password' => 'test-only', 'password_confirmation' => 'test-only',
            'is_admin' => 0, 'is_super_admin' => 0, 'active' => 1,
        ])->assertRedirect()->assertSessionHasNoErrors();

        return User::where('username', 'member')->sole();
    }
}
