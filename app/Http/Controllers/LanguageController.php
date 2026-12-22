<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LanguageController extends Controller
{
    public function __invoke(Request $request, string $locale): RedirectResponse
    {
        $supported = (array) config('kemora.locales', ['en', 'pt_BR', 'es']);

        if (in_array($locale, $supported, true)) {
            $request->session()->put('locale', $locale);
        }

        $target = (string) $request->query('redirect', '');
        if ($target === '' || ! str_starts_with($target, '/') || str_starts_with($target, '//') || str_contains($target, '\\')) {
            $target = $this->previousInternalUrl($request);
        }

        return redirect()->to($target);
    }

    private function previousInternalUrl(Request $request): string
    {
        $previous = url()->previous();
        $sameHost = parse_url($previous, PHP_URL_HOST) === $request->getHost();
        $isSwitch = str_starts_with((string) parse_url($previous, PHP_URL_PATH), '/idioma/');

        return $sameHost && ! $isSwitch ? $previous : route('home');
    }
}
