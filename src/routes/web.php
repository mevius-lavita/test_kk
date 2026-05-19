<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AdminController;
/*
|--------------------------------------------------------------------------
| Web Routes
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
*/
Route::middleware('guest')->group(function () {
	Route::get('/register', [AuthController::class, 'showRegister'])->name('register.show');
	Route::post('/register', [AuthController::class, 'register'])->name('register');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login.show');
	Route::post('/login', [AuthController::class, 'login'])->name('login');
});
Route::redirect('/registermail', '/email/verify')->middleware('auth');
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/attendance', [AttendanceController::class, 'showAttendance'])->name('attendance');
    Route::post('/attendance/clock-in', [AttendanceController::class, 'clockIn'])->name('attendance.clock-in');
    Route::post('/attendance/clock-out', [AttendanceController::class, 'clockOut'])->name('attendance.clock-out');
    Route::post('/attendance/break-start', [AttendanceController::class, 'breakStart'])->name('attendance.break-start');
    Route::post('/attendance/break-end', [AttendanceController::class, 'breakEnd'])->name('attendance.break-end');
    Route::get('/attendance/list', [AttendanceController::class, 'showTimeRecord'])->name('attendance.list');
    Route::get('/attendance/detail/{id}', [AttendanceController::class, 'showAttendanceDetail'])->name('attendance.detail');
    Route::get('/attendance/detail/date/{date}', [AttendanceController::class, 'showAttendanceDetailByDate'])->name('attendance.detail.by.date');
    Route::post('/attendance/detail/date/{date}', [AttendanceController::class, 'createAttendanceByDate'])->name('attendance.create.by.date');
    Route::post('/attendance/detail/{id}', [AttendanceController::class, 'updateAttendance'])->name('attendance.update');
    Route::get('/stamp_correction_request/list', [AttendanceController::class, 'showstamp'])->name('stamp_correction_request.list');
});

Route::get('/admin/login', [AdminController::class, 'showLogin'])->name('admin.login.show');
Route::post('/admin/login', [AdminController::class, 'login'])->name('admin.login.submit');
Route::middleware('auth:admin')->group(function () {
    Route::get('/admin/attendance/list', [AdminController::class, 'showAttendanceList'])->name('admin.attendance.list');
    Route::post('/admin/logout', [AdminController::class, 'logout'])->name('admin.logout');
    Route::get('/admin/attendance/{id}', [AdminController::class, 'showAttendanceDetail'])->name('admin.attendance.detail');
    Route::post('/admin/attendance/{id}', [AdminController::class, 'updateAttendance'])->name('admin.attendance.update');
    Route::get('/admin/staff/list', [AdminController::class, 'showStaffList'])->name('admin.staff.list');
    Route::get('/admin/attendance/staff/{staff_id}/date/{date}', [AdminController::class, 'showAttendanceDetailByDate'])->name('admin.attendance.detail.by.date');
    Route::post('/admin/attendance/staff/{staff_id}/date/{date}', [AdminController::class, 'createAttendanceByDate'])->name('admin.attendance.create.by.date');
    Route::get('/admin/attendance/staff/{id}', [AdminController::class, 'showStaffTimeRecord'])->name('admin.staff.attendance');
    Route::get('/admin/attendance/staff/{id}/csv', [AdminController::class, 'exportStaffTimeRecordCsv'])->name('admin.staff.attendance.csv');
    Route::get('/admin/stamp_correction_request/list', [AdminController::class, 'showApplications'])->name('admin.applications');
    Route::get('/admin/stamp_correction_request/approve/{attendance_correct_request_id}', [AdminController::class, 'showApplicationDetail'])->name('admin.application.detail');
    Route::post('/admin/applications/{id}/approve', [AdminController::class, 'approveAttendanceCorrection'])->name('admin.application.approve');
});
