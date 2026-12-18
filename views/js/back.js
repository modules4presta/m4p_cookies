/*
 * m4p_cookies
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */
/** Settings page: fields that apply to one choice only show while that choice is selected. */
(function () {
  'use strict';

  function fieldOf(form, name) {
    var input = form.querySelector('[name="' + name + '"], [name^="' + name + '_"], [name^="' + name + '["]');
    return input && input.closest('.m4p-field');
  }

  function init(form) {
    var rules = [
      { source: 'M4P_COOKIES_POLICY_CMS', show: function (value) { return value === '0'; }, fields: ['M4P_COOKIES_POLICY_URL'] },
      { source: 'M4P_COOKIES_LAYOUT', show: function (value) { return value === 'popup'; }, fields: ['M4P_COOKIES_POSITION'] },
    ];

    function sync() {
      rules.forEach(function (rule) {
        var source = form.querySelector('[name="' + rule.source + '"]');
        if (!source) {
          return;
        }
        var visible = rule.show(source.value);
        rule.fields.forEach(function (name) {
          var field = fieldOf(form, name);
          if (field && field.hidden === visible) {
            field.hidden = !visible;
            // The position editor sizes its sketch only while it is visible.
            form.closest('.m4p-admin').dispatchEvent(new CustomEvent('m4p:tab-shown'));
          }
        });
      });
    }

    form.addEventListener('change', sync);
    var discard = form.closest('.m4p-admin') && form.closest('.m4p-admin').querySelector('[data-m4p-discard]');
    if (discard) {
      discard.addEventListener('click', function () { window.setTimeout(sync, 0); });
    }
    sync();
  }

  function boot() {
    var form = document.querySelector('.m4p-admin[data-m4p-page] form[data-m4p-form]');
    if (form && form.querySelector('[name="M4P_COOKIES_LAYOUT"]')) {
      init(form);
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
