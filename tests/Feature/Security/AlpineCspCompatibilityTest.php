<?php

use Illuminate\Support\Facades\File;

/**
 * script-src has no 'unsafe-eval' and Livewire runs in csp_safe mode, so Alpine evaluates template expressions with its
 * CSP build: a small parser that supports property access, calls, ternaries, comparisons, assignments, array and object
 * literals, but not optional chaining, globals (Math, String, JSON...), arrow functions, template literals, spread or
 * statements. A view that uses one of them breaks in the browser only, with a console error, so it is caught here.
 */

// <scanner>
/** @return list<string> */
function alpineCspViolations(string $viewsPath): array
{
    $forbidden = [
        'optional chaining (?.)' => '/\?\./',
        'arrow function (=>)' => '/=>/',
        'template literal (`)' => '/`/',
        'spread (...)' => '/\.\.\./',
        'several statements (;)' => '/;/',
        'statement (if, for, const...)' => '/(?<![\w$.])(?:if|for|while|switch|try|const|let|var|function|return|new|typeof)\b/',
        'global object (Math, String, JSON...)' => '/(?<![\w$.])(?:Math|String|Number|Boolean|Object|Array|JSON|Date|Intl|parseInt|parseFloat|isNaN|window|document|navigator|localStorage|sessionStorage|console|setTimeout|encodeURIComponent)\b/',
    ];
    $attribute = '/(?<=\s)((?:x-[\w:.\-]+|@[\w:.\-]+|:[\w\-.]+|wire:(?:click|submit|model|keydown|change|show|text)[\w:.\-]*))=(?:"([^"]*)"|\'([^\']*)\')/';
    $violations = [];

    foreach (File::allFiles($viewsPath) as $file) {
        if (! str_ends_with($file->getFilename(), '.blade.php')) {
            continue;
        }

        $source = str_replace("\r", '', $file->getContents());
        preg_match_all($attribute, $source, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        foreach ($matches as $match) {
            $name = $match[1][0];
            $expression = ($match[2][0] ?? '') !== '' ? $match[2][0] : ($match[3][0] ?? '');
            if (in_array(explode('.', $name)[0], ['x-cloak', 'x-ref', 'x-ignore', 'x-teleport', 'x-transition', 'x-id'], true) || trim($expression) === '') {
                continue;
            }

            // Server-side parts are not evaluated by Alpine: Blade echoes, @js() calls (balanced parentheses) and strings.
            $code = (string) preg_replace('/\{\{.*?\}\}|\{!!.*?!!\}/s', "''", $expression);
            while (($start = strpos($code, '@js(')) !== false) {
                $depth = 0;
                $end = $start + 3;
                do {
                    $depth += $code[$end] === '(' ? 1 : ($code[$end] === ')' ? -1 : 0);
                    $end++;
                } while ($depth > 0 && $end < strlen($code));
                $code = substr($code, 0, $start)."''".substr($code, $end);
            }
            $code = (string) preg_replace("/'(?:[^'\\\\]|\\\\.)*'/s", "''", $code);

            foreach ($forbidden as $label => $pattern) {
                if (preg_match($pattern, $code) === 1) {
                    $line = substr_count(substr($source, 0, $match[0][1]), "\n") + 1;
                    $violations[] = sprintf('%s:%d  %s  uses %s: %s', str_replace('\\', '/', $file->getRelativePathname()), $line, $name, $label, preg_replace('/\s+/', ' ', trim($expression)));
                }
            }
        }
    }

    return $violations;
}
// </scanner>

test('alpine expressions in the views stay within what the CSP build can evaluate', function () {
    expect(alpineCspViolations(resource_path('views')))->toBe([]);
});

test('the content security policy forbids eval and inline scripts', function () {
    $policy = $this->get(route('home'))->headers->get('Content-Security-Policy');

    expect($policy)->toContain("script-src 'self';")
        ->and($policy)->not->toContain('unsafe-eval')
        ->and(preg_match('/script-src[^;]*unsafe-inline/', $policy))->toBe(0);
});

test('livewire uses its csp safe build', function () {
    expect(config('livewire.csp_safe'))->toBeTrue();
});

test('no view contains an inline script or an inline event handler', function () {
    $offenders = [];

    foreach (File::allFiles(resource_path('views')) as $file) {
        $source = $file->getContents();
        if (preg_match('/<script\b(?![^>]*\bsrc=)/i', $source) === 1 || preg_match('/\son[a-z]+\s*=\s*"|javascript:/i', $source) === 1) {
            $offenders[] = $file->getRelativePathname();
        }
    }

    expect($offenders)->toBe([]);
});
