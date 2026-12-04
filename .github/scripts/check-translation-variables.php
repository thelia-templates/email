<?php

declare(strict_types=1);

/*
 * This file is part of the Thelia package.
 * http://www.thelia.net
 *
 * (c) OpenStudio <info@thelia.net>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

/*
 * Every translation in translations/email.<locale>.php must keep the variables of its en_US
 * reference (`%name%`, `{name}`), as many times as the reference uses them. A variable that is
 * translated, misspelt or split (`% ref`) is printed as is, one that is dropped leaves a gap, and
 * the e-mail goes out without the link, reference or address it should carry.
 *
 *     php .github/scripts/check-translation-variables.php
 *
 * The catalogues are plain PHP arrays: the script needs no Thelia checkout.
 */

const DOMAIN = 'email';
const REFERENCE_LOCALE = 'en_US';
const VARIABLE_PATTERN = '/%[A-Za-z_][A-Za-z0-9_]*%?|\{[A-Za-z_][A-Za-z0-9_]*\}/';

/**
 * @return list<string>
 */
function variables(string $message): array
{
    preg_match_all(VARIABLE_PATTERN, $message, $matches);
    $variables = $matches[0];
    sort($variables);

    return $variables;
}

/**
 * @return array<string, mixed>
 */
function catalogue(string $path): array
{
    $messages = require $path;

    return \is_array($messages) ? $messages : [];
}

$translationsDirectory = dirname(__DIR__, 2).'/translations';
$referencePath = $translationsDirectory.'/'.DOMAIN.'.'.REFERENCE_LOCALE.'.php';
$references = catalogue($referencePath);
$checked = 0;
$broken = [];

foreach (glob($translationsDirectory.'/'.DOMAIN.'.*.php') ?: [] as $path) {
    if ($path === $referencePath) {
        continue;
    }

    foreach (catalogue($path) as $id => $translation) {
        if (!\is_string($translation) || '' === $translation) {
            continue;
        }

        ++$checked;
        // A message the reference does not list is its own reference, as for the translator.
        $reference = \is_string($references[$id] ?? null) ? $references[$id] : (string) $id;

        if (variables($reference) !== variables($translation)) {
            $broken[] = sprintf(
                '%s: %s expects %s, has %s',
                basename($path),
                json_encode((string) $id, \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES),
                implode(' ', variables($reference)) ?: 'none',
                implode(' ', variables($translation)) ?: 'none',
            );
        }
    }
}

if ([] !== $broken) {
    fwrite(\STDERR, sprintf("%d translation(s) do not keep the variables of their reference:\n  %s\n", \count($broken), implode("\n  ", $broken)));

    exit(1);
}

printf("%d translations checked, every one keeps the variables of its reference.\n", $checked);
