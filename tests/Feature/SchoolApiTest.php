<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SchoolApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_auth_and_rbac_flow(): void
    {
        $this->seed(RoleSeeder::class);

        $register = $this->postJson('/api/auth/register', [
            'name' => 'Admin User',
            'email' => 'admin@school.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'phone' => '0123456789',
        ]);

        $register->assertCreated()->assertJsonStructure(['data' => ['user', 'token']]);

        $login = $this->postJson('/api/auth/login', [
            'email' => 'admin@school.test',
            'password' => 'password123',
        ]);

        $login->assertOk()->assertJsonStructure(['data' => ['user', 'token']]);

        $user = User::where('email', 'admin@school.test')->firstOrFail();
        $superAdminRole = Role::where('name', Role::SUPER_ADMIN)->firstOrFail();
        $user->roles()->attach($superAdminRole->id);
        Sanctum::actingAs($user);

        $role = $this->postJson('/api/roles', ['name' => 'auditor'])->assertCreated()->json('data');
        $perm = $this->postJson('/api/permissions', ['name' => 'manage-students'])->assertCreated()->json('data');

        $this->postJson("/api/users/{$user->id}/roles", ['role_ids' => [$superAdminRole->id, $role['id']]])
            ->assertOk()
            ->assertJsonCount(2, 'data.roles');

        $this->postJson("/api/users/{$user->id}/permissions", ['permission_ids' => [$perm['id']]])
            ->assertOk()
            ->assertJsonPath('data.permissions.0.name', 'manage-students');

        $this->getJson('/api/auth/me')->assertOk()->assertJsonPath('data.email', 'admin@school.test');
    }

    public function test_academic_staff_student_attendance_exam_and_finance_flows(): void
    {
        $this->seed(RoleSeeder::class);

        $admin = User::factory()->create(['status' => true]);
        $admin->roles()->attach(Role::where('name', Role::ADMIN)->firstOrFail()->id);
        Sanctum::actingAs($admin);

        // Staff & Academic Structure
        $staff = $this->postJson('/api/staff', [
            'name' => 'Jane Teacher',
            'email' => 'jane@school.test',
            'password' => 'password123',
            'staff_no' => 'STF-001',
            'designation' => 'Senior Teacher',
            'department' => 'Science',
            'salary' => 3500,
        ])->assertCreated()->json('data');

        $year = $this->postJson('/api/academic-years', [
            'name' => '2026/2027',
            'start_date' => '2026-09-01',
            'end_date' => '2027-06-30',
        ])->assertCreated()->json('data');

        $this->postJson("/api/academic-years/{$year['id']}/activate")
            ->assertOk()
            ->assertJsonPath('data.is_active', true);

        $term = $this->postJson('/api/terms', [
            'academic_year_id' => $year['id'],
            'name' => 'Term 1',
            'start_date' => '2026-09-01',
            'end_date' => '2026-12-15',
        ])->assertCreated()->json('data');

        $grade = $this->postJson('/api/grades', [
            'academic_year_id' => $year['id'],
            'supervisor_id' => $staff['id'],
            'name' => 'Grade 1',
            'level' => 1,
        ])->assertCreated()->json('data');

        $section = $this->postJson('/api/sections', [
            'grade_id' => $grade['id'],
            'teacher_id' => $staff['id'],
            'name' => 'A',
            'capacity' => 35,
        ])->assertCreated()->json('data');

        $subject = $this->postJson('/api/subjects', [
            'name' => 'Mathematics',
            'code' => 'MATH-101',
            'type' => 'core',
        ])->assertCreated()->json('data');

        $this->postJson("/api/grades/{$grade['id']}/subjects", [
            'subject_ids' => [$subject['id']],
        ])->assertOk()->assertJsonPath('data.subjects.0.code', 'MATH-101');

        $this->postJson('/api/timetables', [
            'term_id' => $term['id'],
            'section_id' => $section['id'],
            'subject_id' => $subject['id'],
            'teacher_id' => $staff['id'],
            'day' => 'monday',
            'start_time' => '08:00',
            'end_time' => '09:00',
        ])->assertCreated();

        // Hostel & Transport
        $hostel = $this->postJson('/api/hostels', [
            'name' => 'North Hostel',
            'warden_id' => $staff['id'],
            'capacity' => 100,
            'type' => 'boys',
        ])->assertCreated()->json('data');

        $room = $this->postJson('/api/hostel-rooms', [
            'hostel_id' => $hostel['id'],
            'room_no' => '101',
            'capacity' => 4,
        ])->assertCreated()->json('data');

        $vehicle = $this->postJson('/api/vehicles', [
            'plate_no' => 'ABC-1234',
            'model' => 'Coaster',
            'capacity' => 30,
        ])->assertCreated()->json('data');

        $route = $this->postJson('/api/transport-routes', [
            'vehicle_id' => $vehicle['id'],
            'driver_id' => $staff['id'],
            'name' => 'Route A',
            'fare' => 50,
        ])->assertCreated()->json('data');

        // Student & Transport Assignment
        $student = $this->postJson('/api/students', [
            'name' => 'John Student',
            'email' => 'john@school.test',
            'password' => 'password123',
            'admission_no' => 'ADM-001',
            'grade_id' => $grade['id'],
            'section_id' => $section['id'],
            'hostel_room_id' => $room['id'],
            'transport_route_id' => $route['id'],
        ])->assertCreated()->json('data');

        $this->postJson('/api/transport-assignments', [
            'route_id' => $route['id'],
            'student_id' => $student['id'],
            'pickup_point' => 'Main Gate',
        ])->assertCreated();

        // Attendance (single + bulk upsert)
        $this->postJson('/api/attendance/bulk', [
            'records' => [
                [
                    'attendable_type' => 'student',
                    'attendable_id' => $student['id'],
                    'date' => '2026-09-02',
                    'status' => 'present',
                ],
                [
                    'attendable_type' => 'staff',
                    'attendable_id' => $staff['id'],
                    'date' => '2026-09-02',
                    'status' => 'late',
                    'remarks' => 'Traffic',
                ],
            ],
        ])->assertCreated();

        $this->getJson('/api/attendance?attendable_type=student')
            ->assertOk()
            ->assertJsonPath('data.total', 1);

        // Exams & Grade Scale auto-grading
        $this->postJson('/api/grade-scales', [
            'grade' => 'A',
            'min_mark' => 80,
            'max_mark' => 100,
            'remark' => 'Excellent',
        ])->assertCreated();

        $exam = $this->postJson('/api/exams', [
            'term_id' => $term['id'],
            'name' => 'Mid-Term',
            'type' => 'written',
        ])->assertCreated()->json('data');

        $this->postJson('/api/exam-results', [
            'exam_id' => $exam['id'],
            'student_id' => $student['id'],
            'subject_id' => $subject['id'],
            'marks' => 92.5,
        ])->assertCreated()->assertJsonPath('data.grade', 'A');

        $this->postJson("/api/exams/{$exam['id']}/publish-results")
            ->assertOk()
            ->assertJsonPath('data.published_count', 1);

        // Finance: Invoice + Partial/Full Payments
        $feeType = $this->postJson('/api/fee-types', [
            'name' => 'Tuition',
            'amount' => 500,
            'grade_id' => $grade['id'],
            'frequency' => 'termly',
        ])->assertCreated()->json('data');

        $invoice = $this->postJson('/api/invoices', [
            'student_id' => $student['id'],
            'term_id' => $term['id'],
            'items' => [
                ['fee_type_id' => $feeType['id']],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.total', '500.00')
            ->json('data');

        $this->postJson('/api/payments', [
            'invoice_id' => $invoice['id'],
            'amount' => 200,
            'method' => 'cash',
            'reference' => 'PAY-001',
        ])->assertCreated()->assertJsonPath('data.invoice.status', 'partial');

        $this->postJson('/api/payments', [
            'invoice_id' => $invoice['id'],
            'amount' => 300,
            'method' => 'bank',
            'reference' => 'PAY-002',
        ])->assertCreated()->assertJsonPath('data.invoice.status', 'paid');

        // Library issue & return
        $cat = $this->postJson('/api/book-categories', ['name' => 'Science'])->assertCreated()->json('data');
        $book = $this->postJson('/api/library-books', [
            'category_id' => $cat['id'],
            'title' => 'Physics 101',
            'copies_total' => 2,
        ])->assertCreated()->json('data');

        $issue = $this->postJson('/api/book-issues', [
            'book_id' => $book['id'],
            'student_id' => $student['id'],
            'issued_at' => '2026-09-05',
            'due_at' => '2026-09-19',
        ])->assertCreated()->assertJsonPath('data.book.copies_available', 1)->json('data');

        $this->postJson("/api/book-issues/{$issue['id']}/return")
            ->assertOk()
            ->assertJsonPath('data.book.copies_available', 2);

        // Communication & System
        $this->postJson('/api/announcements', [
            'title' => 'Welcome Back',
            'body' => 'School opens Monday.',
            'audience' => 'all',
        ])->assertCreated();

        $receiver = User::factory()->create();
        $msg = $this->postJson('/api/messages', [
            'receiver_id' => $receiver->id,
            'body' => 'Hello!',
        ])->assertCreated()->json('data');

        Sanctum::actingAs($receiver);
        $this->postJson("/api/messages/{$msg['id']}/read")->assertOk();

        Sanctum::actingAs($admin);
        $this->postJson('/api/events', [
            'title' => 'Sports Day',
            'location' => 'Main Field',
        ])->assertCreated();

        $this->postJson('/api/settings', [
            'key' => 'school_name',
            'value' => 'Antigravity Academy',
        ])->assertCreated();

        $this->getJson('/api/audits')->assertOk();
    }

    public function test_role_middleware_enforces_seven_roles(): void
    {
        $this->seed(RoleSeeder::class);

        $this->assertSame(
            ['super-admin', 'admin', 'teacher', 'student', 'parent', 'accountant', 'librarian'],
            Role::orderBy('id')->pluck('name')->all()
        );

        // Unauthenticated
        $this->getJson('/api/roles')->assertUnauthorized();

        // Super-admin bypasses role restrictions
        $superAdmin = User::factory()->create(['status' => true]);
        $superAdmin->roles()->attach(Role::where('name', Role::SUPER_ADMIN)->firstOrFail()->id);
        Sanctum::actingAs($superAdmin);
        $this->getJson('/api/roles')->assertOk();
        $this->postJson('/api/settings', ['key' => 'timezone', 'value' => 'UTC'])->assertCreated();

        // Student: read allowed on academic/library/finance, forbidden on writes
        $student = User::factory()->create(['status' => true]);
        $student->roles()->attach(Role::where('name', Role::STUDENT)->firstOrFail()->id);
        Sanctum::actingAs($student);
        $this->getJson('/api/grades')->assertOk();
        $this->getJson('/api/library-books')->assertOk();
        $this->postJson('/api/settings', ['key' => 'hack', 'value' => '1'])->assertForbidden();
        $this->postJson('/api/fee-types', ['name' => 'Fee', 'amount' => 10])->assertForbidden();
        $this->postJson('/api/book-categories', ['name' => 'Cat'])->assertForbidden();

        // Teacher: can manage grade scales, forbidden on settings & finance writes
        $teacher = User::factory()->create(['status' => true]);
        $teacher->roles()->attach(Role::where('name', Role::TEACHER)->firstOrFail()->id);
        Sanctum::actingAs($teacher);
        $this->postJson('/api/grade-scales', ['grade' => 'B', 'min_mark' => 70, 'max_mark' => 79])->assertCreated();
        $this->postJson('/api/settings', ['key' => 'k', 'value' => 'v'])->assertForbidden();
        $this->postJson('/api/fee-types', ['name' => 'Fee', 'amount' => 10])->assertForbidden();

        // Accountant: can manage fee-types, forbidden on grade-scales & library writes
        $accountant = User::factory()->create(['status' => true]);
        $accountant->roles()->attach(Role::where('name', Role::ACCOUNTANT)->firstOrFail()->id);
        Sanctum::actingAs($accountant);
        $this->postJson('/api/fee-types', ['name' => 'Lab Fee', 'amount' => 100])->assertCreated();
        $this->postJson('/api/grade-scales', ['grade' => 'C', 'min_mark' => 60, 'max_mark' => 69])->assertForbidden();
        $this->postJson('/api/book-categories', ['name' => 'History'])->assertForbidden();

        // Librarian: can manage book categories, forbidden on finance & settings
        $librarian = User::factory()->create(['status' => true]);
        $librarian->roles()->attach(Role::where('name', Role::LIBRARIAN)->firstOrFail()->id);
        Sanctum::actingAs($librarian);
        $this->postJson('/api/book-categories', ['name' => 'Fiction'])->assertCreated();
        $this->postJson('/api/fee-types', ['name' => 'Bus', 'amount' => 50])->assertForbidden();
        $this->postJson('/api/settings', ['key' => 'k2', 'value' => 'v2'])->assertForbidden();

        // Parent: can read invoices, forbidden on creating invoices
        $parent = User::factory()->create(['status' => true]);
        $parent->roles()->attach(Role::where('name', Role::PARENT)->firstOrFail()->id);
        Sanctum::actingAs($parent);
        $this->getJson('/api/invoices')->assertOk();
        $this->postJson('/api/invoices', [])->assertForbidden();
    }
}
