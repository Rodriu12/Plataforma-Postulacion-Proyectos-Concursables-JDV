<meta name="referrer" content="no-referrer">
<script>
    (() => {
        const storageKey = 'vecindar-tab-id';
        const channelName = 'vecindar-tab-session';
        const validTabId = /^[A-Za-z0-9_-]{16,128}$/;

        const createTabId = () => {
            if (window.crypto?.randomUUID) {
                return window.crypto.randomUUID().replaceAll('-', '');
            }

            return `${Date.now().toString(36)}${Math.random().toString(36).slice(2)}${Math.random().toString(36).slice(2)}`;
        };

        let tabId = sessionStorage.getItem(storageKey);

        if (! tabId || ! validTabId.test(tabId)) {
            tabId = createTabId();
            sessionStorage.setItem(storageKey, tabId);
        }

        let tabToken = null;
        let tabTokenPromise = null;

        const updateTabTokenInUrl = () => {
            if (! tabToken) {
                return;
            }

            const url = new URL(window.location.href);
            url.searchParams.delete('tab_id');
            url.searchParams.set('tab_token', tabToken);
            window.history.replaceState(window.history.state, '', url);
        };

        const ensureTabToken = async () => {
            if (tabToken) {
                return tabToken;
            }

            if (! tabTokenPromise) {
                tabTokenPromise = originalFetch('/tab-session/token', {
                    method: 'POST',
                    headers: {
                        'X-Tab-ID': tabId,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                }).then(async (response) => {
                    if (! response.ok) {
                        throw new Error('No se pudo crear el token de pestaña.');
                    }

                    const data = await response.json();
                    tabToken = data.token;
                    updateTabTokenInUrl();

                    return tabToken;
                });
            }

            return tabTokenPromise;
        };

        const appendTabToken = (url) => {
            const target = new URL(url, window.location.href);

            if (target.origin !== window.location.origin || ! tabToken) {
                return target;
            }

            target.searchParams.delete('tab_id');
            target.searchParams.set('tab_token', tabToken);

            return target;
        };

        const originalFetch = window.fetch.bind(window);

        ensureTabToken().catch(() => {
            tabTokenPromise = null;
        });

        if ('BroadcastChannel' in window) {
            const channel = new BroadcastChannel(channelName);

            channel.addEventListener('message', (event) => {
                if (event.data?.type === 'probe' && event.data.id === tabId) {
                    channel.postMessage({ type: 'taken', id: tabId });
                }

                if (event.data?.type === 'taken' && event.data.id === tabId) {
                    tabId = createTabId();
                    sessionStorage.setItem(storageKey, tabId);
                    tabToken = null;
                    tabTokenPromise = null;
                    ensureTabToken();
                    channel.postMessage({ type: 'probe', id: tabId });
                    window.location.reload();
                }
            });

            channel.postMessage({ type: 'probe', id: tabId });
        }

        window.fetch = async (input, init = {}) => {
            await ensureTabToken();
            const inputUrl = input instanceof Request ? input.url : input;
            const target = appendTabToken(inputUrl);
            const headers = new Headers(
                input instanceof Request ? input.headers : init.headers,
            );
            headers.set('X-Tab-ID', tabId);

            if (input instanceof Request) {
                const request = new Request(input, { ...init, headers });
                return originalFetch(request);
            }

            return originalFetch(target.toString(), { ...init, headers });
        };

        const originalOpen = XMLHttpRequest.prototype.open;
        const originalSend = XMLHttpRequest.prototype.send;

        XMLHttpRequest.prototype.open = function (method, url, ...rest) {
            this._tabUrl = url;
            this._tabMethod = method;
            this._tabRest = rest;
        };

        XMLHttpRequest.prototype.send = async function (body) {
            await ensureTabToken();
            originalOpen.call(
                this,
                this._tabMethod,
                appendTabToken(this._tabUrl).toString(),
                ...this._tabRest,
            );
            this.setRequestHeader('X-Tab-ID', tabId);
            originalSend.call(this, body);
        };

        document.addEventListener('click', async (event) => {
            const link = event.target.closest('a[href]');

            if (! link || link.origin !== window.location.origin) {
                return;
            }

            event.preventDefault();
            await ensureTabToken();
            window.location.assign(appendTabToken(link.href).toString());
        });
    })();
</script>
