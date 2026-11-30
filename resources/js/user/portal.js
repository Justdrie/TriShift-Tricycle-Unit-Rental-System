/* Shared helpers */

const announce = (message) => {
    const status = document.querySelector('[data-user-status]');

    if (status) {
        status.textContent = message;
    }
};

/* Mobile sidebar */

function setupNavigation() {
    const openButton = document.querySelector('[data-open-navigation]');
    const sidebar = document.querySelector('#user-sidebar');
    const backdrop = document.querySelector('.ts-user-sidebar-backdrop');
    const mobile = window.matchMedia('(max-width: 767px)');

    if (!openButton || !sidebar || !backdrop) {
        return;
    }

    const close = (restoreFocus = true) => {
        document.body.classList.remove('is-navigation-open');
        openButton.setAttribute('aria-expanded', 'false');
        backdrop.hidden = true;
        sidebar.inert = mobile.matches;

        if (restoreFocus) {
            openButton.focus();
        }
    };

    openButton.addEventListener('click', () => {
        document.body.classList.add('is-navigation-open');
        openButton.setAttribute('aria-expanded', 'true');
        backdrop.hidden = false;
        sidebar.inert = false;
        sidebar.querySelector('[data-close-navigation]').focus();
    });

    document.querySelectorAll('[data-close-navigation]').forEach((button) => {
        button.addEventListener('click', () => close());
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && document.body.classList.contains('is-navigation-open')) {
            close();
        }

        if (event.key === 'Tab' && document.body.classList.contains('is-navigation-open')) {
            const controls = [...sidebar.querySelectorAll('a, button')].filter((control) => control.getClientRects().length);
            const first = controls[0];
            const last = controls.at(-1);

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });

    mobile.addEventListener('change', () => close(false));
    close(false);
}

/* Period filters use the reference's sample date in frontend preview routes. */

function matchesPeriod(date, period) {
    if (period === 'all') {
        return true;
    }

    const reference = new Date(`${document.body.dataset.previewDate}T12:00:00`);
    const value = new Date(`${date}T12:00:00`);
    const daysAgo = (reference - value) / 86400000;

    if (period === 'today') {
        return daysAgo === 0;
    }

    if (period === 'week') {
        return daysAgo >= 0 && daysAgo < 7;
    }

    return value.getMonth() === reference.getMonth() && value.getFullYear() === reference.getFullYear();
}

function setupFilters() {
    const rows = [...document.querySelectorAll('[data-payment-row]')];
    const search = document.querySelector('[data-payment-search]');
    const emptyPayments = document.querySelector('[data-payment-empty]');
    let period = 'all';

    const filterPayments = () => {
        const query = (search?.value ?? '').trim().toLowerCase();

        rows.forEach((row) => {
            row.hidden = !matchesPeriod(row.dataset.date, period) || !row.textContent.toLowerCase().includes(query);
        });

        if (emptyPayments) {
            emptyPayments.hidden = rows.some((row) => !row.hidden);
        }

        announce(`${rows.filter((row) => !row.hidden).length} payments shown.`);
    };

    search?.addEventListener('input', filterPayments);

    document.querySelectorAll('[data-period-filter]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            const selected = form.elements.period.value;

            if (form.dataset.filterTarget === 'assignments') {
                const card = document.querySelector('[data-assignment-card]');
                const empty = document.querySelector('[data-assignment-empty]');
                const visible = matchesPeriod(card.dataset.recordDate, selected);

                card.hidden = !visible;
                empty.hidden = visible;
                announce(visible ? 'Your assignment is shown.' : 'No assignment for this period.');
                return;
            }

            period = selected;
            filterPayments();
        });
    });
}

/* Download the currently visible sample payment records. */

function setupPaymentExport() {
    document.querySelector('[data-export-payments]')?.addEventListener('click', () => {
        const table = document.querySelector('[data-payment-table]');
        const rows = [table.tHead.rows[0], ...[...table.tBodies[0].rows].filter((row) => !row.hidden)];

        const escape = (value) => {
            let text = value.trim();

            if (/^[=+@-]/.test(text)) {
                text = `'${text}`;
            }

            return `"${text.replaceAll('"', '""')}"`;
        };

        const csv = '\uFEFF' + rows.map((row) => [...row.cells].map((cell) => escape(cell.textContent)).join(',')).join('\r\n');
        const file = new Blob([csv], { type: 'text/csv;charset=utf-8' });
        const url = URL.createObjectURL(file);
        const link = document.createElement('a');

        link.href = url;
        link.download = 'TriShift-sample-payments.csv';
        document.body.append(link);
        link.click();
        link.remove();
        setTimeout(() => URL.revokeObjectURL(url), 1000);
        announce('Sample payment records exported.');
    });
}

/* Native dialogs provide keyboard focus handling and Escape support. */

function setupDialogs() {
    document.querySelectorAll('[data-open-dialog]').forEach((button) => {
        button.addEventListener('click', () => {
            document.getElementById(button.dataset.openDialog)?.showModal();
        });
    });

    document.querySelectorAll('[data-close-dialog]').forEach((button) => {
        button.addEventListener('click', () => button.closest('dialog').close());
    });
}

/* Notification state stays in this page and is never presented as a database save. */

function setupNotifications() {
    const notifications = [...document.querySelectorAll('[data-notification]')];
    const tabs = [...document.querySelectorAll('[data-notification-filter]')];
    const markAll = document.querySelector('[data-mark-all-read]');
    const empty = document.querySelector('[data-notifications-empty]');
    let activeFilter = 'all';

    if (!notifications.length) {
        return;
    }

    const refresh = () => {
        notifications.forEach((notification) => {
            notification.hidden = activeFilter === 'unread' && !notification.classList.contains('is-unread');
        });

        empty.hidden = notifications.some((notification) => !notification.hidden);
        markAll.disabled = !notifications.some((notification) => notification.classList.contains('is-unread'));
    };

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            activeFilter = tab.dataset.notificationFilter;

            tabs.forEach((item) => {
                const selected = item === tab;
                item.classList.toggle('is-active', selected);
                item.setAttribute('aria-pressed', String(selected));
            });

            refresh();
        });
    });

    markAll.addEventListener('click', () => {
        notifications.forEach((notification) => notification.classList.remove('is-unread'));
        refresh();
        announce('All preview notifications marked as read for this page.');
    });

    notifications.forEach((notification) => {
        notification.addEventListener('click', () => {
            const dialog = document.querySelector('#notification-details');

            dialog.querySelector('[data-notification-dialog-title]').textContent = notification.dataset.notificationTitle;
            dialog.querySelector('[data-notification-dialog-message]').textContent = notification.dataset.notificationMessage;
            notification.classList.remove('is-unread');
            dialog.showModal();
            refresh();
        });
    });
}

/* Profile editing is a visible, temporary frontend preview. */

function setupProfile() {
    document.querySelector('[data-profile-form]')?.addEventListener('submit', (event) => {
        event.preventDefault();

        const form = event.currentTarget;
        const fullName = form.elements.fullName.value.trim();
        const contact = form.elements.contact.value.trim();

        if (!fullName) {
            form.elements.fullName.setCustomValidity('Enter your full name.');
            form.reportValidity();
            return;
        }

        document.querySelector('[data-driver-full-name]').textContent = fullName;
        document.querySelector('[data-driver-name]').textContent = fullName;
        document.querySelector('[data-driver-contact]').textContent = contact;

        const feedback = document.querySelector('[data-profile-feedback]');
        feedback.textContent = 'Preview updated for this page. Your changes have not been saved.';
        feedback.hidden = false;
        form.closest('dialog').close();
    });

    document.querySelector('#profile-full-name')?.addEventListener('input', (event) => {
        event.currentTarget.setCustomValidity('');
    });
}

/* Initialize only the controls present on the current screen. */

setupNavigation();
setupFilters();
setupPaymentExport();
setupDialogs();
setupNotifications();
setupProfile();
