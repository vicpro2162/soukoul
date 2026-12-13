<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireStudentFirstLoginCompletion
{
    public function handle(Request $request, Closure $next): Response
    {
        if (
            $request->user()?->must_change_credentials
        ) {
            return $request->user()->hasRole('etudiant')
                ? to_route('student.first-login.edit')
                : to_route('account.first-login.edit');
        }

        return $next($request);
    }
}
