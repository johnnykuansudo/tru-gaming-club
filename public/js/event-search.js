// Live event search for events.php.
// As you type, fetch() asks event_search.php for matching events and the table is
// redrawn without reloading the page.
//
// Fast typing: requests wait until typing pauses (DELAY_MS), a new search cancels the
// previous request (AbortController), and every response is checked against the newest
// request number, so an old, slow response can never replace newer results.
(function () {
    'use strict';

    const form = document.getElementById('event-search-form');
    const input = document.getElementById('event-search');
    const status = document.getElementById('event-search-status');
    const results = document.getElementById('event-results');
    const rows = document.getElementById('event-rows');
    if (!form || !input || !status || !results || !rows) {
        return;
    }

    const DELAY_MS = 250;
    let timer = null;
    let controller = null;
    let latestRequest = 0;

    input.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(search, DELAY_MS);
    });

    // Pressing Enter or the Search button searches right away instead of reloading the page.
    form.addEventListener('submit', function (event) {
        event.preventDefault();
        search();
    });

    async function search() {
        clearTimeout(timer);
        const query = input.value.trim();
        const requestNumber = ++latestRequest;

        if (controller) {
            controller.abort();
        }
        controller = new AbortController();

        showStatus('Searching…', 'text-muted');
        rememberQueryInAddressBar(query);

        try {
            const response = await fetch('event_search.php?q=' + encodeURIComponent(query), {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            });
            const data = await response.json().catch(function () { return {}; });

            if (requestNumber !== latestRequest) {
                return; // A newer search has started; ignore this response.
            }
            if (!response.ok || !Array.isArray(data.events)) {
                showError(data.error || 'Search failed. Please try again.', response.status === 401);
                return;
            }
            showResults(data);
        } catch (error) {
            if (error.name === 'AbortError' || requestNumber !== latestRequest) {
                return; // Cancelled because a newer search started.
            }
            showError('Search failed. Check your connection and try again.', false);
        }
    }

    function showResults(data) {
        rows.replaceChildren(...data.events.map(function (event) {
            return buildRow(event, data.can_manage);
        }));
        results.hidden = data.events.length === 0;
        showStatus(data.message, 'text-muted');
    }

    // On an error, hide the table: its rows belong to an older search.
    function showError(message, needsLogin) {
        results.hidden = true;
        rows.replaceChildren();
        showStatus(message, 'text-danger');
        if (needsLogin) {
            status.append(' ', link('login.php', 'Log in', 'alert-link'));
        }
    }

    function showStatus(text, className) {
        status.className = className;
        status.textContent = text;
    }

    // Keeps ?q=... in the address bar, so reloading or sharing the page keeps the search.
    function rememberQueryInAddressBar(query) {
        const url = new URL(window.location.href);
        if (query === '') {
            url.searchParams.delete('q');
        } else {
            url.searchParams.set('q', query);
        }
        history.replaceState(null, '', url);
    }

    // Builds the same row markup as events.php. textContent is used for all event data,
    // so names like "<script>" are shown as text, never run.
    function buildRow(event, canManage) {
        const id = encodeURIComponent(event.event_id);
        const row = document.createElement('tr');

        const nameCell = cell(event.event_name);
        if (event.is_past) {
            nameCell.append(' ', element('span', 'badge bg-secondary', 'Past'));
        }

        const actions = cell('', 'text-end text-nowrap');
        actions.append(link('event_view.php?id=' + id, 'View', 'btn btn-sm btn-outline-primary'));
        if (canManage) {
            actions.append(' ', link('event_edit.php?id=' + id, 'Edit', 'btn btn-sm btn-outline-secondary'));
            actions.append(' ', link('event_delete.php?id=' + id, 'Delete', 'btn btn-sm btn-outline-danger'));
        }

        row.append(
            nameCell,
            cell(event.game_title),
            cell(event.date, 'text-nowrap'),
            cell(event.location),
            cell(event.registered + ' / ' + event.max_players),
            actions
        );
        return row;
    }

    function element(tag, className, text) {
        const el = document.createElement(tag);
        if (className) {
            el.className = className;
        }
        el.textContent = text;
        return el;
    }

    function cell(text, className) {
        return element('td', className, text);
    }

    function link(href, text, className) {
        const a = element('a', className, text);
        a.href = href;
        return a;
    }
})();
