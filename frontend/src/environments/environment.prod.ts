// Production: nginx in the frontend container reverse-proxies /api to the PHP backend,
// so the browser never needs (or sees) any internal Docker service name.
export const environment = {
  production: true,
  apiBaseUrl: '/api',
};
