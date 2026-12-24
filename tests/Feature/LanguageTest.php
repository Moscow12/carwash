<?php

namespace Tests\Feature;

use App\Http\Middleware\SetUserLocale;
use App\Models\CarwashSetting;
use App\Models\User;
use App\Support\ListingQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class LanguageTest extends TestCase
{
    /** @return array<string, string> */
    private function swahili(): array
    {
        return json_decode(file_get_contents(lang_path('sw.json')), true, flags: JSON_THROW_ON_ERROR);
    }

    /** Fails when text is added anywhere in the app without its Swahili. */
    public function test_every_text_in_the_app_has_a_swahili_translation(): void
    {
        $swahili = $this->swahili();
        $missing = [];
        $count = 0;

        foreach ([...File::allFiles(resource_path('views')), ...File::allFiles(app_path())] as $file) {
            preg_match_all("/(?<![\w>\$])(?:__|trans_choice)\('((?:[^'\\\\]|\\\\.)*)'/", $file->getContents(), $matches);
            foreach ($matches[1] as $text) {
                $text = str_replace(["\\'", '\\\\'], ["'", '\\'], $text);
                $count++;
                if (! array_key_exists($text, $swahili)) {
                    $missing[$text] = $file->getRelativePathname();
                }
            }
        }

        // Lists shown through __($label)
        $labels = [
            ...array_column(CarwashSetting::CURRENCIES, 'name'), ...CarwashSetting::SYMBOL_POSITIONS, ...CarwashSetting::THOUSAND_SEPARATORS,
            ...CarwashSetting::DECIMAL_SEPARATORS, ...CarwashSetting::DATE_FORMATS, ...CarwashSetting::TIME_FORMATS,
            ...array_keys(CarwashSetting::TIMEZONES), ...ListingQuery::TYPES,
        ];
        foreach ($labels as $label) {
            if (! array_key_exists($label, $swahili)) {
                $missing[$label] = 'option list';
            }
        }

        $this->assertGreaterThan(4000, $count);
        $this->assertSame([], $missing);
    }

    public function test_translations_keep_their_placeholders(): void
    {
        $broken = [];
        foreach ($this->swahili() as $english => $translation) {
            preg_match_all('/:[a-z_]+[0-9]?|\{[a-z_]+\}/', explode('|', $english)[0], $expected);
            foreach (explode('|', $translation) as $part) {
                foreach (array_unique($expected[0]) as $placeholder) {
                    if (! str_contains($part, $placeholder)) {
                        $broken[] = $english;
                    }
                }
            }
        }

        $this->assertSame([], $broken);
    }

    public function test_a_visitor_can_switch_language_without_an_account(): void
    {
        $this->post('/language/sw')->assertRedirect()->assertSessionHas(SetUserLocale::SESSION_KEY, 'sw');
        $this->withSession([SetUserLocale::SESSION_KEY => 'sw'])->get('/login')->assertOk()->assertSee('Karibu Tena!')->assertSee('lang="sw"', false);
        $this->withSession([SetUserLocale::SESSION_KEY => 'en'])->get('/login')->assertOk()->assertSee('Welcome Back!')->assertDontSee('Karibu Tena!');
        $this->post('/language/fr')->assertNotFound();
    }

    public function test_an_accounts_own_language_wins_and_unknown_ones_are_ignored(): void
    {
        $this->assertSame('sw', $this->localeFor('sw', 'en'));
        $this->assertSame('sw', $this->localeFor(null, 'sw'));
        $this->assertSame('en', $this->localeFor(null, 'xx'));
        $this->assertSame('en', $this->localeFor(null, null));
    }

    public function test_form_errors_and_sign_in_messages_are_in_swahili(): void
    {
        app()->setLocale('sw');
        $errors = Validator::make(['quantity' => 'abc', 'password' => 'a', 'password_confirmation' => 'b'], [
            'business_id' => 'required', 'quantity' => 'numeric', 'password' => 'confirmed',
        ])->errors();

        $this->assertSame('Jaza biashara.', $errors->first('business_id'));
        $this->assertSame('idadi lazima iwe namba.', $errors->first('quantity'));
        $this->assertStringNotContainsString('The ', implode(' ', $errors->all()));
        foreach (['auth.failed', 'auth.throttle', 'passwords.sent', 'passwords.user', 'passwords.token'] as $key) {
            $this->assertNotSame(__($key, [], 'en'), __($key));
        }
    }

    private function localeFor(?string $account, ?string $session): string
    {
        app()->setLocale('en');
        $request = Request::create('/');
        $request->setLaravelSession($this->app['session.store']);
        $request->session()->put(SetUserLocale::SESSION_KEY, $session);
        $request->setUserResolver(fn () => (new User)->forceFill(['locale' => $account]));
        (new SetUserLocale)->handle($request, fn () => response(''));

        return tap(app()->getLocale(), fn () => app()->setLocale('en'));
    }
}
