<?php

declare(strict_types=1);

use App\Models\PickupPerson;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

function createAuditSchoolAndClass(): array
{
    $school = School::factory()->create([
        'is_active' => true,
    ]);

    $schoolClass = SchoolClass::create([
        'school_id' => $school->id,
        'name' => '3A',
        'grade_level' => 3,
        'academic_year' => '2026/2027',
        'homeroom_teacher' => 'Ibu Audit',
        'is_active' => true,
    ]);

    return [$school, $schoolClass];
}

test('student show page exposes can_archive permission accurately by role', function () {
    [$school, $schoolClass] = createAuditSchoolAndClass();

    $admin = User::factory()->create([
        'school_id' => $school->id,
        'role' => User::ROLE_SCHOOL_ADMIN,
        'is_active' => true,
    ]);

    $teacher = User::factory()->create([
        'school_id' => $school->id,
        'role' => User::ROLE_TEACHER,
        'is_active' => true,
    ]);

    $student = Student::create([
        'school_id' => $school->id,
        'school_class_id' => $schoolClass->id,
        'student_number' => 'SS-AUDIT-01',
        'full_name' => 'Siswa Uji Izin',
        'gender' => Student::GENDER_MALE,
        'status' => Student::STATUS_ACTIVE,
    ]);

    $this->actingAs($admin)
        ->get(route('students.show', $student))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('students/show')
            ->where('permissions.can_archive', true)
        );

    $this->actingAs($teacher)
        ->get(route('students.show', $student))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('students/show')
            ->where('permissions.can_archive', false)
        );

    $this->actingAs($teacher)
        ->delete(route('students.destroy', $student))
        ->assertForbidden();
});

test('student crud lifecycle validates empty input and shares flash messages through inertia', function () {
    [$school, $schoolClass] = createAuditSchoolAndClass();

    $admin = User::factory()->create([
        'school_id' => $school->id,
        'role' => User::ROLE_SCHOOL_ADMIN,
        'is_active' => true,
    ]);

    $this->actingAs($admin)
        ->post(route('students.store'), [])
        ->assertSessionHasErrors([
            'school_class_id',
            'student_number',
            'full_name',
            'gender',
            'status',
        ]);

    $storeResponse = $this->actingAs($admin)
        ->followingRedirects()
        ->post(route('students.store'), [
            'school_class_id' => $schoolClass->id,
            'student_number' => 'ss-audit-99',
            'full_name' => 'Uji Audit Siswa',
            'gender' => Student::GENDER_FEMALE,
            'status' => Student::STATUS_ACTIVE,
            'notes' => 'Catatan awal',
        ]);

    $student = Student::query()
        ->where('school_id', $school->id)
        ->where('student_number', 'SS-AUDIT-99')
        ->firstOrFail();

    $storeResponse
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('students/show')
            ->where('student.full_name', 'Uji Audit Siswa')
            ->where('flash.success', 'Data siswa berhasil ditambahkan.')
        );

    $this->actingAs($admin)
        ->followingRedirects()
        ->put(route('students.update', $student), [
            'school_class_id' => $schoolClass->id,
            'student_number' => 'SS-AUDIT-99',
            'full_name' => 'Uji Audit Siswa Revisi',
            'gender' => Student::GENDER_FEMALE,
            'status' => Student::STATUS_ACTIVE,
            'notes' => 'Catatan diperbarui',
        ])
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('students/show')
            ->where('student.full_name', 'Uji Audit Siswa Revisi')
            ->where('flash.success', 'Data siswa berhasil diperbarui.')
        );

    $this->actingAs($admin)
        ->patch(route('students.toggle-status', $student))
        ->assertRedirect()
        ->assertSessionHas('success', 'Siswa berhasil dinonaktifkan.');

    expect($student->fresh()->status)->toBe(Student::STATUS_INACTIVE);

    $this->actingAs($admin)
        ->delete(route('students.destroy', $student))
        ->assertRedirect(route('students.index'))
        ->assertSessionHas('success');

    expect($student->fresh()->trashed())->toBeTrue();
});

test('inertia shares user avatar url and deleting account removes stored profile photo', function () {
    Storage::fake('public');

    [$school] = createAuditSchoolAndClass();

    Storage::disk('public')->put('profile-photos/audit-avatar.png', 'fake-image-content');

    $user = User::factory()->create([
        'school_id' => $school->id,
        'role' => User::ROLE_SCHOOL_ADMIN,
        'is_active' => true,
        'profile_photo_path' => 'profile-photos/audit-avatar.png',
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user.avatar', Storage::disk('public')->url('profile-photos/audit-avatar.png'))
        );

    $this->actingAs($user)
        ->delete(route('profile.destroy'), [
            'password' => 'password',
        ])
        ->assertRedirect('/');

    Storage::disk('public')->assertMissing('profile-photos/audit-avatar.png');
});

test('pickup person store normalizes non-digit identity number to null', function () {
    [$school, $schoolClass] = createAuditSchoolAndClass();

    $admin = User::factory()->create([
        'school_id' => $school->id,
        'role' => User::ROLE_SCHOOL_ADMIN,
        'is_active' => true,
    ]);

    $student = Student::create([
        'school_id' => $school->id,
        'school_class_id' => $schoolClass->id,
        'student_number' => 'SS-AUDIT-02',
        'full_name' => 'Siswa Uji Penjemput',
        'gender' => Student::GENDER_MALE,
        'status' => Student::STATUS_ACTIVE,
    ]);

    $this->actingAs($admin)
        ->post(route('pickup-persons.store'), [
            'full_name' => 'Penjemput Tanpa NIK',
            'identity_number' => '---',
            'phone' => '081234567899',
            'face_status' => PickupPerson::FACE_NOT_REGISTERED,
            'is_active' => true,
            'students' => [
                [
                    'student_id' => $student->id,
                    'relationship_type' => 'father',
                    'is_primary' => true,
                    'is_active' => true,
                ],
            ],
        ])
        ->assertRedirect();

    $pickupPerson = PickupPerson::query()
        ->where('school_id', $school->id)
        ->where('full_name', 'Penjemput Tanpa NIK')
        ->firstOrFail();

    expect($pickupPerson->identity_number)->toBeNull();
});
