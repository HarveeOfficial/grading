<?php

namespace App\Http\Middleware;

use App\Models\Student;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureStudentSession
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $requirePassword = ''): Response
    {
        $guard = Auth::guard('student');
        $authenticated = $guard->user();
        $student = $authenticated === null ? null : Student::query()->find($authenticated->getAuthIdentifier());
        if ($student === null || ! hash_equals(hash('sha256', $student->password ?? ''), (string) $request->session()->get('student_password_hash', ''))) {
            $guard->logout();
            $request->session()->forget('student_password_hash');

            return redirect()->route('login');
        }

        $guard->setUser($student);

        if ($requirePassword === 'password' && $student->must_change_password) {
            return redirect()->route('student.password');
        }

        return $next($request);
    }
}
