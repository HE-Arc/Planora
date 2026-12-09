// Keep native GET navigation as a fallback and refresh only the search results.
(() => {
    const picker = document.querySelector('[data-home-tag-picker]');
    if (!picker) return;
    const form = picker.closest('form');
    const eventSearch = form.querySelector('#home-search');
    const results = document.querySelector('[data-home-results]');
    const activeFilters = document.querySelector('[data-home-active-filters]');
    const status = document.querySelector('[data-home-search-status]');
    const error = document.querySelector('[data-home-search-error]');
    // Short-lived, page-local cache: never persist search results between visits.
    const searchCache = new Map();
    const cacheLifetime = 30_000;
    const cacheLimit = 20;
    let timer;
    let pendingRequest;
    let revision = 0;
    let resultCount = results.querySelector('#home-count').textContent;
    const toggle = picker.querySelector('summary');
    const search = picker.querySelector('#home-tag-search');
    const choices = [...picker.querySelectorAll('[data-home-tag-option]')].map(row => ({
        row,
        input: row.querySelector('input'),
        name: row.querySelector('[data-home-tag-name]').textContent.trim(),
    }));
    const badge = picker.querySelector('[data-home-tag-count]');
    const chips = picker.querySelector('[data-home-tag-chips]');
    const clear = picker.querySelector('[data-home-tag-clear]');
    const closeButton = picker.querySelector('[data-home-tag-close]');
    const normalize = text => text.trim().replace(/\s+/gu, ' ').toLowerCase().normalize('NFD').replace(/\p{M}/gu, '');

    function filterChoices() {
        const query = normalize(search.value);
        let visible = 0;
        choices.forEach(choice => {
            choice.row.hidden = !normalize(choice.name).includes(query);
            if (!choice.row.hidden) visible++;
        });
        const selected = choices.filter(choice => choice.input.checked).length;
        picker.querySelector('[data-home-tag-empty]').hidden = !choices.length || visible > 0;
        picker.querySelector('[data-home-tag-status]').textContent = `${visible} tag${visible === 1 ? '' : 's'} disponible${visible === 1 ? '' : 's'} · ${selected} sélectionné${selected === 1 ? '' : 's'}`;
    }

    function updateSelection() {
        const selected = choices.filter(choice => choice.input.checked);
        badge.textContent = selected.length;
        badge.hidden = selected.length === 0;
        badge.setAttribute('aria-label', `${selected.length} tag${selected.length === 1 ? '' : 's'} sélectionné${selected.length === 1 ? '' : 's'}`);
        picker.querySelector('[data-home-tag-selection]').hidden = selected.length === 0;
        clear.disabled = selected.length === 0;
        chips.replaceChildren();
        selected.forEach((choice, index) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'home-tag-chip';
            button.setAttribute('aria-label', `Retirer ${choice.name} de la sélection`);
            const name = document.createElement('span');
            name.textContent = choice.name;
            const cross = document.createElement('span');
            cross.textContent = '×';
            cross.setAttribute('aria-hidden', 'true');
            button.append(name, cross);
            button.addEventListener('click', () => {
                choice.input.checked = false;
                updateSelection();
                (chips.children[Math.min(index, chips.children.length - 1)] || search).focus();
                queueSearch();
            });
            chips.append(button);
        });
        filterChoices();
    }

    function closePicker(restoreFocus = false) {
        picker.open = false;
        if (restoreFocus) toggle.focus();
    }

    function searchUrl() {
        const url = new URL(form.action);
        const query = eventSearch.value.trim();
        if (query) url.searchParams.set('q', query);
        choices.filter(choice => choice.input.checked).forEach(choice => url.searchParams.append('tags[]', choice.input.value));
        const mode = form.querySelector('[name="tag_match"]:checked').value;
        if (url.searchParams.has('tags[]') || mode !== 'all') url.searchParams.set('tag_match', mode);
        return url;
    }

    function restoreFilters(url) {
        eventSearch.value = url.searchParams.get('q') || '';
        const selected = new Set([...url.searchParams].filter(([key]) => /^tags\[\d*\]$/.test(key)).map(([, value]) => value));
        choices.forEach(choice => { choice.input.checked = selected.has(choice.input.value); });
        const mode = url.searchParams.get('tag_match') || 'all';
        form.querySelectorAll('[name="tag_match"]').forEach(input => { input.checked = input.value === mode; });
        updateSelection();
    }

    function cachedResults(url) {
        const entry = searchCache.get(url.href);
        if (!entry) return null;
        if (entry.expiresAt <= Date.now()) {
            searchCache.delete(url.href);
            return null;
        }
        // Keep recent searches without extending the freshness of their data.
        searchCache.delete(url.href);
        searchCache.set(url.href, entry);
        return entry.content;
    }

    function rememberResults(url, content) {
        const now = Date.now();
        for (const [key, entry] of searchCache) {
            if (entry.expiresAt <= now) searchCache.delete(key);
        }
        searchCache.delete(url.href);
        searchCache.set(url.href, { content, expiresAt: now + cacheLifetime });
        if (searchCache.size > cacheLimit) searchCache.delete(searchCache.keys().next().value);
    }

    function queueSearch(delay = 0, url = searchUrl(), saveHistory = true, forceRefresh = false) {
        // Invalidate immediately, including while the next text search is debouncing.
        const currentRevision = ++revision;
        clearTimeout(timer);
        pendingRequest?.abort();
        error.hidden = true;
        results.setAttribute('aria-busy', 'true');
        results.querySelector('#home-count').textContent = 'Recherche…';
        status.textContent = 'Recherche en cours…';
        timer = setTimeout(() => refreshResults(url, saveHistory, currentRevision, forceRefresh), delay);
    }

    async function refreshResults(url, saveHistory, currentRevision, forceRefresh) {
        const request = new AbortController();
        pendingRequest = request;
        try {
            let content = forceRefresh ? null : cachedResults(url);
            if (!content) {
                const response = await fetch(url, {
                    signal: request.signal,
                    headers: { Accept: 'text/html' },
                    cache: 'no-store',
                });
                if (!response.ok) throw new Error('Impossible d’actualiser la recherche. Les derniers résultats restent affichés.');
                const nextPage = new DOMParser().parseFromString(await response.text(), 'text/html');
                if (currentRevision !== revision) return;
                const validation = nextPage.querySelector('[data-home-validation-errors]');
                if (validation) throw new Error(`${validation.textContent.trim()} Les derniers résultats restent affichés.`);
                const nextResults = nextPage.querySelector('[data-home-results]');
                const nextFilters = nextPage.querySelector('[data-home-active-filters]');
                if (response.redirected || !nextResults || !nextFilters) {
                    throw new Error('Impossible d’actualiser la recherche. Les derniers résultats restent affichés.');
                }
                content = { results: nextResults.innerHTML, filters: nextFilters.innerHTML };
                rememberResults(url, content);
            }
            if (currentRevision !== revision) return;
            // Preserve the picker, its scroll position and the currently focused control.
            const filterHadFocus = activeFilters.contains(window.document.activeElement);
            const focusedTag = window.document.activeElement?.dataset.homeRemoveTag;
            if (saveHistory && url.href !== window.location.href) history.pushState(null, '', url);
            results.innerHTML = content.results;
            activeFilters.innerHTML = content.filters;
            resultCount = results.querySelector('#home-count').textContent;
            status.textContent = resultCount;
            window.document.querySelector('[data-home-validation-errors]')?.remove();
            if (filterHadFocus) {
                const nextFocus = [...activeFilters.querySelectorAll('[data-home-remove-tag]')].find(link => link.dataset.homeRemoveTag === focusedTag);
                (nextFocus || activeFilters.querySelector('a') || eventSearch).focus({ preventScroll: true });
            }
        } catch (failure) {
            if (currentRevision !== revision || failure.name === 'AbortError') return;
            results.querySelector('#home-count').textContent = resultCount;
            const message = failure instanceof TypeError
                ? 'Connexion interrompue. Les derniers résultats restent affichés. Vous pouvez réessayer.'
                : failure.message;
            error.querySelector('[data-home-search-error-message]').textContent = message;
            error.hidden = false;
            status.textContent = message;
        } finally {
            if (currentRevision === revision) results.setAttribute('aria-busy', 'false');
        }
    }

    picker.querySelector('[data-home-tag-search-field]').hidden = choices.length === 0;
    clear.hidden = false;
    closeButton.hidden = false;
    search.addEventListener('input', filterChoices);
    search.addEventListener('keydown', event => {
        // Searching the choices must not accidentally submit the event search.
        if (event.key === 'Enter') event.preventDefault();
    });
    choices.forEach(choice => choice.input.addEventListener('change', () => {
        updateSelection();
        queueSearch();
    }));
    clear.addEventListener('click', () => {
        choices.forEach(choice => { choice.input.checked = false; });
        updateSelection();
        search.focus();
        queueSearch();
    });
    closeButton.addEventListener('click', () => closePicker(true));
    picker.addEventListener('toggle', () => {
        if (picker.open && document.activeElement === toggle && choices.length) search.focus();
    });
    picker.addEventListener('keydown', event => {
        if (event.key === 'Escape' && picker.open) {
            event.preventDefault();
            closePicker(true);
        }
    });
    picker.addEventListener('focusout', event => {
        if (event.relatedTarget && !picker.contains(event.relatedTarget)) closePicker();
    });
    document.addEventListener('pointerdown', event => {
        if (!picker.contains(event.target)) closePicker();
    });
    eventSearch.addEventListener('input', () => queueSearch(300));
    form.querySelectorAll('[name="tag_match"]').forEach(input => input.addEventListener('change', () => queueSearch()));
    form.addEventListener('submit', event => {
        event.preventDefault();
        queueSearch();
    });
    activeFilters.addEventListener('click', event => {
        const link = event.target.closest('[data-home-remove-tag], [data-home-reset]');
        if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        if (link.hasAttribute('data-home-reset')) {
            restoreFilters(new URL(form.action));
        } else {
            const choice = choices.find(choice => choice.input.value === link.dataset.homeRemoveTag);
            if (choice) choice.input.checked = false;
            updateSelection();
        }
        queueSearch();
    });
    window.addEventListener('popstate', () => {
        const url = new URL(window.location.href);
        restoreFilters(url);
        queueSearch(0, url, false);
    });
    document.querySelector('[data-home-search-retry]').addEventListener('click', () => {
        eventSearch.focus({ preventScroll: true });
        queueSearch(0, searchUrl(), true, true);
    });
    form.querySelectorAll('[data-home-submit]').forEach(button => { button.hidden = true; });
    const done = picker.querySelector('[data-home-tag-done]');
    done.hidden = false;
    done.addEventListener('click', () => closePicker(true));
    updateSelection();
    if (!document.querySelector('[data-home-validation-errors]')) {
        rememberResults(searchUrl(), { results: results.innerHTML, filters: activeFilters.innerHTML });
    }
})();
