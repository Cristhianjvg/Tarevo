import test from 'node:test';
import assert from 'node:assert/strict';
import { createSwaggerInterceptor } from '../../resources/js/swagger-interceptor.js';

const origin = 'http://localhost:8000';
const sessionUrl = `${origin}/api/v1/sesion`;

test('Swagger can load its definition when method is omitted', async () => {
    const intercept = createSwaggerInterceptor(origin, sessionUrl, async () => {
        assert.fail('Loading the definition must not fetch a CSRF session');
    });
    const request = await intercept({ url: `${origin}/api/docs/openapi.json` });
    assert.equal(request.headers.Accept, 'application/json');
    assert.equal(request.credentials, 'same-origin');
});

test('session writes obtain the latest CSRF token', async () => {
    const intercept = createSwaggerInterceptor(origin, sessionUrl, async (url, options) => {
        assert.equal(url, sessionUrl);
        assert.equal(options.credentials, 'same-origin');
        assert.equal(options.cache, 'no-store');
        return { ok: true, json: async () => ({ csrf_token: 'test-only-token' }) };
    });
    const request = await intercept({ url: sessionUrl, method: 'post' });
    assert.equal(request.headers['X-CSRF-TOKEN'], 'test-only-token');
});

test('the interceptor rejects other origins before fetching credentials', async () => {
    const intercept = createSwaggerInterceptor(origin, sessionUrl, async () => {
        assert.fail('No fetch should be made');
    });
    await assert.rejects(intercept({ url: 'https://example.test/api/v1/sesion', method: 'POST' }), /mismo origen/);
});

test('session failures prevent the protected request', async () => {
    const intercept = createSwaggerInterceptor(origin, sessionUrl, async () => ({ ok: false }));
    await assert.rejects(intercept({ url: sessionUrl, method: 'DELETE' }), /No se pudo obtener la sesión/);
});
