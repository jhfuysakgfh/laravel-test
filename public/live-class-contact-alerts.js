const alertsPanel = document.querySelector('[data-contact-alerts]');

if (alertsPanel) {
    const list = alertsPanel.querySelector('[data-alert-list]');
    const status = alertsPanel.querySelector('[data-alert-status]');
    let latestId = null;

    async function refreshContactAlerts() {
        try {
            const response = await fetch(alertsPanel.dataset.contactAlerts, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('Unable to load alerts');

            const { alerts } = await response.json();
            const newest = alerts[0];
            if ((newest?.id ?? 0) !== latestId) {
                list.replaceChildren(...alerts.map(alert => {
                    const item = document.createElement('li');
                    item.textContent = `${alert.topic} (${alert.teacher}) — Possible ${alert.category}.`;
                    return item;
                }));
                latestId = newest?.id ?? 0;
            }

            const message = newest ? `Latest alert for ${newest.topic}: possible ${newest.category}.`
                : 'No alerts received. Classes are checked only while a caption feed is connected.';
            if (status.textContent !== message) status.textContent = message;
        } catch {
            status.textContent = 'Unable to refresh contact-sharing alerts.';
        } finally {
            window.setTimeout(refreshContactAlerts, 5000);
        }
    }

    refreshContactAlerts();
}
