<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetUserLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LanguageController extends Controller
{
    /** Remember the chosen language: on the account when signed in, and for this browser. The route only accepts known languages. */
    public function __invoke(Request $request, string $locale): RedirectResponse
    {
        $request->session()->put(SetUserLocale::SESSION_KEY, $locale);
        $request->user()?->forceFill(['locale' => $locale])->save();

        return back();
    }
}
