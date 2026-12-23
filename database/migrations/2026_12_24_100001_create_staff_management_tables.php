<?php

use App\Models\StaffRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Staff of Prime Booking itself: roles with ticked permissions, employee records,
 * attendance, leave, salary. A staff member may or may not have a panel login (user_id).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_roles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('slug', 90)->unique();
            $table->string('description')->nullable();
            $table->string('color', 9)->default('#1890ff');
            $table->json('permissions')->nullable();
            $table->boolean('full_access')->default(false);
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });

        Schema::create('staff_departments', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('description')->nullable();
            $table->timestamps();
        });

        Schema::create('staff_members', function (Blueprint $table) {
            $table->id();
            $table->string('employee_code', 30)->unique();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->foreignId('staff_role_id')->nullable()->constrained('staff_roles')->restrictOnDelete();
            // Ticks added to or taken away from the role for this one person.
            $table->json('permission_grants')->nullable();
            $table->json('permission_denies')->nullable();
            $table->foreignId('department_id')->nullable()->constrained('staff_departments')->nullOnDelete();
            $table->foreignId('manager_id')->nullable()->constrained('staff_members')->nullOnDelete();

            $table->string('name', 100);
            $table->string('email')->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('designation', 100)->nullable();
            $table->string('employment_type', 20)->default('full_time');
            $table->string('status', 20)->default('active')->index(); // active, resigned, terminated
            $table->date('joined_on');
            $table->date('probation_ends_on')->nullable();
            $table->date('left_on')->nullable();
            $table->string('leaving_reason', 500)->nullable();

            $table->string('shift_start', 5)->default('09:00');
            $table->string('shift_end', 5)->default('18:00');
            $table->json('weekly_off')->nullable(); // ISO weekdays, 5 = Friday

            $table->decimal('basic_salary', 12, 2)->default(0);
            $table->decimal('house_allowance', 12, 2)->default(0);
            $table->decimal('medical_allowance', 12, 2)->default(0);
            $table->decimal('transport_allowance', 12, 2)->default(0);
            $table->string('salary_method', 20)->default('cash');
            $table->text('salary_account')->nullable(); // encrypted

            $table->text('nid_number')->nullable();     // encrypted
            $table->date('date_of_birth')->nullable();
            $table->string('gender', 10)->nullable();
            $table->string('blood_group', 5)->nullable();
            $table->string('address', 500)->nullable();
            $table->string('emergency_name', 100)->nullable();
            $table->string('emergency_phone', 20)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('staff_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_member_id')->constrained('staff_members')->cascadeOnDelete();
            $table->date('work_date')->index();
            $table->string('status', 15); // present, late, half_day, absent, leave
            $table->timestamp('check_in')->nullable();
            $table->timestamp('check_out')->nullable();
            $table->unsignedInteger('worked_minutes')->default(0);
            $table->string('check_in_ip', 45)->nullable();
            $table->string('note', 255)->nullable();
            $table->foreignId('leave_request_id')->nullable();
            $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete(); // null = the person themselves
            $table->timestamps();
            $table->unique(['staff_member_id', 'work_date']);
        });

        Schema::create('staff_leave_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->unique();
            $table->decimal('days_per_year', 5, 1)->nullable(); // null = no limit
            $table->boolean('is_paid')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('staff_leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_member_id')->constrained('staff_members')->cascadeOnDelete();
            $table->foreignId('leave_type_id')->constrained('staff_leave_types')->restrictOnDelete();
            $table->date('from_date');
            $table->date('to_date');
            $table->decimal('days', 5, 1);
            $table->boolean('half_day')->default(false);
            $table->string('reason', 500);
            $table->string('status', 12)->default('pending')->index(); // pending, approved, rejected, cancelled
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->string('decision_note', 500)->nullable();
            $table->timestamps();
            $table->index(['staff_member_id', 'from_date', 'to_date']);
        });

        Schema::create('staff_holidays', function (Blueprint $table) {
            $table->id();
            $table->date('holiday_date')->unique();
            $table->string('name', 100);
            $table->timestamps();
        });

        Schema::create('staff_advances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_member_id')->constrained('staff_members')->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            $table->decimal('monthly_recovery', 12, 2);
            $table->decimal('recovered', 12, 2)->default(0);
            $table->date('given_on');
            $table->string('payment_method', 20);
            $table->string('reason', 255)->nullable();
            $table->string('ledger_reference', 64)->nullable();
            $table->foreignId('given_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('staff_payslips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_member_id')->constrained('staff_members')->restrictOnDelete();
            $table->char('month', 7)->index(); // 2026-12
            // Copied from the staff record so a later raise does not rewrite an old month.
            $table->decimal('basic', 12, 2);
            $table->decimal('allowances', 12, 2);
            $table->decimal('bonus', 12, 2)->default(0);
            $table->decimal('other_deduction', 12, 2)->default(0);
            $table->unsignedSmallInteger('employed_days');
            $table->unsignedSmallInteger('month_days');
            $table->decimal('unpaid_days', 5, 1)->default(0);
            $table->decimal('unpaid_deduction', 12, 2)->default(0);
            $table->decimal('advance_deduction', 12, 2)->default(0);
            $table->decimal('net', 12, 2);
            $table->string('status', 10)->default('draft')->index(); // draft, approved, paid
            $table->string('note', 500)->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->string('payment_method', 20)->nullable();
            $table->string('payment_reference', 100)->nullable();
            $table->string('ledger_reference', 64)->nullable();
            $table->timestamps();
            $table->unique(['staff_member_id', 'month']);
        });

        Schema::create('staff_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_member_id')->constrained('staff_members')->cascadeOnDelete();
            $table->string('type', 30);
            $table->string('title', 120);
            $table->string('path'); // private disk
            $table->string('original_name', 200);
            $table->date('expires_on')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('must_change_password')->default(false);
        });

        foreach (array_keys((array) config('staff-roles')) as $slug) {
            StaffRole::createDefault($slug);
        }

        $now = ['created_at' => now(), 'updated_at' => now()];
        DB::table('staff_departments')->insert(array_map(fn ($name) => ['name' => $name] + $now, [
            'Management', 'Reservations', 'Hotel Partnerships', 'Finance & Accounts', 'Human Resources', 'Marketing', 'Customer Support', 'IT',
        ]));
        // Starting values, to be set to the company's own policy in Staff & HR → Leave.
        DB::table('staff_leave_types')->insert([
            ['name' => 'Casual leave', 'days_per_year' => 10, 'is_paid' => true] + $now,
            ['name' => 'Sick leave', 'days_per_year' => 14, 'is_paid' => true] + $now,
            ['name' => 'Annual leave', 'days_per_year' => 18, 'is_paid' => true] + $now,
            ['name' => 'Unpaid leave', 'days_per_year' => null, 'is_paid' => false] + $now,
        ]);
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('must_change_password'));
        foreach (['staff_documents', 'staff_payslips', 'staff_advances', 'staff_holidays', 'staff_leave_requests', 'staff_leave_types', 'staff_attendances', 'staff_members', 'staff_departments', 'staff_roles'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
