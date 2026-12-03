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
 * Every message the templates of this theme translate in the `email` domain must exist in
 * translations/email.<locale>.php for the complete locales. A message missing there is sent
 * in English whatever the language of the recipient: the templates never read I18n/.
 *
 * The messages are read by Symfony's Twig extractor, which needs the Twig environment of a
 * Thelia application (the theme calls its functions), so the script runs from a checkout:
 *
 *     php <theme>/.github/scripts/check-translation-keys.php <thelia-checkout>
 *
 * It boots the checkout in its test environment.
 */

use App\Kernel;
use Symfony\Bridge\Twig\Translation\TwigExtractor;
use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\Translation\MessageCatalogue;

const DOMAIN = 'email';
const COMPLETE_LOCALES = ['en_US', 'fr_FR'];

$themeDirectory = dirname(__DIR__, 2);
$theliaDirectory = $argv[1] ?? null;

if (null === $theliaDirectory || !is_file($theliaDirectory.'/vendor/autoload.php')) {
    fwrite(\STDERR, "Usage: php .github/scripts/check-translation-keys.php <thelia-checkout>\n");
    exit(2);
}

$theliaDirectory = realpath($theliaDirectory);
require $theliaDirectory.'/vendor/autoload.php';

// The test environment, where the test container exposes the private `twig` service. Set
// before the .env files are read, so they are the test ones (.env.test, .env.test.local).
$_SERVER['APP_ENV'] = $_ENV['APP_ENV'] = 'test';
(new Dotenv())->bootEnv($theliaDirectory.'/.env');

$kernel = new Kernel('test', false);
$kernel->boot();

$usedMessages = new MessageCatalogue('en_US');
(new TwigExtractor($kernel->getContainer()->get('test.service_container')->get('twig')))->extract($themeDirectory, $usedMessages);

$usedIds = array_keys($usedMessages->all(DOMAIN));

if ([] === $usedIds) {
    // An extraction that finds nothing would pass every check below.
    fwrite(\STDERR, sprintf("No message of the \"%s\" domain was extracted from %s.\n", DOMAIN, $themeDirectory));
    exit(1);
}

$missingCount = 0;

foreach (COMPLETE_LOCALES as $locale) {
    $catalogue = require sprintf('%s/translations/%s.%s.php', $themeDirectory, DOMAIN, $locale);
    // The extractor trims the messages it reads ('SIRET: ' becomes 'SIRET:'), the catalogue
    // and the translator keep them as written.
    $catalogueIds = array_flip(array_map(trim(...), array_keys($catalogue)));

    foreach ($usedIds as $id) {
        if (!isset($catalogueIds[$id])) {
            ++$missingCount;
            printf("%s: %s\n", $locale, $id);
        }
    }
}

printf("%d messages used in the %s domain, %d missing from %s.\n", count($usedIds), DOMAIN, $missingCount, implode(', ', COMPLETE_LOCALES));

exit($missingCount > 0 ? 1 : 0);
