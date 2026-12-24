<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Appraisal;
use App\Models\Attendance;
use App\Models\Department;
use App\Models\EmployeeLeave;
use App\Models\EmployeeLoan;
use App\Models\User;
use App\Services\LoanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Staff overview, loans and reviews. */
class StaffCareController extends Controller
{
    public function dashboard(): View
    {
        $hotel = $this->hotel();
        $today = today()->toDateString();

        // A menu that is off stays off here too.
        return view('pages.index-hr', [
            'hotel' => $hotel,
            'staff' => User::where('is_active', true)->count(),
            'attendance' => $hotel->hasMenu('attendance')
                ? Attendance::where('date', $today)->toBase()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status') : null,
            'departments' => Department::where('is_active', true)->withCount(['employees' => fn ($q) => $q->where('is_active', true)])->orderByDesc('employees_count')->get(),
            'leaves' => $hotel->hasMenu('leave')
                ? EmployeeLeave::with('employee.department')->whereIn('status', ['APPROVED', 'PENDING'])->where('end_date', '>=', $today)->orderBy('start_date')->limit(10)->get() : null,
            'newest' => User::with('department')->where('is_active', true)->whereNotNull('joining_date')->orderByDesc('joining_date')->limit(6)->get(),
        ]);
    }

    public function loans(): View
    {
        return view('pages.employees-loan', [
            'loans' => EmployeeLoan::with(['employee', 'repayments'])->latest('given_on')->latest('id')->paginate(20),
            'total' => (float) EmployeeLoan::sum('amount'),
            'repaid' => (float) EmployeeLoan::sum('repaid'),
            'employees' => User::where('is_active', true)->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function storeLoan(Request $request, LoanService $service): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => 'required|tenant_exists:users',
            'amount' => 'required|numeric|min:1|max:99999999',
            'installment' => 'required|numeric|min:0|lte:amount',
            'given_on' => 'required|date|before_or_equal:today',
            'purpose' => 'nullable|string|max:255',
        ]);
        $person = User::findOrFail($data['user_id']);
        $this->notForOneself($request->user(), $person);
        $service->give($person, $data, $request->user()->id);

        return back()->with('success', 'Saved.');
    }

    public function repayLoan(Request $request, LoanService $service, EmployeeLoan $loan): RedirectResponse
    {
        $data = $request->validate(['amount' => 'required|numeric|min:0.01|max:99999999']);
        $this->notForOneself($request->user(), $loan->employee);
        $service->repayByHand($loan, (float) $data['amount']);

        return back()->with('success', 'Saved.');
    }

    public function appraisals(Request $request): View
    {
        return view('pages.employees-appraisal', [
            'appraisals' => Appraisal::with(['employee.department', 'reviewer'])
                // Nobody reads their own review here, except the owner.
                ->when($request->user()->role !== 'HOTEL_OWNER', fn ($q) => $q->where('user_id', '!=', $request->user()->id))
                ->latest('reviewed_on')->latest('id')->paginate(15),
            'employees' => User::where('is_active', true)->whereKeyNot($request->user()->id)->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function storeAppraisal(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => 'required|tenant_exists:users|not_in:'.$request->user()->id,
            'reviewed_on' => 'required|date|before_or_equal:today',
            'rating' => 'required|integer|between:1,5',
            'comment' => 'nullable|string|max:2000',
        ]);
        Appraisal::create([...$data, 'reviewer_id' => $request->user()->id]);

        return back()->with('success', 'Saved.');
    }

    /** Money for yourself is entered by someone else; the owner may do it. */
    private function notForOneself(User $actor, User $person): void
    {
        abort_if($actor->is($person) && $actor->role !== 'HOTEL_OWNER', 403);
    }
}
