{**
 * m4p_cookies
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}

{* Inline CSS and a deferred script of its own: the window has to be styled and working before any
   theme bundle that waits for the first interaction, and a stylesheet link would block rendering. *}
<style>{file_get_contents($m4p_cookies.css_file) nofilter}{$m4p_cookies.position_css nofilter}</style>
<script defer src="{$m4p_cookies.js_url|escape:'html':'UTF-8'}"></script>

{* The bar and the corner window start with the short message; "Customise" opens the categories as a window in the
   centre. The centre layout starts with the categories. *}
<div
    id="m4p-cookies"
    class="m4p-cookies m4p-cookies--{$m4p_cookies.layout|escape:'html':'UTF-8'}"
    data-layout="{$m4p_cookies.layout|escape:'html':'UTF-8'}"
    data-expires-days="{$m4p_cookies.expires_days|intval}"
    role="dialog"
    aria-labelledby="m4p-cookies-title"
    aria-describedby="m4p-cookies-text"
    hidden
>
    <div class="m4p-cookies__backdrop" hidden></div>

    <div class="m4p-cookies__window" role="document" tabindex="-1">
        <p id="m4p-cookies-title" class="m4p-cookies__title">{$m4p_cookies.intro_title|escape:'html':'UTF-8'}</p>
        <p id="m4p-cookies-text" class="m4p-cookies__text">
            {$m4p_cookies.intro_text|escape:'html':'UTF-8'}
            {if $m4p_cookies.policy_url}
                <a class="m4p-cookies__policy" href="{$m4p_cookies.policy_url|escape:'html':'UTF-8'}" target="_blank" rel="noopener">{$m4p_cookies.policy_label|escape:'html':'UTF-8'}</a>
            {/if}
        </p>

        <ul class="m4p-cookies__categories" data-m4p-cookies-view="prefs" hidden>
            {foreach from=$m4p_cookies.categories item=cat}
                <li class="m4p-cookies__category">
                    <label class="m4p-cookies__category-head">
                        <span class="m4p-cookies__category-text">
                            <span id="m4p-cookies-cat-{$cat.id|escape:'html':'UTF-8'}" class="m4p-cookies__category-title">{$cat.title|escape:'html':'UTF-8'}</span>
                            {if $cat.desc}
                                <span id="m4p-cookies-cat-{$cat.id|escape:'html':'UTF-8'}-desc" class="m4p-cookies__category-desc">{$cat.desc|escape:'html':'UTF-8'}</span>
                            {/if}
                        </span>
                        <span class="m4p-cookies__toggle{if $cat.required} m4p-cookies__toggle--locked{/if}">
                            <input
                                type="checkbox"
                                role="switch"
                                data-m4p-cookies-category="{$cat.id|escape:'html':'UTF-8'}"
                                aria-labelledby="m4p-cookies-cat-{$cat.id|escape:'html':'UTF-8'}"
                                {if $cat.desc}aria-describedby="m4p-cookies-cat-{$cat.id|escape:'html':'UTF-8'}-desc"{/if}
                                {if $cat.required}checked disabled{/if}
                            >
                            <span class="m4p-cookies__toggle-slider" aria-hidden="true"></span>
                        </span>
                    </label>
                </li>
            {/foreach}
        </ul>

        <div class="m4p-cookies__actions">
            <button type="button" class="btn m4p-cookies__btn m4p-cookies__btn--ghost" data-m4p-cookies-action="customize" data-m4p-cookies-view="banner">{$m4p_cookies.customize_label|escape:'html':'UTF-8'}</button>
            <button type="button" class="btn m4p-cookies__btn m4p-cookies__btn--secondary" data-m4p-cookies-action="save-prefs" data-m4p-cookies-view="prefs" hidden>{$m4p_cookies.save_label|escape:'html':'UTF-8'}</button>
            <button type="button" class="btn m4p-cookies__btn m4p-cookies__btn--secondary" data-m4p-cookies-action="reject-all">{$m4p_cookies.reject_all_label|escape:'html':'UTF-8'}</button>
            <button type="button" class="btn m4p-cookies__btn m4p-cookies__btn--primary" data-m4p-cookies-action="accept-all">{$m4p_cookies.accept_all_label|escape:'html':'UTF-8'}</button>
        </div>
    </div>
</div>
