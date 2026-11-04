<?php

namespace Tests\Feature;

use App\User;
use Carbon\Carbon;
use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Modules\BackOffice\Emails\TemplatedMail;
use Modules\BackOffice\Entities\TenantRentRevisal;
use Modules\BackOffice\Services\SystemMessenger;
use Modules\BackOffice\Services\SystemTemplateDefaults;
use Modules\Sales\Entities\TenantContract;

/** Rent revisal (spec 2026-10-15): window, popup save + tenant email, ARE email job, renewal rent default. */
class RentRevisalTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp()
    {
        parent::setUp();
        Mail::fake();
        SystemMessenger::$smsSender = function () { return true; };
        app('cache')->forget('spatie.permission.cache');
    }

    protected function tearDown()
    {
        SystemMessenger::$smsSender = 'sendSms';
        parent::tearDown();
    }

    private function as($user)
    {
        $this->flushSession();
        return $this->actingAs($user);
    }

    private function makeUser($username, $role)
    {
        $emp = DB::table('employees')->insertGetId(['employee_code' => strtoupper($username), 'employee_name' => ucfirst($username),
            'employee_contact_address' => 'x', 'employee_contact_no' => '91234567', 'employee_dob' => '1990-01-01', 'designation_id' => 37,
            'employee_status' => 1, 'created_by' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $roleId = DB::table('roles')->where('name', $role)->value('id');
        $id = DB::table('users')->insertGetId(['username' => $username, 'email' => $username . '@example.test', 'password' => bcrypt('x'),
            'user_type' => 'employee', 'user_type_id' => $emp, 'default_role' => $roleId, 'user_type_status' => 1, 'created_by' => 1,
            'created_at' => now(), 'updated_at' => now()]);
        DB::table('model_has_roles')->insert(['role_id' => $roleId, 'model_type' => 'App\User', 'model_id' => $id]);
        return User::find($id);
    }

    /** Make $user the only ARE of the building (assign_to null = current). */
    private function assignAre(User $user, $buildingId)
    {
        DB::table('preferred_buildings')->where('building_id', $buildingId)->whereNull('assign_to')->update(['assign_to' => now()]);
        $areId = DB::table('are_buildings')->insertGetId(['user_id' => $user->id, 'building_id' => $buildingId, 'assign_from' => now(),
            'created_at' => now(), 'updated_at' => now()]);
        DB::table('preferred_buildings')->insert(['building_id' => $buildingId, 'are_building_id' => $areId, 'assign_from' => now(),
            'created_at' => now(), 'updated_at' => now()]);
    }

    private $used = [];

    /** An active contract with a tenant email, moved to end in $days days, normal renewal status. Each call picks a new contract. */
    private function contractEndingIn($days)
    {
        $id = DB::table('tenant_contracts as tc')->join('tenant as t', 't.id', '=', 'tc.tenant_id')
            ->where('tc.tenant_contract_status', 1)->whereNotNull('t.tenant_contact_email')->where('t.tenant_contact_email', '<>', '')
            ->whereNotIn('tc.id', $this->used ?: [0])
            ->orderBy('tc.id', 'desc')->value('tc.id');
        $this->used[] = $id;
        DB::table('tenant_contracts')->where('id', $id)->update([
            'tenant_contract_valid_to_date' => Carbon::today()->addDays($days)->toDateString(),
            'tenant_renewal_termination_status' => 0,
        ]);
        DB::table('tenant_rent_revisals')->where('tenant_contract_id', $id)->delete();
        DB::table('tenant_rent_revisal_notices')->where('tenant_contract_id', $id)->delete();
        return TenantContract::find($id);
    }

    public function test_tables_models_and_templates_exist()
    {
        $c = $this->contractEndingIn(100);
        $r = TenantRentRevisal::create(['tenant_contract_id' => $c->id, 'current_rent' => 300, 'revised_rent' => 330, 'created_by' => 1]);
        $this->assertEquals($r->id, $c->fresh()->rentRevisal->id);
        $this->assertNotNull(SystemTemplateDefaults::get('rent_revisal_due_are'));
        $this->assertNotNull(SystemTemplateDefaults::get('rent_revision_tenant'));
        $this->assertTrue(DB::table('message_templates')->where('key', 'rent_revision_tenant')->exists());
        $this->assertTrue(DB::table('permissions')->where('name', 'rent_revisal')->exists());
    }

    public function test_system_messenger_sets_reply_to_only_when_given()
    {
        $to = new \Modules\BackOffice\Services\MessageRecipient('Tenant', 'tenant@example.test');
        $values = ['tenant_name' => 'Tenant', 'contract_no' => 'TAG1', 'building' => 'B', 'unit' => '1', 'contract_end' => '01/01/2027',
            'revised_rent' => '330.000', 'current_rent' => '300.000', 'revisal_note' => '', 'are_name' => 'Rashid', 'are_mobile' => '9'];
        SystemMessenger::send('rent_revision_tenant', $to, $values, ['reply_to' => ['email' => 'are@example.test', 'name' => 'Rashid']]);
        SystemMessenger::send('rent_revision_tenant', $to, $values);
        Mail::assertSent(TemplatedMail::class, function ($m) { return $m->hasReplyTo('are@example.test'); });
        Mail::assertSent(TemplatedMail::class, function ($m) { return !$m->hasReplyTo('are@example.test'); });
    }

    public function test_window_includes_both_ends_and_excludes_outside()
    {
        $admin = User::find(1);
        foreach ([89 => false, 90 => true, 150 => true, 151 => false] as $days => $in) {
            $c = $this->contractEndingIn($days);
            $this->assertSame($in, \Modules\BackOffice\Services\RentRevisal::inWindow($c->fresh()), "day $days");
            $this->assertSame($in, \Modules\BackOffice\Services\RentRevisal::windowQuery($admin)->where('tenant_contracts.id', $c->id)->exists(), "query day $days");
        }
    }

    public function test_window_skips_termination_and_started_renewals()
    {
        $c = $this->contractEndingIn(100);
        foreach ([0 => true, 1 => true, 4 => true, 2 => false, 3 => false, 5 => false, 6 => true, 7 => false, 8 => false, 9 => false] as $status => $in) {
            DB::table('tenant_contracts')->where('id', $c->id)->update(['tenant_renewal_termination_status' => $status]);
            $this->assertSame($in, \Modules\BackOffice\Services\RentRevisal::inWindow($c->fresh()), "status $status");
        }
    }

    /** Status 6 = the contract is itself a renewal now running (TAG2600484); once its own renewal exists it is done. */
    public function test_running_renewal_is_in_window_until_it_is_renewed_again()
    {
        $admin = User::find(1);
        $c = $this->contractEndingIn(100);
        DB::table('tenant_contracts')->where('id', $c->id)->update(['tenant_renewal_termination_status' => 6]);
        $this->assertTrue(\Modules\BackOffice\Services\RentRevisal::inWindow($c->fresh()));
        $this->assertTrue(\Modules\BackOffice\Services\RentRevisal::windowQuery($admin)->where('tenant_contracts.id', $c->id)->exists());

        $child = DB::table('tenant_contracts')->where('id', '<>', $c->id)->orderBy('id')->value('id');
        DB::table('tenant_contracts')->where('id', $child)->update(['tenant_contract_old_no' => $c->tenant_contract_no, 'tenant_renewal_termination_status' => 0]);
        $this->assertFalse(\Modules\BackOffice\Services\RentRevisal::inWindow($c->fresh()));
        $this->assertFalse(\Modules\BackOffice\Services\RentRevisal::windowQuery($admin)->where('tenant_contracts.id', $c->id)->exists());

        DB::table('tenant_contracts')->where('id', $child)->update(['tenant_renewal_termination_status' => 4]);   // renewal rejected
        $this->assertTrue(\Modules\BackOffice\Services\RentRevisal::inWindow($c->fresh()));
    }

    public function test_are_sees_only_own_buildings_and_due_count_skips_revised()
    {
        $are = $this->makeUser('rr_t_are', 'are');
        $other = $this->makeUser('rr_t_are2', 'are');
        $c = $this->contractEndingIn(100);
        $this->assignAre($are, $c->building_id);
        $svc = '\Modules\BackOffice\Services\RentRevisal';
        $this->assertTrue($svc::windowQuery($are)->where('tenant_contracts.id', $c->id)->exists());
        $this->assertFalse($svc::windowQuery($other)->where('tenant_contracts.id', $c->id)->exists());
        $this->assertTrue($svc::canRevise($c->fresh(), $are));
        $this->assertFalse($svc::canRevise($c->fresh(), $other));
        $this->assertEquals([$are->id], $svc::areUsers($c->fresh())->pluck('id')->all());
        $before = $svc::dueCount($are);
        TenantRentRevisal::create(['tenant_contract_id' => $c->id, 'current_rent' => 1, 'revised_rent' => 2, 'created_by' => $are->id]);
        $this->assertEquals($before - 1, $svc::dueCount($are));
        $this->assertFalse($svc::canRevise($c->fresh(), $are));
    }

    public function test_are_sends_revisal_and_tenant_gets_email_with_reply_to()
    {
        $are = $this->makeUser('rr_t_are', 'are');
        $c = $this->contractEndingIn(100);
        $this->assignAre($are, $c->building_id);
        $this->as($are)->get(route('rentRevisal.index'))->assertStatus(200)->assertSee($c->tenant_contract_no);
        $this->as($are)->get(route('rentRevisal.form', $c->id))->assertStatus(200);
        $res = $this->as($are)->post(route('rentRevisal.store', $c->id), ['revised_rent' => '330.500', 'note' => 'Market rate']);
        $res->assertStatus(200)->assertJson(['ok' => true]);
        $r = TenantRentRevisal::where('tenant_contract_id', $c->id)->first();
        $this->assertEquals(330.5, (float) $r->revised_rent);
        $this->assertEquals((float) $c->tenant_contract_rent, (float) $r->current_rent);
        $this->assertEquals('sent', $r->email_status);
        Mail::assertSent(TemplatedMail::class, function ($m) use ($are) {
            return $m->hasReplyTo($are->email) && strpos($m->bodyHtml, '330.500') !== false && strpos($m->bodyHtml, 'Market rate') !== false;
        });
    }

    public function test_second_revisal_is_refused()
    {
        $are = $this->makeUser('rr_t_are', 'are');
        $c = $this->contractEndingIn(100);
        $this->assignAre($are, $c->building_id);
        $this->as($are)->post(route('rentRevisal.store', $c->id), ['revised_rent' => '330']);
        $this->as($are)->post(route('rentRevisal.store', $c->id), ['revised_rent' => '400'])->assertStatus(422);
        $this->assertEquals(1, TenantRentRevisal::where('tenant_contract_id', $c->id)->count());
        Mail::assertSent(TemplatedMail::class, 1);
    }

    public function test_refused_outside_window_and_for_other_are()
    {
        $are = $this->makeUser('rr_t_are', 'are');
        $other = $this->makeUser('rr_t_are2', 'are');
        $c = $this->contractEndingIn(80);
        $this->assignAre($are, $c->building_id);
        $this->as($are)->post(route('rentRevisal.store', $c->id), ['revised_rent' => '330'])->assertStatus(422);
        $c2 = $this->contractEndingIn(100);
        $this->as($other)->post(route('rentRevisal.store', $c2->id), ['revised_rent' => '330'])->assertStatus(422);
        $this->assertEquals(0, TenantRentRevisal::whereIn('tenant_contract_id', [$c->id, $c2->id])->count());
    }

    public function test_rent_with_thousands_separator_saves_and_bad_rent_is_rejected()
    {
        $admin = User::find(1);
        $c = $this->contractEndingIn(100);
        $this->as($admin)->post(route('rentRevisal.store', $c->id), ['revised_rent' => '0'])->assertStatus(422);
        $this->as($admin)->post(route('rentRevisal.store', $c->id), ['revised_rent' => 'abc'])->assertStatus(422);
        $this->as($admin)->post(route('rentRevisal.store', $c->id), ['revised_rent' => '1,250.500', 'confirm_large' => 1])->assertStatus(200);
        $this->assertEquals(1250.5, (float) TenantRentRevisal::where('tenant_contract_id', $c->id)->value('revised_rent'));
    }

    public function test_tenant_without_email_saves_with_status()
    {
        $admin = User::find(1);
        $c = $this->contractEndingIn(100);
        DB::table('tenant')->where('id', $c->tenant_id)->update(['tenant_contact_email' => null, 'tenant_personal_email' => null]);
        $res = $this->as($admin)->post(route('rentRevisal.store', $c->id), ['revised_rent' => '330']);
        $res->assertStatus(200)->assertJsonFragment(['email_status' => 'skipped_no_address']);
        Mail::assertNothingSent();
    }

    public function test_user_without_permission_is_refused()
    {
        $user = $this->makeUser('rr_t_cc', 'call_center');
        $c = $this->contractEndingIn(100);
        $this->as($user)->get(route('rentRevisal.index'))->assertStatus(403);
        $this->as($user)->post(route('rentRevisal.store', $c->id), ['revised_rent' => '330'])->assertStatus(403);
    }

    public function test_notify_ares_emails_once_and_skips_revised_and_unassigned()
    {
        $svc = '\Modules\BackOffice\Services\RentRevisal';
        $are = $this->makeUser('rr_t_are', 'are');
        $c = $this->contractEndingIn(118);
        $this->assignAre($are, $c->building_id);
        // only our contract counts: mark every other window contract as already notified
        $notified = DB::table('tenant_rent_revisal_notices')->pluck('tenant_contract_id')->all();
        foreach ($svc::windowQuery(User::find(1))->where('tenant_contracts.id', '<>', $c->id)->pluck('tenant_contracts.id')->unique()->diff($notified) as $id) {
            DB::table('tenant_rent_revisal_notices')->insert(['tenant_contract_id' => $id, 'are_user_id' => 1, 'created_at' => now(), 'updated_at' => now()]);
        }
        $this->assertEquals(1, $svc::notifyAres());
        $this->assertEquals(0, $svc::notifyAres());
        Mail::assertSent(TemplatedMail::class, 1);
        Mail::assertSent(TemplatedMail::class, function ($m) use ($are) { return $m->hasTo($are->email); });

        $c2 = $this->contractEndingIn(110);
        TenantRentRevisal::create(['tenant_contract_id' => $c2->id, 'current_rent' => 1, 'revised_rent' => 2, 'created_by' => 1]);
        $c3 = $this->contractEndingIn(105);
        DB::table('preferred_buildings')->where('building_id', $c3->building_id)->whereNull('assign_to')->update(['assign_to' => now()]);
        $svc::notifyAres();
        $this->assertFalse(DB::table('tenant_rent_revisal_notices')->where('tenant_contract_id', $c2->id)->exists());
        $this->assertFalse(DB::table('tenant_rent_revisal_notices')->where('tenant_contract_id', $c3->id)->exists());
    }

    public function test_renewal_rent_default_order()
    {
        $svc = '\Modules\BackOffice\Services\RentRevisal';
        $c = $this->contractEndingIn(100);
        DB::table('tenant_renewal_forms')->where('tenant_contract_id', $c->id)->delete();
        $this->assertEquals((float) $c->tenant_contract_rent, $svc::renewalRent($c->fresh()));
        TenantRentRevisal::create(['tenant_contract_id' => $c->id, 'current_rent' => $c->tenant_contract_rent, 'revised_rent' => 777.5, 'created_by' => 1]);
        $this->assertEquals(777.5, $svc::renewalRent($c->fresh()));
        DB::table('tenant_renewal_forms')->insert(['tenant_contract_id' => $c->id, 'tenant_contract_rent' => 650, 'tenant_contract_start_date' => '2027-01-01',
            'tenant_contract_valid_to_date' => '2027-12-31', 'tenant_contract_payment_type' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $this->assertEquals(650.0, $svc::renewalRent($c->fresh()));
    }

    public function test_renewal_popup_shows_revised_rent()
    {
        $c = $this->contractEndingIn(100);
        DB::table('tenant_renewal_forms')->where('tenant_contract_id', $c->id)->delete();
        TenantRentRevisal::create(['tenant_contract_id' => $c->id, 'current_rent' => $c->tenant_contract_rent, 'revised_rent' => 777.5, 'created_by' => 1]);
        $this->as(User::find(1))->post(route('renewalTemplatePdf'), ['tenant_contract_id' => $c->id])->assertStatus(200)->assertSee('777.500')
            ->assertSee('Rent revised:')->assertSee('<strong>OMR 777.500</strong>')->assertDontSee('This form was saved with');
    }

    public function test_renewal_popup_has_no_revisal_note_for_a_draft_or_no_revisal()
    {
        $c = $this->contractEndingIn(100);
        DB::table('tenant_renewal_forms')->where('tenant_contract_id', $c->id)->delete();
        $this->as(User::find(1))->post(route('renewalTemplatePdf'), ['tenant_contract_id' => $c->id])->assertStatus(200)->assertDontSee('Rent revised:');
        TenantRentRevisal::create(['tenant_contract_id' => $c->id, 'current_rent' => $c->tenant_contract_rent, 'revised_rent' => 777.5,
            'status' => TenantRentRevisal::DRAFT, 'created_by' => 1]);
        $this->as(User::find(1))->post(route('renewalTemplatePdf'), ['tenant_contract_id' => $c->id])->assertStatus(200)
            ->assertDontSee('Rent revised:')->assertDontSee('777.500');
    }

    public function test_large_rent_change_needs_confirmation()
    {
        $admin = User::find(1);
        $c = $this->contractEndingIn(100);
        $big = number_format((float) $c->tenant_contract_rent * 10 + 1, 3, '.', '');
        $this->as($admin)->post(route('rentRevisal.store', $c->id), ['revised_rent' => $big])
            ->assertStatus(422)->assertJson(['needs_confirm' => true]);
        $this->assertFalse(TenantRentRevisal::where('tenant_contract_id', $c->id)->exists());
        Mail::assertNothingSent();
        $this->as($admin)->post(route('rentRevisal.store', $c->id), ['revised_rent' => $big, 'confirm_large' => 1])->assertStatus(200);
        $this->assertTrue(TenantRentRevisal::where('tenant_contract_id', $c->id)->exists());
    }

    public function test_rent_above_column_range_is_rejected()
    {
        $c = $this->contractEndingIn(100);
        $this->as(User::find(1))->post(route('rentRevisal.store', $c->id), ['revised_rent' => '1000000000000', 'confirm_large' => 1])
            ->assertStatus(422);
        $this->assertFalse(TenantRentRevisal::where('tenant_contract_id', $c->id)->exists());
    }

    public function test_other_are_cannot_view_a_revisal()
    {
        $are = $this->makeUser('rr_t_are', 'are');
        $other = $this->makeUser('rr_t_are2', 'are');
        $c = $this->contractEndingIn(100);
        $this->assignAre($are, $c->building_id);
        TenantRentRevisal::create(['tenant_contract_id' => $c->id, 'current_rent' => 1, 'revised_rent' => 2, 'created_by' => $are->id]);
        $this->as($are)->get(route('rentRevisal.form', $c->id))->assertStatus(200);
        $this->as($other)->get(route('rentRevisal.form', $c->id))->assertStatus(422);
    }

    public function test_renewal_contract_screen_shows_revised_rent()
    {
        $c = $this->contractEndingIn(100);
        DB::table('tenant_renewal_forms')->where('tenant_contract_id', $c->id)->delete();
        TenantRentRevisal::create(['tenant_contract_id' => $c->id, 'current_rent' => $c->tenant_contract_rent, 'revised_rent' => 777.5, 'created_by' => 1]);
        $this->as(User::find(1))->get(route('tenantRenewalNewContract', $c->id))->assertStatus(200)->assertSee('777.500');
    }

    public function test_renewal_popup_prefers_renewal_form_over_revisal()
    {
        $c = $this->contractEndingIn(100);
        DB::table('tenant_renewal_forms')->where('tenant_contract_id', $c->id)->delete();
        TenantRentRevisal::create(['tenant_contract_id' => $c->id, 'current_rent' => $c->tenant_contract_rent, 'revised_rent' => 777.5, 'created_by' => 1]);
        DB::table('tenant_renewal_forms')->insert(['tenant_contract_id' => $c->id, 'tenant_contract_rent' => 654.321, 'tenant_contract_start_date' => '2027-01-01',
            'tenant_contract_valid_to_date' => '2027-12-31', 'tenant_contract_payment_type' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $res = $this->as(User::find(1))->post(route('renewalTemplatePdf'), ['tenant_contract_id' => $c->id]);
        $res->assertStatus(200)->assertSee('name="tenant_contract_rent" value="654.321"')->assertDontSee('value="777.500"')
            ->assertSee('<strong>OMR 777.500</strong>')->assertSee('This form was saved with OMR 654.321.');
    }

    public function test_save_draft_does_not_email_and_list_shows_draft()
    {
        $are = $this->makeUser('rr_t_are', 'are');
        $c = $this->contractEndingIn(100);
        $this->assignAre($are, $c->building_id);
        $rent = number_format((float) $c->tenant_contract_rent + 10, 3, '.', '');
        $this->as($are)->post(route('rentRevisal.store', $c->id), ['revised_rent' => $rent, 'action' => 'draft'])
            ->assertStatus(200)->assertJson(['ok' => true]);
        $r = TenantRentRevisal::where('tenant_contract_id', $c->id)->first();
        $this->assertEquals('draft', $r->status);
        $this->assertNull($r->email_status);
        Mail::assertNothingSent();
        $this->as($are)->get(route('rentRevisal.index', ['revisal' => 'draft']))->assertStatus(200)
            ->assertSee($c->tenant_contract_no)->assertSee('Draft');
        $this->as($are)->get(route('rentRevisal.form', $c->id))->assertStatus(200)->assertSee($rent)->assertSee('Send now')->assertSee('Save as draft');
    }

    public function test_draft_can_be_edited_then_sent_then_locked()
    {
        $are = $this->makeUser('rr_t_are', 'are');
        $c = $this->contractEndingIn(100);
        $this->assignAre($are, $c->building_id);
        $base = (float) $c->tenant_contract_rent;
        $first = number_format($base + 5, 3, '.', '');
        $second = number_format($base + 7, 3, '.', '');
        $this->as($are)->post(route('rentRevisal.store', $c->id), ['revised_rent' => $first, 'action' => 'draft'])->assertStatus(200);
        $this->as($are)->post(route('rentRevisal.store', $c->id), ['revised_rent' => $second, 'action' => 'draft'])->assertStatus(200);
        $this->assertEquals(1, TenantRentRevisal::where('tenant_contract_id', $c->id)->count());
        $this->assertEquals((float) $second, (float) TenantRentRevisal::where('tenant_contract_id', $c->id)->value('revised_rent'));
        $this->as($are)->post(route('rentRevisal.store', $c->id), ['revised_rent' => $second, 'action' => 'send'])->assertStatus(200);
        $r = TenantRentRevisal::where('tenant_contract_id', $c->id)->first();
        $this->assertEquals('sent', $r->status);
        $this->assertEquals('sent', $r->email_status);
        Mail::assertSent(TemplatedMail::class, 1);
        $this->as($are)->post(route('rentRevisal.store', $c->id), ['revised_rent' => $first, 'action' => 'draft'])->assertStatus(422);
    }

    public function test_draft_does_not_change_renewal_rent_or_due_count()
    {
        $svc = '\Modules\BackOffice\Services\RentRevisal';
        $are = $this->makeUser('rr_t_are', 'are');
        $c = $this->contractEndingIn(100);
        $this->assignAre($are, $c->building_id);
        DB::table('tenant_renewal_forms')->where('tenant_contract_id', $c->id)->delete();
        $before = $svc::dueCount($are);
        TenantRentRevisal::create(['tenant_contract_id' => $c->id, 'current_rent' => $c->tenant_contract_rent, 'revised_rent' => 777.5,
            'status' => 'draft', 'created_by' => $are->id]);
        $this->assertEquals((float) $c->tenant_contract_rent, $svc::renewalRent($c->fresh()));
        $this->assertEquals($before, $svc::dueCount($are));
        $this->assertTrue($svc::canRevise($c->fresh(), $are));
    }

    public function test_are_dashboard_has_rent_revisal_due_count()
    {
        $are = $this->makeUser('rr_t_are', 'are');
        $c = $this->contractEndingIn(100);
        $this->assignAre($are, $c->building_id);
        $this->actingAs($are);
        $data = app(\App\Http\Controllers\DashboardController::class)->areDashboard(request(), true);
        $this->assertEquals(\Modules\BackOffice\Services\RentRevisal::dueCount($are), $data['rentRevisalDueCount']);
        $this->assertGreaterThanOrEqual(1, $data['rentRevisalDueCount']);
    }

    /** The card counts drafts too, so the list it opens must show them (a draft was counted but hidden, 18/10/2026). */
    public function test_dashboard_card_list_shows_what_the_card_counts_including_drafts()
    {
        $are = $this->makeUser('rr_t_are', 'are');
        $c = $this->contractEndingIn(100);
        $this->assignAre($are, $c->building_id);
        TenantRentRevisal::create(['tenant_contract_id' => $c->id, 'current_rent' => $c->tenant_contract_rent, 'revised_rent' => 777.5,
            'status' => 'draft', 'created_by' => $are->id]);
        $count = \Modules\BackOffice\Services\RentRevisal::dueCount($are);
        $page = $this->as($are)->get(route('rentRevisal.index', ['revisal' => 'due']))->assertStatus(200)->assertSee($c->tenant_contract_no);
        $this->assertEquals($count, $page->viewData('contracts')->total());
        $this->as($are)->get(route('dashboard'))->assertSee(route('rentRevisal.index', ['revisal' => 'due']), false);
    }
}
