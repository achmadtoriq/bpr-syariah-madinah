/* Live server-side inbox search, shared by typing, pagination and sync refreshes. */
function inboxLiveSearch(initialQuery, endpoint) {
    return {
        searchTerm: initialQuery,
        searching: false,
        searchError: '',
        searchSummary: 'Ketik untuk mencari email secara otomatis.',
        searchTimer: null,
        searchRequest: null,
        searchVersion: 0,

        queueSearch() {
            clearTimeout(this.searchTimer);
            this.searchVersion++;
            this.searchRequest?.abort();
            this.searching = true;
            this.searchError = '';
            this.searchTimer = setTimeout(() => this.searchInbox(), 350);
        },

        async searchInbox(pageUrl = null) {
            clearTimeout(this.searchTimer);
            this.searchRequest?.abort();
            const version = ++this.searchVersion;
            const controller = new AbortController();
            this.searchRequest = controller;
            this.searching = true;
            this.searchError = '';
            const url = new URL(pageUrl || endpoint, window.location.origin);
            // A new keyword always starts at the first page of all matching records.
            if (!pageUrl) {
                for (const key of [...url.searchParams.keys()]) {
                    if (key === 'page' || key.startsWith('page_')) url.searchParams.delete(key);
                }
            }
            const query = this.searchTerm.trim();
            if (query !== '') url.searchParams.set('q', query);
            else url.searchParams.delete('q');
            try {
                const response = await fetch(url.toString(), {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    credentials: 'same-origin',
                    signal: controller.signal,
                });
                if (version !== this.searchVersion) return;
                if (response.status === 401 || (response.redirected && new URL(response.url).pathname === '/login')) {
                    window.location.assign('/login');
                    return;
                }
                if (!response.ok) throw new Error('Search failed');
                const data = await response.json();
                if (version !== this.searchVersion) return;
                if (typeof data.html !== 'string' || !Array.isArray(data.ids) || !Number.isFinite(data.total)) {
                    throw new Error('Invalid search response');
                }
                this.$refs.inboxResults.innerHTML = data.html;
                this.allIds = data.ids;
                this.selectedEmails = [];
                this.searchSummary = `${data.total.toLocaleString('id-ID')} email${query ? ' cocok dengan pencarian' : ' tersedia'}.`;
                window.history.replaceState(null, '', url.pathname + url.search);
            } catch (error) {
                if (error.name !== 'AbortError' && version === this.searchVersion) {
                    this.searchError = 'Pencarian belum berhasil. Tekan Enter untuk mencoba lagi.';
                }
            } finally {
                if (version === this.searchVersion) {
                    this.searching = false;
                    this.searchRequest = null;
                }
            }
        },

        resetSearch() {
            this.searchTerm = '';
            this.$refs.searchInput?.focus();
            return this.searchInbox();
        },

        handleSearchPagination(event) {
            const link = event.target.closest('[data-inbox-pagination] a');
            if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            return this.searchInbox(link.href);
        },

        disposeSearch() {
            clearTimeout(this.searchTimer);
            this.searchVersion++;
            this.searchRequest?.abort();
        },
    };
}
