import SwaggerUI from 'swagger-ui-dist/swagger-ui-bundle.js';
import 'swagger-ui-dist/swagger-ui.css';
import { createSwaggerInterceptor } from './swagger-interceptor.js';

const container = document.getElementById('swagger-ui');

if (container) {
    SwaggerUI({
        dom_id: '#swagger-ui',
        url: container.dataset.specUrl,
        validatorUrl: null,
        queryConfigEnabled: false,
        persistAuthorization: false,
        withCredentials: true,
        supportedSubmitMethods: ['get', 'post', 'delete'],
        requestInterceptor: createSwaggerInterceptor(window.location.origin, container.dataset.sessionUrl),
    });
}
