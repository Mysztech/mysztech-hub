const root = document.querySelector('[data-order-tracking]');

if (root) {
    const statusUrl = root.dataset.statusUrl;
    const refreshButton = root.querySelector('[data-tracking-refresh]');
    const copyButton = root.querySelector('[data-tracking-copy]');
    const statusElement = root.querySelector('[data-tracking-status]');
    const messageElement = root.querySelector('[data-tracking-message]');
    const paymentStatusElement = root.querySelector('[data-tracking-payment-status]');
    const timelineElement = root.querySelector('[data-tracking-timeline]');
    const refreshStatusElement = root.querySelector('[data-tracking-refresh-status]');

    let isTerminal = root.dataset.terminal === 'true';
    let requestInFlight = false;
    let failureCount = 0;
    let timer;

    const formatDate = (value) => new Intl.DateTimeFormat(undefined, {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
    }).format(new Date(value));

    const setRefreshMessage = (message) => {
        refreshStatusElement.textContent = message;
    };

    const renderTimeline = (timeline) => {
        timelineElement.replaceChildren();

        timeline.forEach((event) => {
            const item = document.createElement('li');
            item.className = 'timeline-item';

            const label = document.createElement('strong');
            label.textContent = event.label;
            item.append(label);

            if (event.occurred_at) {
                const time = document.createElement('time');
                time.dateTime = event.occurred_at;
                time.textContent = formatDate(event.occurred_at);
                item.append(time);
            }

            timelineElement.append(item);
        });
    };

    const applyOrder = (order) => {
        statusElement.textContent = order.status_label;
        messageElement.textContent = order.status_message;
        paymentStatusElement.textContent = order.payment_status_label;
        renderTimeline(order.timeline);
        isTerminal = order.is_terminal;
        root.dataset.terminal = String(isTerminal);

        if (order.updated_at) {
            setRefreshMessage(`Last updated ${formatDate(order.updated_at)}.`);
        }
    };

    const scheduleRefresh = (delay = 15000) => {
        window.clearTimeout(timer);

        if (!isTerminal && !document.hidden) {
            timer = window.setTimeout(refresh, delay);
        }
    };

    const refresh = async () => {
        if (requestInFlight || isTerminal || document.hidden) {
            return;
        }

        requestInFlight = true;
        setRefreshMessage('Checking for updates…');

        try {
            const response = await fetch(statusUrl, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
                credentials: 'same-origin',
            });

            if (!response.ok) {
                throw new Error(`Status request failed with ${response.status}`);
            }

            const { data } = await response.json();
            applyOrder(data);
            failureCount = 0;
        } catch (error) {
            failureCount += 1;
            setRefreshMessage('Unable to refresh right now. Your last known status is still shown.');
        } finally {
            requestInFlight = false;
            scheduleRefresh(Math.min(60000, 15000 * (2 ** failureCount)));
        }
    };

    refreshButton.addEventListener('click', refresh);

    copyButton.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(window.location.href);
            setRefreshMessage('Tracking link copied.');
        } catch (error) {
            setRefreshMessage('Copy the tracking link from your browser address bar.');
        }
    });

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            window.clearTimeout(timer);
            return;
        }

        refresh();
    });

    scheduleRefresh();
}
