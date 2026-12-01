(function () {
  'use strict';

  const storageKey = 'sc-form-retention-v1';
  const languageParams = ['lang', 'language', 'locale'];
  const expiry = 20 * 60 * 1000;
  const limit = 160000;

  function route(url) {
    const parsed = new URL(url, location.href);
    [...languageParams, 'error'].forEach(name => parsed.searchParams.delete(name));
    parsed.searchParams.sort();
    return parsed.pathname.replace(/\/$/, '') + parsed.search;
  }

  function eligible(form) {
    const action = new URL(form.action, location.href);
    return form.method === 'post' && action.origin === location.origin &&
      !form.matches('[data-no-form-retention]') &&
      !/(?:^|\/)(?:login|logout|forgot_password|reset_password|checkout|payment)(?:\/|$)/i.test(action.pathname);
  }

  function fields(form) {
    return Array.from(form.elements).filter(field =>
      field.name && !field.disabled && field.matches('input,select,textarea') &&
      !field.closest('[data-no-form-retention]') &&
      !/^(hidden|password|file|submit|button|reset|image)$/.test(field.type) &&
      !/password|captcha|csrf|token|honeypot|(?:^|_)(?:otp|pin|ssn|cvv|cvc|signature|card_number|routing_number|account_number|tax_id)(?:$|_)/i.test(field.name) &&
      !/(?:^|\s)(?:cc-\S+|one-time-code|current-password|new-password)(?:$|\s)/i.test(field.autocomplete || '') &&
      (field.tagName === 'SELECT' || field.tabIndex >= 0));
  }

  function grouped(form) {
    const groups = new Map();
    for (const field of fields(form)) {
      const key = JSON.stringify([field.name, field.type]);
      if (!groups.has(key)) groups.set(key, []);
      groups.get(key).push(field);
    }
    return groups;
  }

  function fieldValue(field, initial) {
    if (/^(checkbox|radio)$/.test(field.type)) return initial ? field.defaultChecked : field.checked;
    if (field.tagName === 'SELECT') {
      const options = Array.from(field.options);
      if (!initial) return options.filter(option => option.selected).map(option => option.value);
      const defaults = options.filter(option => option.defaultSelected);
      if (field.multiple) return defaults.map(option => option.value);
      if (defaults.length) return [defaults[defaults.length - 1].value];
      const first = options.find(option => !option.disabled && !option.closest('optgroup[disabled]'));
      return first ? [first.value] : [];
    }
    return initial ? field.defaultValue : field.value;
  }

  function snapshot(form, includeDefaults) {
    const entries = [];
    for (const [key, group] of grouped(form)) {
      const values = group.map(field => fieldValue(field, false));
      if (!includeDefaults && JSON.stringify(values) === JSON.stringify(group.map(field => fieldValue(field, true)))) continue;
      entries.push([key, group.map((field, i) => ({
        choice: /^(checkbox|radio)$/.test(field.type) ? field.value : null,
        value: values[i],
      }))]);
    }
    return entries;
  }

  function formsOnPage() {
    const occurrences = new Map();
    return Array.from(document.forms).filter(eligible).map(form => {
      const identity = JSON.stringify([form.id, form.name, route(form.action),
        form.id || form.name ? [] : Array.from(grouped(form).keys()).sort()]);
      const ordinal = occurrences.get(identity) || 0;
      occurrences.set(identity, ordinal + 1);
      return { form, key: JSON.stringify([identity, ordinal]) };
    });
  }

  function save(reason, submittedForm) {
    try {
      // Validation responses can render the user's submitted values as field defaults.
      const includeDefaults = failedResponse();
      const forms = formsOnPage()
        .filter(entry => !submittedForm || entry.form === submittedForm)
        .map(entry => [entry.key, snapshot(entry.form, includeDefaults)]).filter(entry => entry[1].length);
      const data = JSON.stringify({ reason, page: route(location.href), timestamp: Date.now(), forms });
      if (forms.length && data.length <= limit) sessionStorage.setItem(storageKey, data);
      else sessionStorage.removeItem(storageKey);
    } catch (error) { /* The form still works if browser storage is unavailable. */ }
  }

  function failedResponse() {
    const query = new URL(location.href).searchParams;
    const notices = document.querySelectorAll('.alert-danger, .sc-alert-error, .field-error-message, .validation-error, [aria-invalid="true"]');
    if (query.has('saved') || query.has('success')) return false;
    return query.has('error') || Array.from(notices).some(notice => notice.getClientRects().length);
  }

  function restore() {
    let draft;
    try {
      draft = JSON.parse(sessionStorage.getItem(storageKey));
      sessionStorage.removeItem(storageKey);
    } catch (error) { return; }
    if (!draft || draft.page !== route(location.href) || Date.now() - draft.timestamp > expiry ||
        (draft.reason === 'submit' && !failedResponse())) return;

    const savedForms = new Map(draft.forms);
    for (const { form, key } of formsOnPage()) {
      const entries = savedForms.get(key);
      if (!entries) continue;
      const groups = grouped(form);
      let refreshed = false;
      for (const [fieldKey, previous] of entries) {
        const group = groups.get(fieldKey) || [];
        if (group.length !== previous.length) continue;
        group.forEach((field, index) => {
          const { choice, value } = previous[index];
          if (/^(checkbox|radio)$/.test(field.type)) {
            const match = previous.find(entry => entry.choice === field.value);
            if (match) field.checked = match.value;
          } else if (field.tagName === 'SELECT') {
            if (value.length && !Array.from(field.options).some(option => value.includes(option.value))) return;
            for (const option of field.options) option.selected = value.includes(option.value);
            if (!value.length) field.selectedIndex = -1;
          } else if (choice === null) {
            field.value = value;
          }
          refreshed = true;
        });
      }
      if (refreshed && window.jQuery && window.jQuery.fn.selectpicker) {
        window.jQuery(form).find('select.selectpicker').selectpicker('refresh');
      }
    }
  }

  document.addEventListener('click', event => {
    const link = event.target.closest && event.target.closest('a[href]');
    if (!link || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey ||
        event.altKey || (link.target && link.target !== '_self') || link.hasAttribute('download')) return;
    const url = new URL(link.href, location.href);
    if (url.origin !== location.origin) return;
    const languageLink = /\/(?:staff|clients|authentication)\/change_language\//.test(url.pathname) ||
      (route(url) === route(location.href) && languageParams.some(name =>
        url.searchParams.has(name) && url.searchParams.get(name) !== new URL(location.href).searchParams.get(name)));
    if (languageLink) save('language');
  }, true);

  document.addEventListener('submit', event => {
    if (event.target instanceof HTMLFormElement && eligible(event.target)) save('submit', event.target);
  }, true);

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', restore, { once: true });
  else restore();
})();
