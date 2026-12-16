(() => {
  const defaultBase = location.hostname === 'localhost' || location.hostname === '127.0.0.1'
    ? `${location.protocol}//${location.hostname}:8000`
    : location.origin;
  const base = (window.DIRAN_API_BASE || defaultBase).replace(/\/+$/, '');

  window.DiranAdminAPI = {
    request(path, options = {}) {
      return fetch(new URL(path, base), {
        ...options,
        credentials: 'include',
        headers: {
          Accept: 'application/json',
          ...(options.headers || {})
        }
      });
    }
  };
})();
