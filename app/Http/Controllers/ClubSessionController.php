<?php

namespace App\Http\Controllers;

use App\Services\ClubSession;
use Illuminate\Http\RedirectResponse;

class ClubSessionController extends Controller
{
    public function destroy(ClubSession $session): RedirectResponse
    {
        $session->logout();

        return redirect()->to(route('login', absolute: false));
    }
}
