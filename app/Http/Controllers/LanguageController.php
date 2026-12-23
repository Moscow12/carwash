<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LanguageController extends Controller
{
    /** Remember the language this user reads the app in. The route only accepts known languages. */
    public function __invoke(Request $request, string $locale): RedirectResponse
    {
        $request->user()->forceFill(['locale' => $locale])->save();

        return back();
    }
}
