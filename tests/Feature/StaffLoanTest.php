<?php

namespace Tests\Feature;

use App\Exceptions\ActionNotAllowed;
use App\Models\Appraisal;
use App\Models\EmployeeLoan;
use App\Models\Hotel;
use App\Models\Payroll;
use App\Models\User;
use App\Services\PayrollService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\OpensHotels;
use Tests\TestCase;

/** Staff loans come back exactly once, and reviews stay inside the hotel. */
class StaffLoanTest extends TestCase
{
    use OpensHotels, RefreshDatabase;

    private Hotel $hotel;

    private User $owner;

    private User $cleaner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->hotel = $this->openHotel();
        $this->owner = $this->owner($this->hotel);
        $this->cleaner = $this->staff($this->hotel, 'HOUSEKEEPER');
        $this->cleaner->forceFill(['salary' => 10000])->save();
        $this->actingAs($this->owner);
    }

    private function lend(float $amount, float $part, ?User $to = null): EmployeeLoan
    {
        $this->post(route('hrms.loans.store'), ['user_id' => ($to ?? $this->cleaner)->id, 'amount' => $amount, 'installment' => $part, 'given_on' => today()->toDateString()])->assertSessionHasNoErrors();

        return EmployeeLoan::withoutGlobalScopes()->latest('id')->firstOrFail();
    }

    private function sheet(): Payroll
    {
        $this->post(route('hrms.payroll.generate'), ['month_year' => now()->format('Y-m')])->assertSessionHasNoErrors();

        return Payroll::withoutGlobalScopes()->where('user_id', $this->cleaner->id)->firstOrFail();
    }

    public function test_a_salary_paid_by_someone_else_meanwhile_is_not_changed(): void
    {
        $this->lend(5000, 3000);
        $seenEarlier = $this->sheet();
        $this->post(route('hrms.payroll.pay', $seenEarlier), ['payment_method' => 'CASH'])->assertSessionHasNoErrors();

        $this->assertSame('PENDING', $seenEarlier->status);
        $this->assertThrows(fn () => app(PayrollService::class)->adjust($seenEarlier, 500, 0, 0), ActionNotAllowed::class);
        $this->assertEquals(7000, (float) $seenEarlier->refresh()->net_salary);
    }

    public function test_the_monthly_part_leaves_the_salary_and_the_loan_once(): void
    {
        $loan = $this->lend(5000, 3000);
        $row = $this->sheet();
        $this->assertEquals([3000, 7000], [(float) $row->loan_deduction, (float) $row->net_salary]);
        $this->assertEquals(0, (float) $loan->refresh()->repaid, 'nothing is paid back before the salary is paid');

        $this->post(route('hrms.payroll.pay', $row), ['payment_method' => 'CASH'])->assertSessionHasNoErrors();
        $this->post(route('hrms.payroll.pay', $row), ['payment_method' => 'CASH'])->assertSessionHasErrors();
        $this->assertEquals([3000, 2000], [(float) $loan->refresh()->repaid, $loan->due()]);
        $this->assertSame(1, $loan->repayments()->count());
    }

    public function test_two_loans_share_one_deduction_and_the_oldest_takes_the_extra(): void
    {
        $old = $this->lend(4000, 1000);
        $new = $this->lend(2000, 500);
        $row = $this->sheet();
        $this->assertEquals(1500, (float) $row->loan_deduction);
        $this->put(route('hrms.payroll.update', $row), ['allowances' => 0, 'overtime_amount' => 0, 'deductions' => 0, 'loan_deduction' => 2500])->assertSessionHasNoErrors();
        $this->post(route('hrms.payroll.pay', $row), ['payment_method' => 'CASH'])->assertSessionHasNoErrors();
        $this->assertEquals([2000, 500, 7500], [(float) $old->refresh()->repaid, (float) $new->refresh()->repaid, (float) $row->refresh()->net_salary]);
    }

    public function test_money_handed_in_never_makes_the_loan_negative(): void
    {
        $loan = $this->lend(3000, 3000);
        $row = $this->sheet();
        $this->post(route('hrms.loans.repay', $loan), ['amount' => 3001])->assertSessionHasErrors();
        $this->post(route('hrms.loans.repay', $loan), ['amount' => 2000])->assertSessionHasNoErrors();

        // The sheet still holds 3,000 while 1,000 is owed: paying stops until it is saved again.
        $this->post(route('hrms.payroll.pay', $row), ['payment_method' => 'CASH'])->assertSessionHasErrors();
        $this->assertSame('PENDING', $row->refresh()->status);
        $this->put(route('hrms.payroll.update', $row), ['allowances' => 0, 'overtime_amount' => 0, 'deductions' => 0])->assertSessionHasNoErrors();
        $this->post(route('hrms.payroll.pay', $row), ['payment_method' => 'CASH'])->assertSessionHasNoErrors();
        $this->assertEquals([0, 9000], [$loan->refresh()->due(), (float) $row->refresh()->net_salary]);
    }

    public function test_a_loan_never_takes_more_than_the_salary(): void
    {
        $this->lend(50000, 50000);
        $row = $this->sheet();
        $this->assertEquals([10000, 0], [(float) $row->loan_deduction, (float) $row->net_salary]);
    }

    public function test_who_may_do_what(): void
    {
        $manager = $this->staff($this->hotel, 'MANAGER');
        $loan = $this->lend(1000, 0, $manager);
        $this->actingAs($manager)->post(route('hrms.loans.store'), ['user_id' => $manager->id, 'amount' => 9, 'installment' => 0, 'given_on' => today()->toDateString()])->assertForbidden();
        $this->post(route('hrms.loans.repay', $loan), ['amount' => 1000])->assertForbidden();
        $this->post(route('hrms.appraisals.store'), ['user_id' => $manager->id, 'rating' => 5, 'reviewed_on' => today()->toDateString()])->assertSessionHasErrors('user_id');

        $this->actingAs($this->cleaner)->get(route('hrms.loans'))->assertForbidden();
        $this->get(route('hrms.appraisals'))->assertForbidden();

        $other = $this->owner($this->openHotel());
        $this->actingAs($other)->post(route('hrms.loans.repay', $loan), ['amount' => 1])->assertNotFound();
        $this->post(route('hrms.loans.store'), ['user_id' => $this->cleaner->id, 'amount' => 9, 'installment' => 0, 'given_on' => today()->toDateString()])->assertSessionHasErrors('user_id');
        $this->post(route('hrms.appraisals.store'), ['user_id' => $this->cleaner->id, 'rating' => 5, 'reviewed_on' => today()->toDateString()])->assertSessionHasErrors('user_id');
        $this->assertEquals(0, (float) $loan->refresh()->repaid);
    }

    public function test_reviews_are_hidden_from_the_person_reviewed(): void
    {
        $manager = $this->staff($this->hotel, 'MANAGER');
        foreach ([[$manager, 'Private view of the manager'], [$this->cleaner, 'Works carefully']] as [$who, $text]) {
            $this->post(route('hrms.appraisals.store'), ['user_id' => $who->id, 'rating' => 4, 'reviewed_on' => today()->toDateString(), 'comment' => $text])->assertSessionHasNoErrors();
        }
        $this->assertSame(2, Appraisal::withoutGlobalScopes()->count());
        $this->get(route('hrms.appraisals'))->assertSee('Private view of the manager')->assertSee('Works carefully');
        $this->actingAs($manager)->get(route('hrms.appraisals'))->assertDontSee('Private view of the manager')->assertSee('Works carefully');
    }

    public function test_menus_that_are_off_close_the_pages(): void
    {
        $this->hotel->forceFill(['menus_off' => ['loans', 'appraisals']])->save();
        $this->get(route('hrms.loans'))->assertForbidden();
        $this->get(route('hrms.appraisals'))->assertForbidden();
        $this->get('/')->assertOk()->assertDontSee(route('hrms.loans'))->assertDontSee(route('hrms.appraisals'));
    }
}
