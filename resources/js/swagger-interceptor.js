export function createSwaggerInterceptor(origin, sessionUrl, fetchSession = fetch) {
    return async (request) => {
        const target = new URL(request.url, origin);
        if (target.origin !== origin) {
            throw new Error('Esta documentación solo permite peticiones al mismo origen.');
        }

        request.credentials = 'same-origin';
        request.headers = request.headers || {};
        request.headers.Accept = 'application/json';
        if (!['GET', 'HEAD', 'OPTIONS'].includes((request.method ?? 'GET').toUpperCase())) {
            const response = await fetchSession(sessionUrl, {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
                cache: 'no-store',
            });
            if (!response.ok) {
                throw new Error('No se pudo obtener la sesión. Recarga o espera antes de reintentar.');
            }
            const session = await response.json();
            request.headers['X-CSRF-TOKEN'] = session.csrf_token;
        }
        return request;
    };
}
