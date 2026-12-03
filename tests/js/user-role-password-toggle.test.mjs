import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import vm from 'node:vm';

test('admin password-hash eye control requests on reveal and clears the hash on hide', async () => {
  const attributes = {
    'data-password-hash-url': '/admin/users/7/password-hash',
    'aria-pressed': 'false',
    'aria-label': 'Reveal stored password hash',
  };
  const buttonListeners = {};
  const classes = new Set();
  const value = { hidden: true, textContent: '' };
  const mask = { hidden: false, textContent: '••••••••' };
  const eye = { hidden: false };
  const eyeOff = { hidden: true };
  const cell = {
    classList: {
      add: (name) => classes.add(name),
      remove: (name) => classes.delete(name),
      contains: (name) => classes.has(name),
    },
    querySelector: (selector) => ({
      '[data-password-hash]': value,
      '[data-password-mask]': mask,
    })[selector] ?? null,
  };
  const button = {
    disabled: false,
    closest: () => cell,
    querySelector: (selector) => ({
      '[data-eye-open]': eye,
      '[data-eye-closed]': eyeOff,
    })[selector] ?? null,
    getAttribute: (name) => attributes[name] ?? null,
    setAttribute: (name, newValue) => { attributes[name] = newValue; },
    addEventListener: (name, listener) => { buttonListeners[name] = listener; },
  };
  let fetchCount = 0;
  let requestOptions;
  const document = {
    body: { classList: { contains: () => false } },
    getElementById: () => null,
    querySelector: () => ({ content: 'csrf-token-value' }),
    querySelectorAll: (selector) => selector === '[data-password-hash-toggle]' ? [button] : [],
  };

  vm.runInNewContext(readFileSync(new URL('../../public/js/app.js', import.meta.url), 'utf8'), {
    document,
    window: { addEventListener() {} },
    fetch: async (url, options) => {
      fetchCount++;
      requestOptions = { url, ...options };
      return { ok: true, json: async () => ({ hash: '$2y$12$stored-hash-fixture' }) };
    },
  });

  assert.equal(value.hidden, true);
  assert.equal(value.textContent, '');
  assert.equal(mask.hidden, false);

  await buttonListeners.click();
  assert.equal(fetchCount, 1);
  assert.equal(requestOptions.url, '/admin/users/7/password-hash');
  assert.equal(requestOptions.method, 'POST');
  assert.equal(requestOptions.cache, 'no-store');
  assert.equal(requestOptions.headers['X-CSRF-TOKEN'], 'csrf-token-value');
  assert.equal(value.textContent, '$2y$12$stored-hash-fixture');
  assert.equal(value.hidden, false);
  assert.equal(mask.hidden, true);
  assert.equal(attributes['aria-pressed'], 'true');
  assert.equal(eye.hidden, true);
  assert.equal(eyeOff.hidden, false);

  await buttonListeners.click();
  assert.equal(fetchCount, 1);
  assert.equal(value.textContent, '');
  assert.equal(value.hidden, true);
  assert.equal(mask.hidden, false);
  assert.equal(attributes['aria-pressed'], 'false');
  assert.equal(eye.hidden, false);
  assert.equal(eyeOff.hidden, true);
});
