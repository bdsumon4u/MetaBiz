<?php

declare(strict_types=1);

use Pest\Arch\Support\Composer;

const FILAMENT_PROVIDER_NAMESPACE = 'App\Providers\Filament';

arch()->preset()->php();
arch()->preset()->security();

arch()->preset()->laravel()->ignoring(FILAMENT_PROVIDER_NAMESPACE);

arch('Filament providers must have PanelProvider suffix and extend PanelProvider')->expect(FILAMENT_PROVIDER_NAMESPACE)
    ->toHaveSuffix('PanelProvider')
    ->toExtend(Filament\PanelProvider::class)
    ->not->toBeUsed();

arch('App classes must not extend Filament\PanelProvider')
    ->expect('App')
    ->not->toExtend(Filament\PanelProvider::class)
    ->ignoring(FILAMENT_PROVIDER_NAMESPACE);

arch('App classes must not have PanelProvider suffix')->expect('App')
    ->not->toHaveSuffix('PanelProvider')
    ->ignoring(FILAMENT_PROVIDER_NAMESPACE);

arch('App classes must not contain HTML with class attribute', function (): void {
    $appPath = __DIR__.'/../../app';
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($appPath, RecursiveDirectoryIterator::SKIP_DOTS)
    );

    $violations = [];

    foreach ($iterator as $file) {
        if (! $file->isFile()) {
            continue;
        }
        if ($file->getExtension() !== 'php') {
            continue;
        }
        $content = file_get_contents($file->getPathname());
        $relativePath = str_replace(__DIR__.'/../../', '', $file->getPathname());

        // Skip if file is empty
        if (mb_trim($content) === '') {
            continue;
        }

        // Check for class attribute in HTML tags (looking for <tag class="..." or class='...' or class=`...` or class=value)
        // This regex ensures class= is part of an HTML tag and matches only valid HTML syntax (not JSX/React)
        // Matches: quoted values (any quote type) or unquoted word/hyphen values
        // Excludes: JSX syntax like class={variable}
        if (preg_match_all(
            '/<[^>]*class\s*=\s*(?:["\'][^"\']*["\']|`[^`]*`|[\w\-]+)[^>]*>/is',
            $content,
            $matches,
            PREG_OFFSET_CAPTURE
        )) {
            foreach ($matches[0] as $matchData) {
                $offset = $matchData[1];
                // Extract line number
                $lineNumber = mb_substr_count(mb_substr($content, 0, $offset), "\n") + 1;
                $violations[] = "{$relativePath}:{$lineNumber}";
                break; // Only report once per file
            }
        }
    }

    expect($violations)->toBeEmpty(
        'Found HTML with class attribute in App classes. Use view()->render() with Blade views instead. Violations: '.implode(', ', $violations)
    );
})->skip();

arch('strict', function (): void {
    foreach (Composer::userNamespaces() as $namespace) {
        expect($namespace)->toUseStrictTypes();
        expect($namespace)->toUseStrictEquality();
    }

    expect([
        'sleep',
        'usleep',
    ])->not->toBeUsed();
});
