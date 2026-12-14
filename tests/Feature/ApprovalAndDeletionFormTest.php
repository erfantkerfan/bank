<?php

namespace Tests\Feature;

use App\User;
use Dom\HTMLDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApprovalAndDeletionFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Exercise the same CSRF middleware as a browser request.
        $this->app->instance('env', 'local');
        $this->actingAs(User::create([
            'username' => 'admin', 'acc_id' => 1, 'f_name' => 'Test', 'l_name' => 'Admin',
            'phone_number' => '00000000000', 'password' => bcrypt('test-only'),
            'is_admin' => true, 'is_super_admin' => true,
        ]));
    }

    public function test_every_approval_and_deletion_rejects_get_and_requires_csrf(): void
    {
        $approvals = ['loan_confirm', 'payment_confirm', 'request_confirm'];
        $deletions = [
            'loan_delete' => '/loans/1',
            'payment_delete' => '/payments/1',
            'request_delete' => '/requests/1',
            'loan_forcedelete' => '/archived-loans/1',
            'delete_slider' => '/sliders/1',
            'delete_note' => '/users/1/notes/admin',
            'delete_user_note' => '/users/1/notes/member',
            'delete_instalment' => '/users/1/instalments/normal',
            'delete_instalment_force' => '/users/1/instalments/force',
            'notification_delete' => '/notifications/1',
            'expense_delete' => '/expenses/1',
        ];

        foreach ($approvals as $name) {
            $url = route($name, 1);
            $this->get($url)->assertStatus(405);
            $this->post($url)->assertStatus(419);
        }
        foreach ($deletions as $name => $url) {
            $this->assertSame($url, route($name, 1, false));
            $this->get($url)->assertStatus(405);
            $this->post($url, ['_method' => 'DELETE'])->assertStatus(419);
        }
    }

    public function test_super_admin_can_approve_and_delete_a_payment_using_the_rendered_forms(): void
    {
        $admin = auth()->user();
        $payment = $admin->Payment()->create(['payment' => 100, 'date_time' => '1405-01-01']);
        $approval = route('payment_confirm', $payment);
        $deletion = route('payment_delete', $payment);

        $this->get($approval)->assertStatus(405);
        $this->get($deletion)->assertStatus(405);
        $this->assertEquals(0, $payment->refresh()->is_proved);
        $this->assertNotSoftDeleted($payment);

        $page = $this->get(route('unproved1'))->assertOk();
        $document = HTMLDocument::createFromString($page->getContent(), LIBXML_NOERROR);
        $this->submitForm($document, $approval);
        $this->assertEquals(1, $payment->refresh()->is_proved);
        $this->assertSame('Test Admin', $payment->proved_by);
        $this->submitForm($document, $deletion);
        $this->assertSoftDeleted($payment);
    }

    public function test_payment_creation_records_the_full_name_only_when_approved(): void
    {
        $admin = auth()->user();
        $admin->update(['f_name' => str_repeat('آ', 150), 'l_name' => str_repeat('ب', 150)]);
        $form = [
            '_token' => session()->token(), 'user_id' => $admin->id, 'online_payment' => '0', 'payment' => 100,
            'loan_payment' => null, 'loan_payment_force' => null, 'payment_cost' => null,
            'proved_by' => 'Submitted name',
        ];
        $this->post(route('payment_create'), $form)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertNull($admin->Payment()->sole()->proved_by);

        $this->post(route('payment_create'), $form + ['is_proved' => 1])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($admin->f_name.' '.$admin->l_name, $admin->Payment()->proved()->sole()->proved_by);
    }

    private function submitForm(HTMLDocument $document, string $action): void
    {
        $form = $document->querySelector('form[action="'.$action.'"]');
        $this->assertNotNull($form);
        $this->assertSame('POST', strtoupper($form->getAttribute('method')));
        $this->assertNotNull($form->querySelector('button[type="submit"]'));

        $fields = [];
        foreach ($form->querySelectorAll('input[name]') as $input) {
            $fields[$input->getAttribute('name')] = $input->getAttribute('value');
        }
        $this->post($action, $fields)->assertRedirect();
    }
}
