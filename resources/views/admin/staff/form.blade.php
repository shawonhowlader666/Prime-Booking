@extends('layouts.admin')
@section('title', ($member->exists ? 'Edit ' . $member->name : 'Add Staff') . ' | PRIME BOOKING Admin')
@section('content')
@include('admin.staff._head', ['title' => $member->exists ? 'Edit ' . $member->name : 'Add Staff'])
@php
    $val = fn (string $f) => old($f, $member->{$f} instanceof \DateTimeInterface ? $member->{$f}->format('Y-m-d') : $member->{$f});
    $days = array_map('intval', (array) old('weekly_off', $errors->any() ? [] : ($member->weekly_off ?? [])));
    $input = function (string $name, string $label, string $type = 'text', bool $required = false, string $extra = '') use ($val, $errors) {
        $bad = $errors->has($name);
        return '<label class="st-label" for="f-' . $name . '">' . e($label) . ($required ? ' <span style="color:#d4380d">*</span>' : '') . '</label>'
            . '<input id="f-' . $name . '" type="' . $type . '" name="' . $name . '" value="' . e($val($name)) . '" class="form-control' . ($bad ? ' is-invalid' : '') . '" ' . ($required ? 'required ' : '') . $extra . '>'
            . ($bad ? '<div class="invalid-feedback">' . e($errors->first($name)) . '</div>' : '');
    };
@endphp
<div class="page-content-area" style="padding-top:16px; max-width:1080px;">
<form method="POST" action="{{ $member->exists ? route('admin.staff.update', $member->id) : route('admin.staff.store') }}" autocomplete="off">
    @csrf
    @if($member->exists) @method('PUT') @endif
    @if($link)<input type="hidden" name="link_user_id" value="{{ $link->id }}">@endif

    <section class="st-card"><h2>Person</h2><div class="st-body row g-3">
        <div class="col-md-6">{!! $input('name', 'Full name', 'text', true, 'maxlength="100"') !!}</div>
        <div class="col-md-3">{!! $input('phone', 'Phone', 'tel', true, 'maxlength="20" placeholder="01XXXXXXXXX"') !!}</div>
        <div class="col-md-3">{!! $input('email', $member->user_id ? 'Sign-in e-mail' : 'E-mail', 'email', (bool) $member->user_id) !!}</div>
        <div class="col-md-3">{!! $input('date_of_birth', 'Date of birth', 'date') !!}</div>
        <div class="col-md-3"><label class="st-label" for="f-gender">Gender</label><select id="f-gender" name="gender" class="form-select"><option value="">—</option>@foreach(['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $k => $l)<option value="{{ $k }}" @selected($val('gender') === $k)>{{ $l }}</option>@endforeach</select></div>
        <div class="col-md-3"><label class="st-label" for="f-blood">Blood group</label><select id="f-blood" name="blood_group" class="form-select"><option value="">—</option>@foreach(['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $g)<option @selected($val('blood_group') === $g)>{{ $g }}</option>@endforeach</select></div>
        @if($seePapers)<div class="col-md-3">{!! $input('nid_number', 'NID / passport number') !!}</div>@endif
        <div class="col-md-6">{!! $input('address', 'Address') !!}</div>
        <div class="col-md-3">{!! $input('emergency_name', 'Emergency contact') !!}</div>
        <div class="col-md-3">{!! $input('emergency_phone', 'Emergency phone', 'tel') !!}</div>
    </div></section>

    <section class="st-card"><h2>Job</h2><div class="st-body row g-3">
        <div class="col-md-3">{!! $input('employee_code', 'Employee code', 'text', false, 'placeholder="Given automatically"') !!}</div>
        <div class="col-md-3">{!! $input('designation', 'Designation', 'text', false, 'placeholder="e.g. Front Desk Officer"') !!}</div>
        <div class="col-md-3"><label class="st-label" for="f-dep">Department</label><select id="f-dep" name="department_id" class="form-select"><option value="">—</option>@foreach($departments as $d)<option value="{{ $d->id }}" @selected((int) $val('department_id') === $d->id)>{{ $d->name }}</option>@endforeach</select></div>
        <div class="col-md-3"><label class="st-label" for="f-man">Reports to</label><select id="f-man" name="manager_id" class="form-select"><option value="">—</option>@foreach($managers as $p)<option value="{{ $p->id }}" @selected((int) $val('manager_id') === $p->id)>{{ $p->name }} ({{ $p->employee_code }})</option>@endforeach</select></div>
        <div class="col-md-3"><label class="st-label" for="f-type">Employment</label><select id="f-type" name="employment_type" class="form-select">@foreach(\App\Models\StaffMember::EMPLOYMENT_TYPES as $k => $l)<option value="{{ $k }}" @selected($val('employment_type') === $k)>{{ $l }}</option>@endforeach</select></div>
        <div class="col-md-3">{!! $input('joined_on', 'Joining date', 'date', true) !!}</div>
        <div class="col-md-3">{!! $input('probation_ends_on', 'Probation ends', 'date') !!}</div>
        <div class="col-6 col-md-3">{!! $input('shift_start', 'Shift starts', 'time', true) !!}</div>
        <div class="col-6 col-md-3">{!! $input('shift_end', 'Shift ends', 'time', true) !!}</div>
        <div class="col-12"><span class="st-label d-block">Weekly off</span><div class="d-flex flex-wrap gap-3">@foreach(\App\Models\StaffMember::WEEKDAYS as $n => $l)<label class="d-inline-flex align-items-center gap-1" style="font-size:13px;"><input type="checkbox" class="form-check-input m-0" name="weekly_off[]" value="{{ $n }}" @checked(in_array($n, $days, true))> {{ $l }}</label>@endforeach</div></div>
    </div></section>

    @if($maySalary)
    <section class="st-card"><h2>Monthly salary (৳)</h2><div class="st-body row g-3">
        @foreach(['basic_salary' => 'Basic', 'house_allowance' => 'House rent', 'medical_allowance' => 'Medical', 'transport_allowance' => 'Transport'] as $f => $l)
        <div class="col-6 col-md-3">{!! $input($f, $l, 'number', false, 'min="0" step="0.01" data-salary') !!}</div>
        @endforeach
        <div class="col-md-3"><label class="st-label" for="f-pay">Paid by</label><select id="f-pay" name="salary_method" class="form-select">@foreach(\App\Models\StaffMember::PAY_METHODS as $k => $l)<option value="{{ $k }}" @selected($val('salary_method') === $k)>{{ $l }}</option>@endforeach</select></div>
        <div class="col-md-6">{!! $input('salary_account', 'Bank / mobile account', 'text', false, 'placeholder="Bank, branch, account number"') !!}</div>
        <div class="col-md-3 d-flex align-items-end" style="font-size:14px;">Total:&nbsp;<strong id="stSalary">৳0</strong></div>
    </div></section>
    <script>(function(){const f=document.querySelectorAll('[data-salary]'),t=()=>document.getElementById('stSalary').textContent='৳'+Array.from(f).reduce((s,i)=>s+(parseFloat(i.value)||0),0).toLocaleString('en-IN');f.forEach(i=>i.addEventListener('input',t));t();})();</script>
    @endif

    @if(! $member->exists && $mayAccess)
    <section class="st-card"><h2><label class="m-0 d-inline-flex align-items-center gap-2" style="cursor:pointer;"><input type="checkbox" class="form-check-input m-0" name="give_login" value="1" id="stGive" @checked(old('give_login', $link ? 1 : 0))> {{ $link ? 'Keep the login of ' . $link->email . ', limited to a role' : 'Give a panel login' }}</label></h2>
        <div class="st-body row g-3" id="stLogin">
            <div class="col-md-4"><label class="st-label" for="f-role">Role <span style="color:#d4380d">*</span></label><select id="f-role" name="staff_role_id" class="form-select @error('staff_role_id') is-invalid @enderror"><option value="">Choose a role</option>@foreach($roles as $r)<option value="{{ $r->id }}" @selected((int) old('staff_role_id') === $r->id)>{{ $r->name }}</option>@endforeach</select>@error('staff_role_id')<div class="invalid-feedback">{{ $message }}</div>@enderror<div class="st-muted mt-1">Which menus and submenus the person sees comes from the role. You can change the ticks for this person after saving.</div></div>
            @unless($link)
            <div class="col-md-4"><label class="st-label" for="f-le">Sign-in e-mail <span style="color:#d4380d">*</span></label><input id="f-le" type="email" name="login_email" value="{{ old('login_email') }}" class="form-control @error('login_email') is-invalid @enderror">@error('login_email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-4">@include('admin.staff._password')</div>
            @endunless
        </div>
    </section>
    <script>(function(){const g=document.getElementById('stGive'),b=document.getElementById('stLogin'),s=()=>{b.style.display=g.checked?'':'none';b.querySelectorAll('input,select').forEach(i=>i.disabled=!g.checked)};g.addEventListener('change',s);s();
        const e=document.getElementById('f-email'),l=document.getElementById('f-le');if(e&&l)e.addEventListener('change',()=>{if(!l.value)l.value=e.value});})();</script>
    @endif

    <section class="st-card"><h2>Notes</h2><div class="st-body"><textarea name="notes" class="form-control" rows="3" maxlength="2000" aria-label="Notes">{{ $val('notes') }}</textarea></div></section>

    <div class="d-flex gap-2"><button class="btn-add-primary" style="height:38px; padding:0 20px;">{{ $member->exists ? 'Save changes' : 'Add staff' }}</button><a href="{{ $member->exists ? route('admin.staff.show', $member->id) : route('admin.staff.index') }}" class="btn-tbl-copy" style="height:38px;">Cancel</a></div>
</form>
</div>
@endsection
