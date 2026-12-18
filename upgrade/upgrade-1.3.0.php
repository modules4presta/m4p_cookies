<?php

/**
 * m4p_cookies
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * The analytics and marketing categories become the first items of the list of optional categories; the policy
 * link points to the CMS page of the address used so far, or keeps that address for every language; the window
 * keeps its look as a window in the centre.
 */
function upgrade_module_1_3_0(Module $module): bool
{
    $languages = Language::getIDs(false);
    $texts = static function (string $key) use ($languages): array {
        $values = [];
        foreach ($languages as $idLang) {
            $values[(int) $idLang] = (string) Configuration::get($key, (int) $idLang);
        }

        return $values;
    };

    if (!Configuration::hasKey('M4P_COOKIES_CATS')) {
        $position = 0;
        foreach (['analytics' => 'ANALYTICS', 'marketing' => 'MARKETING'] as $key => $name) {
            if ((int) Configuration::get("M4P_COOKIES_ENABLE_{$name}") === 1) {
                ++$position;
                Configuration::updateValue("M4P_COOKIES_CAT_{$position}_KEY", $key);
                Configuration::updateValue("M4P_COOKIES_CAT_{$position}_TITLE", $texts("M4P_COOKIES_{$name}_TITLE"));
                Configuration::updateValue("M4P_COOKIES_CAT_{$position}_DESC", $texts("M4P_COOKIES_{$name}_DESC"));
            }
        }
        Configuration::updateValue('M4P_COOKIES_CATS', $position);
    }
    foreach (['ANALYTICS', 'MARKETING'] as $name) {
        foreach (["ENABLE_{$name}", "{$name}_TITLE", "{$name}_DESC"] as $old) {
            Configuration::deleteByName('M4P_COOKIES_' . $old);
        }
    }

    if (!Configuration::hasKey('M4P_COOKIES_POLICY_CMS')) {
        $url = (string) Configuration::get('M4P_COOKIES_POLICY_URL');
        $idCms = preg_match('#/content/(\d+)-#', $url, $match) ? (int) $match[1] : 0;
        if ($idCms > 0 && !Validate::isLoadedObject(new CMS($idCms))) {
            $idCms = 0;
        }
        Configuration::updateValue('M4P_COOKIES_POLICY_CMS', $idCms);
        Configuration::updateValue('M4P_COOKIES_POLICY_URL', array_fill_keys(array_map('intval', $languages), $idCms > 0 ? '' : $url));
    }

    if (!Configuration::hasKey('M4P_COOKIES_LAYOUT')) {
        Configuration::updateValue('M4P_COOKIES_LAYOUT', 'modal');
    }
    Configuration::deleteByName('M4P_COOKIES_POSITION');

    return true;
}
