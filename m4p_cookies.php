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

require_once __DIR__ . '/classes/M4pCookiesPositions.php';

class M4p_Cookies extends Module
{
    public const CONFIG_INTRO_TITLE = 'M4P_COOKIES_INTRO_TITLE';
    public const CONFIG_INTRO_TEXT = 'M4P_COOKIES_INTRO_TEXT';

    public const CONFIG_ACCEPT_ALL_LABEL = 'M4P_COOKIES_ACCEPT_ALL_LABEL';
    public const CONFIG_REJECT_ALL_LABEL = 'M4P_COOKIES_REJECT_ALL_LABEL';
    public const CONFIG_CUSTOMIZE_LABEL = 'M4P_COOKIES_CUSTOMIZE_LABEL';
    public const CONFIG_SAVE_LABEL = 'M4P_COOKIES_SAVE_LABEL';

    public const CONFIG_NECESSARY_TITLE = 'M4P_COOKIES_NECESSARY_TITLE';
    public const CONFIG_NECESSARY_DESC = 'M4P_COOKIES_NECESSARY_DESC';

    public const CONFIG_POLICY_CMS = 'M4P_COOKIES_POLICY_CMS';
    public const CONFIG_POLICY_URL = 'M4P_COOKIES_POLICY_URL';
    public const CONFIG_POLICY_LABEL = 'M4P_COOKIES_POLICY_LABEL';
    public const CONFIG_EXPIRES_DAYS = 'M4P_COOKIES_EXPIRES_DAYS';
    public const CONFIG_LAYOUT = 'M4P_COOKIES_LAYOUT';
    public const CONFIG_CATEGORIES = 'M4P_COOKIES_CATS';

    /** Optional categories after the necessary one; ten categories in all. */
    private const MAX_CATEGORIES = 9;
    private const CATEGORY_ORDER = 'M4P_COOKIES_CAT_ORDER';
    private const POSITION_FIELD = 'M4P_COOKIES_POSITION';
    private const CATEGORY_FIELDS = ['KEY', 'TITLE', 'DESC'];
    private const NECESSARY_KEY = 'necessary';
    private const DEFAULT_EXPIRES_DAYS = 365;
    private const MAX_EXPIRES_DAYS = 730;
    private const LAYOUTS = ['modal', 'bar', 'popup'];
    private const PAGE_ID = 'm4p-cookies';
    private const SUBMIT = 'submitM4pCookies';
    private const CORE_MODULE = 'm4p_core';

    /** Texts edited per language. */
    private const LANG_KEYS = [
        self::CONFIG_INTRO_TITLE,
        self::CONFIG_INTRO_TEXT,
        self::CONFIG_ACCEPT_ALL_LABEL,
        self::CONFIG_REJECT_ALL_LABEL,
        self::CONFIG_CUSTOMIZE_LABEL,
        self::CONFIG_SAVE_LABEL,
        self::CONFIG_NECESSARY_TITLE,
        self::CONFIG_NECESSARY_DESC,
        self::CONFIG_POLICY_LABEL,
        self::CONFIG_POLICY_URL,
    ];

    public function __construct()
    {
        $this->name = 'm4p_cookies';
        $this->tab = 'administration';
        $this->version = '1.3.0';
        $this->author = 'Modules4Presta';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = ['min' => '1.7.6.0', 'max' => _PS_VERSION_];
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->trans('M4P Cookies Consent', [], 'Modules.M4pcookies.Admin');
        $this->description = $this->trans('A cookie consent banner with a preference panel and consent per category.', [], 'Modules.M4pcookies.Admin');
        $this->confirmUninstall = $this->trans('Uninstall the module? Its settings will be deleted.', [], 'Modules.M4pcookies.Admin');
    }

    public function isUsingNewTranslationSystem(): bool
    {
        return true;
    }

    public function install(): bool
    {
        return parent::install()
            && $this->registerHook('displayBeforeBodyClosingTag')
            && $this->setDefaults();
    }

    public function uninstall(): bool
    {
        foreach ($this->getConfigKeys() as $key) {
            Configuration::deleteByName($key);
        }

        return parent::uninstall();
    }

    /**
     * @return string[]
     */
    private function getConfigKeys(): array
    {
        $keys = array_merge(self::LANG_KEYS, [
            self::CONFIG_POLICY_CMS,
            self::CONFIG_EXPIRES_DAYS,
            self::CONFIG_LAYOUT,
            M4pCookiesPositions::CONFIG,
            self::CONFIG_CATEGORIES,
        ]);
        foreach (range(1, self::MAX_CATEGORIES) as $i) {
            foreach (self::CATEGORY_FIELDS as $field) {
                $keys[] = "M4P_COOKIES_CAT_{$i}_{$field}";
            }
        }

        return $keys;
    }

    /**
     * Default banner texts in the given locale, from the module's translation catalogues.
     *
     * @return array<string, string>
     */
    public function getDefaultTexts(string $locale): array
    {
        return [
            self::CONFIG_INTRO_TITLE => $this->trans('We respect your privacy', [], 'Modules.M4pcookies.Shop', $locale),
            self::CONFIG_INTRO_TEXT => $this->trans('We use cookies to make the shop work. With your consent we also use analytics and marketing cookies. You can change your choice at any time with the "Cookie settings" link in the footer.', [], 'Modules.M4pcookies.Shop', $locale),
            self::CONFIG_ACCEPT_ALL_LABEL => $this->trans('Accept all', [], 'Modules.M4pcookies.Shop', $locale),
            self::CONFIG_REJECT_ALL_LABEL => $this->trans('Reject optional', [], 'Modules.M4pcookies.Shop', $locale),
            self::CONFIG_CUSTOMIZE_LABEL => $this->trans('Customise settings', [], 'Modules.M4pcookies.Shop', $locale),
            self::CONFIG_SAVE_LABEL => $this->trans('Save my preferences', [], 'Modules.M4pcookies.Shop', $locale),
            self::CONFIG_NECESSARY_TITLE => $this->trans('Necessary (required)', [], 'Modules.M4pcookies.Shop', $locale),
            self::CONFIG_NECESSARY_DESC => $this->trans('They keep the cart, the login, the choice of language and currency, and your cookie choices working. They cannot be switched off.', [], 'Modules.M4pcookies.Shop', $locale),
            self::CONFIG_POLICY_LABEL => $this->trans('Cookie policy', [], 'Modules.M4pcookies.Shop', $locale),
            self::CONFIG_POLICY_URL => '',
        ];
    }

    /**
     * The starting optional categories: analytics and marketing.
     *
     * @return array<int, array{key: string, title: string, desc: string}>
     */
    public function getDefaultCategories(string $locale): array
    {
        return [
            [
                'key' => 'analytics',
                'title' => $this->trans('Analytics and statistics', [], 'Modules.M4pcookies.Shop', $locale),
                'desc' => $this->trans('They show how visitors use the shop: which pages they view, where they come from and how long they stay. They are used to improve the shop.', [], 'Modules.M4pcookies.Shop', $locale),
            ],
            [
                'key' => 'marketing',
                'title' => $this->trans('Marketing and advertising', [], 'Modules.M4pcookies.Shop', $locale),
                'desc' => $this->trans('They measure how advertising campaigns perform and let ads match your interests.', [], 'Modules.M4pcookies.Shop', $locale),
            ],
        ];
    }

    /**
     * Writes the defaults of the settings that are not stored yet, so a value saved before the installation is kept.
     */
    private function setDefaults(): bool
    {
        $languages = Language::getLanguages(false);
        foreach (self::LANG_KEYS as $key) {
            if (Configuration::hasKey($key)) {
                continue;
            }
            $values = [];
            foreach ($languages as $lang) {
                $values[(int) $lang['id_lang']] = $this->getDefaultTexts((string) $lang['locale'])[$key];
            }
            Configuration::updateValue($key, $values, true);
        }

        if (!Configuration::hasKey(self::CONFIG_CATEGORIES)) {
            $defaults = [];
            foreach ($languages as $lang) {
                $defaults[(int) $lang['id_lang']] = $this->getDefaultCategories((string) $lang['locale']);
            }
            $first = reset($defaults) ?: [];
            foreach (array_keys($first) as $index) {
                $position = $index + 1;
                Configuration::updateValue("M4P_COOKIES_CAT_{$position}_KEY", $first[$index]['key']);
                foreach (['TITLE' => 'title', 'DESC' => 'desc'] as $field => $part) {
                    $values = [];
                    foreach ($defaults as $idLang => $categories) {
                        $values[$idLang] = $categories[$index][$part];
                    }
                    Configuration::updateValue("M4P_COOKIES_CAT_{$position}_{$field}", $values);
                }
            }
            Configuration::updateValue(self::CONFIG_CATEGORIES, count($first));
        }

        $scalars = [
            self::CONFIG_POLICY_CMS => $this->findPolicyPage(),
            self::CONFIG_EXPIRES_DAYS => self::DEFAULT_EXPIRES_DAYS,
            self::CONFIG_LAYOUT => 'modal',
        ];
        foreach ($scalars as $key => $value) {
            if (!Configuration::hasKey($key)) {
                Configuration::updateValue($key, $value);
            }
        }

        return true;
    }

    /** The CMS page whose address names cookies, 0 when the shop has none. */
    public function findPolicyPage(): int
    {
        foreach (CMS::getCMSPages((int) Configuration::get('PS_LANG_DEFAULT'), null, true) as $page) {
            if (stripos((string) $page['link_rewrite'], 'cookie') !== false) {
                return (int) $page['id_cms'];
            }
        }

        return 0;
    }

    private function categoryCount(): int
    {
        return max(0, min(self::MAX_CATEGORIES, (int) Configuration::get(self::CONFIG_CATEGORIES)));
    }

    /**
     * Categories of the window: the necessary one first, then the optional ones in their order.
     *
     * @return array<int, array{id: string, title: string, desc: string, required: bool}>
     */
    private function windowCategories(int $idLang): array
    {
        $categories = [[
            'id' => self::NECESSARY_KEY,
            'title' => (string) Configuration::get(self::CONFIG_NECESSARY_TITLE, $idLang),
            'desc' => (string) Configuration::get(self::CONFIG_NECESSARY_DESC, $idLang),
            'required' => true,
        ]];
        if (!Configuration::hasKey(self::CONFIG_CATEGORIES)) {
            return array_merge($categories, $this->legacyCategories($idLang));
        }
        for ($i = 1; $i <= $this->categoryCount(); ++$i) {
            $title = trim((string) Configuration::get("M4P_COOKIES_CAT_{$i}_TITLE", $idLang));
            $key = (string) Configuration::get("M4P_COOKIES_CAT_{$i}_KEY");
            if ($title === '' || $key === '') {
                continue;
            }
            $categories[] = ['id' => $key, 'title' => $title, 'desc' => (string) Configuration::get("M4P_COOKIES_CAT_{$i}_DESC", $idLang), 'required' => false];
        }

        return $categories;
    }

    /**
     * The analytics and marketing categories as stored before 1.3.0, until its upgrade has run.
     *
     * @return array<int, array{id: string, title: string, desc: string, required: bool}>
     */
    private function legacyCategories(int $idLang): array
    {
        $categories = [];
        foreach (['analytics' => 'ANALYTICS', 'marketing' => 'MARKETING'] as $id => $name) {
            if ((int) Configuration::get("M4P_COOKIES_ENABLE_{$name}") === 1) {
                $categories[] = [
                    'id' => $id,
                    'title' => (string) Configuration::get("M4P_COOKIES_{$name}_TITLE", $idLang),
                    'desc' => (string) Configuration::get("M4P_COOKIES_{$name}_DESC", $idLang),
                    'required' => false,
                ];
            }
        }

        return $categories;
    }

    private function policyHref(int $idLang): string
    {
        $idCms = (int) Configuration::get(self::CONFIG_POLICY_CMS);
        if ($idCms > 0) {
            $cms = new CMS($idCms, $idLang);
            if (Validate::isLoadedObject($cms) && $cms->active) {
                return $this->context->link->getCMSLink($cms, null, true, $idLang);
            }
        }

        return $this->href((string) Configuration::get(self::CONFIG_POLICY_URL, $idLang));
    }

    private function option(string $key, array $allowed, string $default): string
    {
        $value = (string) Configuration::get($key);

        return in_array($value, $allowed, true) ? $value : $default;
    }


    /**
     * @param array<string, mixed> $params
     */
    public function hookDisplayBeforeBodyClosingTag(array $params): string
    {
        $idLang = (int) $this->context->language->id;
        $expires = (int) Configuration::get(self::CONFIG_EXPIRES_DAYS);

        $this->context->smarty->assign([
            'm4p_cookies' => [
                'css_file' => _PS_MODULE_DIR_ . $this->name . '/views/css/cookies.css',
                'js_url' => $this->_path . 'views/js/cookies.js?v=' . filemtime(__DIR__ . '/views/js/cookies.js'),
                'intro_title' => Configuration::get(self::CONFIG_INTRO_TITLE, $idLang),
                'intro_text' => Configuration::get(self::CONFIG_INTRO_TEXT, $idLang),
                'accept_all_label' => Configuration::get(self::CONFIG_ACCEPT_ALL_LABEL, $idLang),
                'reject_all_label' => Configuration::get(self::CONFIG_REJECT_ALL_LABEL, $idLang),
                'customize_label' => Configuration::get(self::CONFIG_CUSTOMIZE_LABEL, $idLang),
                'save_label' => Configuration::get(self::CONFIG_SAVE_LABEL, $idLang),
                'policy_url' => $this->policyHref($idLang),
                'policy_label' => Configuration::get(self::CONFIG_POLICY_LABEL, $idLang),
                'expires_days' => $expires > 0 ? $expires : self::DEFAULT_EXPIRES_DAYS,
                'layout' => $this->option(self::CONFIG_LAYOUT, self::LAYOUTS, 'modal'),
                'position_css' => M4pCookiesPositions::css(),
                'categories' => $this->windowCategories($idLang),
            ],
        ]);

        return $this->display(__FILE__, 'views/templates/hook/banner.tpl');
    }

    /**
     * A path from the shop root ("/content/6-cookies") gets the current address of the shop, so it survives a move to
     * another domain; a full address is used as entered.
     */
    private function href(string $url): string
    {
        $url = trim($url);
        if ($url === '' || $url[0] !== '/' || substr($url, 0, 2) === '//') {
            return $url;
        }

        return rtrim($this->context->shop->getBaseURL(true), '/') . $url;
    }

    private static function isAddress(string $url): bool
    {
        return $url === ''
            || ($url[0] === '/' && substr($url, 0, 2) !== '//')
            || (Validate::isAbsoluteUrl($url) && preg_match('#^https?://#i', $url));
    }

    // ---- Back office -------------------------------------------------------------------------

    public function getContent(): string
    {
        $alerts = [];
        if (Tools::isSubmit(self::SUBMIT)) {
            $error = $this->validate();
            if ($error === '') {
                $this->saveSettings();
                Tools::redirectAdmin($this->adminUrl(['saved' => 1]));
            }
            $alerts[] = ['type' => 'danger', 'text' => $error];
        }
        if (Tools::getValue('saved')) {
            $alerts[] = ['type' => 'success', 'text' => $this->trans('Settings saved.', [], 'Modules.M4pcookies.Admin')];
        }

        $controller = $this->context->controller;
        $controller->addCSS($this->_path . 'views/css/m4p-admin.css?v=' . filemtime(__DIR__ . '/views/css/m4p-admin.css'), 'all');
        foreach (['m4p-admin', 'back'] as $file) {
            $controller->addJS($this->_path . 'views/js/' . $file . '.js?v=' . filemtime(__DIR__ . '/views/js/' . $file . '.js'));
        }
        $this->context->smarty->assign('m4p_page', $this->adminPage($alerts));

        return $this->context->smarty->fetch(__DIR__ . '/views/templates/admin/m4p-admin/page.tpl');
    }

    private function adminUrl(array $params = []): string
    {
        return $this->context->link->getAdminLink('AdminModules', true, [], array_merge(['configure' => $this->name], $params));
    }

    /** The posted slots of the categories in their order. @return int[] */
    private function postedSlots(): array
    {
        return array_slice(array_values(array_unique(array_filter(
            array_map('intval', explode(',', (string) Tools::getValue(self::CATEGORY_ORDER))),
            static function (int $slot): bool {
                return $slot >= 1 && $slot <= self::MAX_CATEGORIES;
            }
        ))), 0, self::MAX_CATEGORIES);
    }

    /** A category id for the scripts of the shop: small letters, digits and underscores. */
    private static function categoryKey(string $value): string
    {
        return substr(trim((string) preg_replace('/[^a-z0-9_]+/', '_', strtolower(trim($value))), '_'), 0, 32);
    }

    /** @return string the error to show, empty when the form can be saved */
    private function validate(): string
    {
        if ((int) Tools::getValue(self::CONFIG_POLICY_CMS) === 0) {
            foreach (Language::getIDs(false) as $idLang) {
                if (!self::isAddress(trim((string) Tools::getValue(self::CONFIG_POLICY_URL . '_' . $idLang)))) {
                    return $this->trans('Enter the policy address as a full http:// or https:// address or as a path from the shop address, e.g. /content/6-cookies.', [], 'Modules.M4pcookies.Admin');
                }
            }
        }
        if (!Tools::getIsset(self::CATEGORY_ORDER)) {
            return '';
        }
        $keys = [self::NECESSARY_KEY];
        foreach ($this->postedSlots() as $slot) {
            $key = self::categoryKey((string) Tools::getValue("M4P_COOKIES_CAT_{$slot}_KEY"));
            if ($key === '') {
                return $this->trans('Every category needs an id for the scripts, e.g. preferences.', [], 'Modules.M4pcookies.Admin');
            }
            if (in_array($key, $keys, true)) {
                return $this->trans('The category id "%id%" is used twice. Each category needs its own id.', ['%id%' => $key], 'Modules.M4pcookies.Admin');
            }
            $keys[] = $key;
        }

        return '';
    }

    private function saveSettings(): void
    {
        foreach (self::LANG_KEYS as $key) {
            Configuration::updateValue($key, $this->postedLangValues($key), true);
        }
        $idCms = (int) Tools::getValue(self::CONFIG_POLICY_CMS);
        Configuration::updateValue(self::CONFIG_POLICY_CMS, $idCms > 0 && Validate::isLoadedObject(new CMS($idCms)) ? $idCms : 0);

        $expires = (int) Tools::getValue(self::CONFIG_EXPIRES_DAYS);
        Configuration::updateValue(self::CONFIG_EXPIRES_DAYS, $expires > 0 ? min($expires, self::MAX_EXPIRES_DAYS) : self::DEFAULT_EXPIRES_DAYS);
        $layout = (string) Tools::getValue(self::CONFIG_LAYOUT);
        Configuration::updateValue(self::CONFIG_LAYOUT, in_array($layout, self::LAYOUTS, true) ? $layout : 'modal');
        M4pCookiesPositions::save(Tools::getValue(self::POSITION_FIELD));

        $this->saveCategories();
    }


    /** Saves the posted categories in the order of the order field as categories 1..n and removes the ones after. */
    private function saveCategories(): void
    {
        if (!Tools::getIsset(self::CATEGORY_ORDER)) {
            return;
        }
        $categories = [];
        foreach ($this->postedSlots() as $slot) {
            $categories[] = [
                'KEY' => self::categoryKey((string) Tools::getValue("M4P_COOKIES_CAT_{$slot}_KEY")),
                'TITLE' => $this->postedLangValues("M4P_COOKIES_CAT_{$slot}_TITLE"),
                'DESC' => $this->postedLangValues("M4P_COOKIES_CAT_{$slot}_DESC"),
            ];
        }
        foreach (range(1, self::MAX_CATEGORIES) as $position) {
            foreach (self::CATEGORY_FIELDS as $field) {
                $key = "M4P_COOKIES_CAT_{$position}_{$field}";
                if (isset($categories[$position - 1])) {
                    Configuration::updateValue($key, $categories[$position - 1][$field]);
                } else {
                    Configuration::deleteByName($key);
                }
            }
        }
        Configuration::updateValue(self::CONFIG_CATEGORIES, count($categories));
    }

    /** @return array<int, string> */
    private function postedLangValues(string $key): array
    {
        $values = [];
        foreach (Language::getIDs(false) as $idLang) {
            $values[(int) $idLang] = trim((string) Tools::getValue($key . '_' . $idLang));
        }

        return $values;
    }

    /** Posted values after a failed save, otherwise the saved ones. @return array<int, string> */
    private function langValues(string $key): array
    {
        $values = [];
        foreach (Language::getIDs(false) as $idLang) {
            $values[(int) $idLang] = Tools::isSubmit(self::SUBMIT)
                ? (string) Tools::getValue($key . '_' . $idLang)
                : (string) Configuration::get($key, (int) $idLang);
        }

        return $values;
    }

    /** A posted value after a failed save, otherwise the saved one. */
    private function value(string $key, string $saved): string
    {
        return Tools::isSubmit(self::SUBMIT) ? (string) Tools::getValue($key) : $saved;
    }

    /** @return array<string, mixed> */
    private function textField(string $key, string $label, string $help = '', bool $area = false): array
    {
        $field = ['type' => $area ? 'ml_textarea' : 'ml_text', 'name' => $key, 'value' => $this->langValues($key), 'label' => $label];
        if ($area) {
            $field['rows'] = 3;
        }
        if ($help !== '') {
            $field['help'] = $help;
        }

        return $field;
    }

    private function adminPage(array $alerts): array
    {
        $languages = [];
        foreach (Language::getLanguages(false) as $language) {
            $languages[] = ['id' => (int) $language['id_lang'], 'iso' => (string) $language['iso_code'], 'name' => (string) $language['name']];
        }
        $enabled = Module::isEnabled($this->name);
        $repository = 'https://github.com/modules4presta/' . $this->name;
        $page = [
            'id' => self::PAGE_ID,
            'action' => $this->adminUrl(),
            'submit_name' => self::SUBMIT,
            'lang_id' => (int) $this->context->language->id,
            'languages' => $languages,
            'header' => [
                'logo' => $this->_path . 'views/img/brand/m4p-free.svg',
                'mark' => 'CK',
                'name' => $this->displayName,
                'purpose' => $this->trans('A cookie consent window with consent per category and a link to the policy.', [], 'Modules.M4pcookies.Admin'),
                'version' => $this->version,
                'enabled' => $enabled,
                'status' => $enabled ? $this->trans('Enabled', [], 'Modules.M4pcookies.Admin') : $this->trans('Disabled', [], 'Modules.M4pcookies.Admin'),
                'update' => $this->updateState(),
                'links' => [
                    ['label' => $this->trans('Documentation', [], 'Modules.M4pcookies.Admin'), 'url' => $repository . '#readme'],
                    ['label' => $this->trans('Changes', [], 'Modules.M4pcookies.Admin'), 'url' => $repository . '/blob/main/CHANGELOG.md'],
                    ['label' => $this->trans('Help', [], 'Modules.M4pcookies.Admin'), 'url' => $repository . '/issues'],
                ],
            ],
            'tiles' => $this->stateTiles(),
            'alerts' => $alerts,
            'tabs' => [],
            'i18n' => [
                'state' => $this->trans('Module state', [], 'Modules.M4pcookies.Admin'),
                'tasks' => $this->trans('Settings', [], 'Modules.M4pcookies.Admin'),
                'changed' => $this->trans('Changed fields: %count%', [], 'Modules.M4pcookies.Admin'),
                'saving' => $this->trans('Saving…', [], 'Modules.M4pcookies.Admin'),
                'discard' => $this->trans('Discard changes', [], 'Modules.M4pcookies.Admin'),
                'save' => $this->trans('Save changes', [], 'Modules.M4pcookies.Admin'),
                'select_all' => $this->trans('Select all', [], 'Modules.M4pcookies.Admin'),
                'selected' => $this->trans('Selected %checked% of %total%', [], 'Modules.M4pcookies.Admin'),
                'field_language' => $this->trans('Field language', [], 'Modules.M4pcookies.Admin'),
                'filled' => $this->trans('Filled in', [], 'Modules.M4pcookies.Admin'),
                'empty' => $this->trans('Empty', [], 'Modules.M4pcookies.Admin'),
                'empty_languages' => $this->trans('Empty languages: %count%', [], 'Modules.M4pcookies.Admin'),
                'on' => $this->trans('Yes', [], 'Modules.M4pcookies.Admin'),
                'off' => $this->trans('No', [], 'Modules.M4pcookies.Admin'),
            ],
        ];
        $page['tabs'] = [
            ['id' => 'banner', 'label' => $this->trans('Window', [], 'Modules.M4pcookies.Admin'), 'cards' => $this->windowCards()],
            ['id' => 'categories', 'label' => $this->trans('Categories', [], 'Modules.M4pcookies.Admin'), 'cards' => $this->categoryCards($page)],
            ['id' => 'behaviour', 'label' => $this->trans('Look and behaviour', [], 'Modules.M4pcookies.Admin'), 'cards' => $this->behaviourCards()],
        ];

        return $page;
    }

    /** @return array<int, array<string, mixed>> */
    private function windowCards(): array
    {
        $pages = [['value' => '0', 'label' => $this->trans('Own address', [], 'Modules.M4pcookies.Admin')]];
        foreach (CMS::getCMSPages((int) $this->context->language->id, null, true) as $cms) {
            $pages[] = ['value' => (string) (int) $cms['id_cms'], 'label' => (string) $cms['meta_title']];
        }

        return [
            [
                'title' => $this->trans('Message', [], 'Modules.M4pcookies.Admin'),
                'fields' => [
                    $this->textField(self::CONFIG_INTRO_TITLE, $this->trans('Title', [], 'Modules.M4pcookies.Admin')),
                    $this->textField(self::CONFIG_INTRO_TEXT, $this->trans('Text', [], 'Modules.M4pcookies.Admin'), '', true),
                ],
            ],
            [
                'title' => $this->trans('Policy link', [], 'Modules.M4pcookies.Admin'),
                'desc' => $this->trans('The link stands at the end of the text and opens in a new tab.', [], 'Modules.M4pcookies.Admin'),
                'fields' => [
                    $this->textField(self::CONFIG_POLICY_LABEL, $this->trans('Link text', [], 'Modules.M4pcookies.Admin')),
                    [
                        'type' => 'select', 'name' => self::CONFIG_POLICY_CMS, 'options' => $pages,
                        'value' => $this->value(self::CONFIG_POLICY_CMS, (string) (int) Configuration::get(self::CONFIG_POLICY_CMS)),
                        'label' => $this->trans('Policy page', [], 'Modules.M4pcookies.Admin'),
                        'help' => $this->trans('A page from Design > Pages; the link leads to it in the language of the visitor.', [], 'Modules.M4pcookies.Admin'),
                    ],
                    $this->textField(self::CONFIG_POLICY_URL, $this->trans('Own address', [], 'Modules.M4pcookies.Admin'), $this->trans('A full address or a path from the shop address, e.g. /content/6-cookies. Empty: no link.', [], 'Modules.M4pcookies.Admin')),
                ],
            ],
            [
                'title' => $this->trans('Buttons', [], 'Modules.M4pcookies.Admin'),
                'fields' => [
                    $this->textField(self::CONFIG_ACCEPT_ALL_LABEL, $this->trans('Accept all', [], 'Modules.M4pcookies.Admin')),
                    $this->textField(self::CONFIG_REJECT_ALL_LABEL, $this->trans('Reject optional', [], 'Modules.M4pcookies.Admin')),
                    $this->textField(self::CONFIG_SAVE_LABEL, $this->trans('Save the choice', [], 'Modules.M4pcookies.Admin')),
                    $this->textField(self::CONFIG_CUSTOMIZE_LABEL, $this->trans('Customise', [], 'Modules.M4pcookies.Admin'), $this->trans('Shown on the bar and in the corner window; it opens the list of categories.', [], 'Modules.M4pcookies.Admin')),
                ],
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function categoryCards(array $page): array
    {
        $stored = $this->storedCategories();
        $count = count($stored);
        $idLang = (int) $page['lang_id'];
        $items = [];
        foreach (range(1, self::MAX_CATEGORIES) as $i) {
            $prefix = "M4P_COOKIES_CAT_{$i}_";
            $category = $stored[$i - 1] ?? ['key' => '', 'title' => [], 'desc' => []];
            $items[] = [
                'id' => $i,
                'used' => $i <= $count,
                'label' => $this->trans('Category %number%', ['%number%' => $i], 'Modules.M4pcookies.Admin'),
                'summary' => trim((string) ($category['title'][$idLang] ?? '')),
                'summary_name' => $prefix . 'TITLE',
                'note' => $category['key'],
                'fields' => [
                    ['type' => 'ml_text', 'name' => $prefix . 'TITLE', 'value' => $category['title'], 'label' => $this->trans('Name', [], 'Modules.M4pcookies.Admin')],
                    [
                        'type' => 'text', 'name' => $prefix . 'KEY', 'value' => $category['key'],
                        'label' => $this->trans('Id for the scripts', [], 'Modules.M4pcookies.Admin'),
                        'help' => $this->trans('The shop scripts check the consent by this id, e.g. analytics, marketing, preferences. Small letters, digits and underscores.', [], 'Modules.M4pcookies.Admin'),
                    ],
                    ['type' => 'ml_textarea', 'wide' => true, 'name' => $prefix . 'DESC', 'value' => $category['desc'], 'rows' => 3, 'label' => $this->trans('Description', [], 'Modules.M4pcookies.Admin')],
                ],
            ];
        }

        return [
            [
                'title' => $this->trans('Necessary', [], 'Modules.M4pcookies.Admin'),
                'desc' => $this->trans('Always first and always on; the visitor cannot switch them off.', [], 'Modules.M4pcookies.Admin'),
                'fields' => [
                    $this->textField(self::CONFIG_NECESSARY_TITLE, $this->trans('Name', [], 'Modules.M4pcookies.Admin')),
                    $this->textField(self::CONFIG_NECESSARY_DESC, $this->trans('Description', [], 'Modules.M4pcookies.Admin'), '', true),
                ],
            ],
            [
                'title' => $this->trans('Optional categories', [], 'Modules.M4pcookies.Admin'),
                'desc' => $this->trans('The visitor switches each of them on or off. Up to ten categories with the necessary one.', [], 'Modules.M4pcookies.Admin'),
                'fields' => [[
                    'type' => 'repeat', 'name' => self::CATEGORY_ORDER, 'value' => $count ? implode(',', range(1, $count)) : '',
                    'min' => 0, 'max' => self::MAX_CATEGORIES, 'items' => $items,
                    'i18n' => [
                        'item' => $this->trans('Category %number%', [], 'Modules.M4pcookies.Admin'),
                        'count' => $this->trans('Optional categories: %count% of %total%', [], 'Modules.M4pcookies.Admin'),
                        'add' => $this->trans('Add a category', [], 'Modules.M4pcookies.Admin'),
                        'remove' => $this->trans('Remove the category', [], 'Modules.M4pcookies.Admin'),
                        'untitled' => $this->trans('No name – the category is left out', [], 'Modules.M4pcookies.Admin'),
                        'empty' => $this->trans('No optional categories. The window asks for the necessary cookies only.', [], 'Modules.M4pcookies.Admin'),
                        'up' => $this->trans('Move up', [], 'Modules.M4pcookies.Admin'),
                        'down' => $this->trans('Move down', [], 'Modules.M4pcookies.Admin'),
                        'changed' => $this->trans('Changed', [], 'Modules.M4pcookies.Admin'),
                    ],
                ]],
            ],
        ];
    }

    /**
     * The saved optional categories with their texts per language; before the 1.3.0 upgrade the former analytics and
     * marketing categories.
     *
     * @return array<int, array{key: string, title: array<int, string>, desc: array<int, string>}>
     */
    private function storedCategories(): array
    {
        $ids = Language::getIDs(false);
        $texts = static function (string $key) use ($ids): array {
            $values = [];
            foreach ($ids as $idLang) {
                $values[(int) $idLang] = (string) Configuration::get($key, (int) $idLang);
            }

            return $values;
        };
        $categories = [];
        if (!Configuration::hasKey(self::CONFIG_CATEGORIES)) {
            foreach (['analytics' => 'ANALYTICS', 'marketing' => 'MARKETING'] as $key => $name) {
                if ((int) Configuration::get("M4P_COOKIES_ENABLE_{$name}") === 1) {
                    $categories[] = ['key' => $key, 'title' => $texts("M4P_COOKIES_{$name}_TITLE"), 'desc' => $texts("M4P_COOKIES_{$name}_DESC")];
                }
            }

            return $categories;
        }
        for ($i = 1; $i <= $this->categoryCount(); ++$i) {
            $categories[] = [
                'key' => (string) Configuration::get("M4P_COOKIES_CAT_{$i}_KEY"),
                'title' => $texts("M4P_COOKIES_CAT_{$i}_TITLE"),
                'desc' => $texts("M4P_COOKIES_CAT_{$i}_DESC"),
            ];
        }

        return $categories;
    }

    /** @return array<string, mixed> the position editor of the kit with the two bottom corners, one tab per width */
    private function positionField(): array
    {
        $rows = M4pCookiesPositions::rows();
        $core = $rows !== [] && $rows[0]['core'];
        $widths = [];
        foreach ($rows as $i => $row) {
            $next = isset($rows[$i + 1]) ? $rows[$i + 1]['min'] : null;
            $viewport = M4pCookiesPositions::viewport($row['min'], $next);
            $side = $row['corner'] === 'bottom-right' ? 'right' : 'left';
            $widths[] = [
                'index' => $row['key'],
                'label' => $row['label'],
                'min' => $row['min'],
                'own' => false,
                'note' => $core
                    ? $this->trans('From %width% px – a width of M4P Core', ['%width%' => $row['min']], 'Modules.M4pcookies.Admin')
                    : $this->trans('From %width% px', ['%width%' => $row['min']], 'Modules.M4pcookies.Admin'),
                'corner' => $row['corner'],
                'v_side' => 'bottom',
                'h_side' => $side,
                'y' => $row['y'],
                'x' => $row['x'],
                'show' => true,
                'viewport' => $viewport,
                'target' => M4pCookiesPositions::targetSize($row['min'], $viewport[0], $row['x']),
                'hidden' => [],
            ];
        }

        return [
            'type' => 'position', 'name' => self::POSITION_FIELD,
            'label' => $this->trans('Place of the corner window', [], 'Modules.M4pcookies.Admin'),
            'help' => $this->trans('Each width applies from its starting width up to the next one. The contact button usually stands in the right corner.', [], 'Modules.M4pcookies.Admin'),
            'target_label' => $this->trans('Cookies', [], 'Modules.M4pcookies.Admin'),
            'max_y' => M4pCookiesPositions::MAX_OFFSET_PX,
            'max_x' => M4pCookiesPositions::MAX_OFFSET_PX,
            'frame_height' => 320,
            'show_toggle' => false,
            'widths' => $widths,
            'add' => null,
            'link' => $core ? ['label' => $this->trans('Change the widths in M4P Core', [], 'Modules.M4pcookies.Admin'), 'url' => $this->context->link->getAdminLink('AdminM4pCoreSettings') . '&section=breakpoints'] : null,
            'i18n' => [
                'top' => $this->trans('Top', [], 'Modules.M4pcookies.Admin'),
                'right' => $this->trans('Right', [], 'Modules.M4pcookies.Admin'),
                'bottom' => $this->trans('Bottom', [], 'Modules.M4pcookies.Admin'),
                'left' => $this->trans('Left', [], 'Modules.M4pcookies.Admin'),
                'auto' => 'auto',
                'corner' => $this->trans('Corner', [], 'Modules.M4pcookies.Admin'),
                'corners' => [
                    'bottom-left' => $this->trans('Bottom left', [], 'Modules.M4pcookies.Admin'),
                    'bottom-right' => $this->trans('Bottom right', [], 'Modules.M4pcookies.Admin'),
                ],
                'show' => '',
                'name' => '',
                'from' => '',
                'remove' => '',
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function behaviourCards(): array
    {
        return [
            [
                'title' => $this->trans('Look of the window', [], 'Modules.M4pcookies.Admin'),
                'fields' => [
                    [
                        'type' => 'select', 'name' => self::CONFIG_LAYOUT, 'value' => $this->value(self::CONFIG_LAYOUT, $this->option(self::CONFIG_LAYOUT, self::LAYOUTS, 'modal')),
                        'label' => $this->trans('Layout', [], 'Modules.M4pcookies.Admin'),
                        'help' => $this->trans('In the centre the window shows the categories at once and covers the page. The bar and the corner window show the message with the buttons and leave the page usable; "Customise" opens the categories.', [], 'Modules.M4pcookies.Admin'),
                        'options' => [
                            ['value' => 'modal', 'label' => $this->trans('Window in the centre', [], 'Modules.M4pcookies.Admin')],
                            ['value' => 'bar', 'label' => $this->trans('Bar at the bottom', [], 'Modules.M4pcookies.Admin')],
                            ['value' => 'popup', 'label' => $this->trans('Window in a corner', [], 'Modules.M4pcookies.Admin')],
                        ],
                    ],
                    $this->positionField(),
                ],
            ],
            [
                'title' => $this->trans('Consent', [], 'Modules.M4pcookies.Admin'),
                'fields' => [[
                    'type' => 'number', 'name' => self::CONFIG_EXPIRES_DAYS, 'value' => $this->value(self::CONFIG_EXPIRES_DAYS, (string) ((int) Configuration::get(self::CONFIG_EXPIRES_DAYS) ?: self::DEFAULT_EXPIRES_DAYS)),
                    'min' => 1, 'max' => self::MAX_EXPIRES_DAYS, 'unit' => $this->trans('days', [], 'Modules.M4pcookies.Admin'),
                    'label' => $this->trans('Consent valid for', [], 'Modules.M4pcookies.Admin'),
                    'help' => $this->trans('After this time the window asks again.', [], 'Modules.M4pcookies.Admin'),
                ]],
            ],
        ];
    }

    /**
     * Update line of the header from m4p_core's update check; null hides it when m4p_core is not there.
     *
     * @return array{type: string, label: string, url: string}|null
     */
    private function updateState(): ?array
    {
        if (!Module::isEnabled(self::CORE_MODULE)) {
            return null;
        }
        Module::getInstanceByName(self::CORE_MODULE);
        if (!class_exists('M4pCoreUpdates')) {
            return null;
        }
        foreach (M4pCoreUpdates::components() as $row) {
            if ($row['theme'] || $row['name'] !== $this->name) {
                continue;
            }
            if ($row['state'] === M4pCoreUpdates::STATE_UPDATE) {
                return ['type' => 'info', 'label' => $this->trans('Version %version% available', ['%version%' => $row['available']], 'Modules.M4pcookies.Admin'), 'url' => (string) $row['url']];
            }
            if ($row['state'] === M4pCoreUpdates::STATE_CURRENT) {
                return ['type' => 'success', 'label' => $this->trans('Up to date', [], 'Modules.M4pcookies.Admin'), 'url' => ''];
            }
        }

        return ['type' => 'neutral', 'label' => $this->trans('Updates: not checked', [], 'Modules.M4pcookies.Admin'), 'url' => ''];
    }

    /** @return array<int, array<string, mixed>> */
    private function stateTiles(): array
    {
        $info = $this->trans('Information', [], 'Modules.M4pcookies.Admin');
        $missing = [];
        foreach (Language::getLanguages(false) as $language) {
            if ($this->policyHref((int) $language['id_lang']) === '') {
                $missing[] = strtoupper((string) $language['iso_code']);
            }
        }
        $layouts = [
            'modal' => $this->trans('Window in the centre', [], 'Modules.M4pcookies.Admin'),
            'bar' => $this->trans('Bar at the bottom', [], 'Modules.M4pcookies.Admin'),
            'popup' => $this->trans('Window in a corner', [], 'Modules.M4pcookies.Admin'),
        ];
        $layout = $this->option(self::CONFIG_LAYOUT, self::LAYOUTS, 'modal');

        return [
            [
                'label' => $this->trans('Consent categories', [], 'Modules.M4pcookies.Admin'),
                'value' => count($this->windowCategories((int) $this->context->language->id)),
                'suffix' => $this->trans('of %total%', ['%total%' => self::MAX_CATEGORIES + 1], 'Modules.M4pcookies.Admin'),
                'state' => 'ok', 'state_label' => $info,
            ],
            [
                'label' => $this->trans('Policy link', [], 'Modules.M4pcookies.Admin'),
                'value' => $missing === [] ? $this->trans('Set', [], 'Modules.M4pcookies.Admin') : $this->trans('Missing', [], 'Modules.M4pcookies.Admin'),
                'note' => $missing === [] ? '' : $this->trans('Languages: %languages%', ['%languages%' => implode(', ', $missing)], 'Modules.M4pcookies.Admin'),
                'state' => $missing === [] ? 'ok' : 'warning',
                'state_label' => $missing === [] ? $this->trans('Fine', [], 'Modules.M4pcookies.Admin') : $this->trans('The window has no link to the policy', [], 'Modules.M4pcookies.Admin'),
            ],
            [
                'label' => $this->trans('Window', [], 'Modules.M4pcookies.Admin'),
                'value' => $layouts[$layout],
                'note' => $this->trans('Consent valid for %days% days', ['%days%' => (int) Configuration::get(self::CONFIG_EXPIRES_DAYS) ?: self::DEFAULT_EXPIRES_DAYS], 'Modules.M4pcookies.Admin'),
                'state' => 'ok', 'state_label' => $info,
            ],
        ];
    }
}
