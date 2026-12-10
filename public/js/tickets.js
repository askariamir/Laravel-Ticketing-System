(() => {
    const root = document.querySelector('#ticket-app');
    const startup = document.querySelector('#ticket-startup');
    if (!window.Vue) {
        startup.textContent = 'Could not load the ticket interface. Check your connection and reload.';
        return;
    }
    startup.remove();
    const api = root.dataset.api;

    async function request(url, body) {
        const headers = {Accept: 'application/json'};
        if (body) {
            headers['Content-Type'] = 'application/json';
            headers['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]').content;
        }
        const response = await fetch(url, {
            method: body ? 'POST' : 'GET', headers, credentials: 'same-origin',
            body: body ? JSON.stringify(body) : undefined
        });
        if (!response.ok) {
            const payload = await response.json().catch(() => ({}));
            throw new Error(Object.values(payload.errors || {}).flat().join(' ') || payload.message || 'Request failed (' + response.status + ').');
        }
        return response.json();
    }

    Vue.createApp({
        data: () => ({id: root.dataset.id, status: '', items: [], selected: [], page: 1, pages: 1,
            busy: false, loading: false, error: '', notice: ''}),
        mounted() { this.load(1); },
        methods: {
            date(value) { return new Date(value).toLocaleString(); },
            label(value) { return value.replaceAll('_', ' '); },
            async load(page) {
                this.loading = true;
                this.error = '';
                this.selected = [];
                try {
                    const result = await request(this.id ? api + '/' + this.id : api + '?' + new URLSearchParams({page, status: this.status}));
                    if (!this.id && page > result.meta.last_page) {
                        await this.load(result.meta.last_page);
                        return;
                    }
                    this.items = this.id ? [result.data] : result.data;
                    this.page = result.meta?.current_page || 1;
                    this.pages = result.meta?.last_page || 1;
                } catch (error) {
                    this.items = [];
                    this.error = error.message;
                } finally { this.loading = false; }
            },
            async review(operation, item) {
                if (this.busy || this.loading) return;
                const bulk = operation === 'bulk-approve';
                const target = bulk ? this.selected.length + ' selected tickets' : 'ticket #' + item.id;
                const reason = window.prompt('Enter your reason to ' + (operation === 'reject' ? 'reject ' : 'approve ') + target + ':');
                if (reason === null) return;
                this.error = this.notice = '';
                if (!reason.trim() || reason.trim().length > 2000) {
                    this.error = 'Enter a reason between 1 and 2,000 characters.';
                    return;
                }
                if (operation !== 'reject' && !window.confirm('Approve ' + target + '?')) return;
                this.busy = true;
                try {
                    const body = {reason: reason.trim()};
                    if (bulk) body.ticket_ids = this.selected;
                    await request(bulk ? api + '/bulk-approve' : api + '/' + item.id + '/' + operation, body);
                    this.notice = (operation === 'reject' ? 'Rejection' : 'Approval') + ' recorded for ' + target + '.';
                    await this.load(this.page);
                } catch (error) {
                    this.error = error.message;
                } finally { this.busy = false; }
            }
        }
    }).mount(root);
})();
