import { Modal, Offcanvas, Toast } from 'bootstrap';

// Isolated, illustrative records. No requests, localStorage, or database writes.
const assignments = [];
const payments = [];
const services = [];
const normalize = (value) => String(value).trim().toLowerCase();

export function assignmentError({ unit, driver, start, end }) {
    if (!unit || !driver || !start || !end) return 'Choose a unit, driver, and both operating times.';
    if (!Number.isFinite(Date.parse(start)) || !Number.isFinite(Date.parse(end)) || start >= end) return 'End time must be after start time.';
    const conflict = assignments.find((row) => (row.unit === unit || row.driver === driver) && start < row.end && end > row.start);
    return conflict ? `Schedule conflict: ${conflict.driver} / Unit ${conflict.unit} operates ${conflict.start.replace('T', ' ')} to ${conflict.end.replace('T', ' ')}.` : '';
}

// RFC-style quoted fields, embedded newlines, CRLF, escaped quotes, and UTF-8 BOM.
export function parseCsv(text) {
    const rows = [];
    let row = [], field = '', quoted = false, closed = false;
    const source = text.replace(/^\uFEFF/, '');
    for (let i = 0; i < source.length; i++) {
        const char = source[i];
        if (quoted) {
            if (char === '"' && source[i + 1] === '"') { field += '"'; i++; }
            else if (char === '"') { quoted = false; closed = true; }
            else field += char;
        } else if (char === '"') {
            if (field || closed) throw new Error('Unexpected quote in an unquoted field.');
            quoted = true;
        } else if (char === ',' || char === '\n' || char === '\r') {
            row.push(field); field = ''; closed = false;
            if (char !== ',') {
                if (row.some((cell) => cell.trim())) rows.push(row);
                row = [];
                if (char === '\r' && source[i + 1] === '\n') i++;
            }
        } else {
            if (closed) throw new Error('Unexpected character after a closing quote.');
            field += char;
        }
    }
    if (quoted) throw new Error('Unclosed quoted field.');
    row.push(field);
    if (row.some((cell) => cell.trim())) rows.push(row);
    return rows;
}

export function validateCsv(rows, type) {
    if (rows.length < 2) throw new Error('The CSV must contain a header and at least one record.');
    if (rows.length > 1001) throw new Error('Use a file with no more than 1,000 records.');
    const headers = rows[0].map(normalize);
    const required = type === 'drivers' ? ['name', 'contact', 'type'] : ['unit', 'plate', 'model', 'rate', 'status'];
    if (new Set(headers).size !== headers.length) throw new Error('Duplicate column headings are not allowed.');
    if (required.some((key) => !headers.includes(key))) throw new Error(`Required columns: ${required.join(', ')}.`);
    const existingNames = [];
    const seen = new Set(existingNames);
    const plates = new Set();
    return rows.slice(1).map((cells, index) => {
        const record = Object.fromEntries(headers.map((key, position) => [key, (cells[position] ?? '').trim()]));
        const label = record.name || record.unit || '(Missing name / unit)';
        const key = normalize(label);
        const reasons = [];
        if (cells.length !== headers.length) reasons.push('Column count does not match the header');
        if (required.some((column) => !record[column])) reasons.push('Missing required value');
        if (Object.values(record).some((value) => value.length > 250)) reasons.push('Value exceeds 250 characters');
        if (seen.has(key)) reasons.push(type === 'drivers' ? 'Duplicate name' : 'Duplicate unit');
        if (type === 'drivers') {
            if (!['regular', 'substitute'].includes(normalize(record.type))) reasons.push('Type must be Regular or Substitute');
            if (!/^[+()\d\s-]{7,20}$/.test(record.contact)) reasons.push('Invalid contact number');
        } else {
            if (plates.has(normalize(record.plate))) reasons.push('Duplicate plate');
            if (!/^\d+(\.\d{1,2})?$/.test(record.rate) || Number(record.rate) <= 0 || Number(record.rate) > 999999.99) reasons.push('Rate must be a positive amount up to 999999.99 with at most two decimals');
            if (!['available', 'maintenance'].includes(normalize(record.status))) reasons.push('Status must be Available or Maintenance');
        }
        if (!reasons.length) { seen.add(key); if (type === 'tricycles') plates.add(normalize(record.plate)); }
        return { row: index + 2, label, valid: !reasons.length, reason: reasons.join('; ') || 'Ready for preview' };
    });
}

export function csvText(rows) {
    // Prevent formula execution when opening exported text in spreadsheet apps.
    const escape = (value) => {
        let cell = String(value ?? '');
        if (/^[\s]*[=+@-]/.test(cell) || /^[\t\r\n]/.test(cell)) cell = `'${cell}`;
        return `"${cell.replaceAll('"', '""')}"`;
    };
    return '\uFEFF' + rows.map((row) => row.map(escape).join(',')).join('\r\n');
}

function initializeAdmin() {
    const $ = (selector, root = document) => root.querySelector(selector);
    const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
    const value = (id) => document.getElementById(id).value.trim();
    const money = (amount) => new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP', maximumFractionDigits: 2 }).format(amount);
    // Reopen Add Driver modal when Laravel validation fails
const driverValidationFailed = document.querySelector(
    '#driver-validation-failed'
);

$$('[data-password-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const input = button.parentElement.querySelector(
            '[data-password-input]'
        );

        if (!input) return;

        const isPassword = input.type === 'password';

        input.type = isPassword ? 'text' : 'password';
        button.textContent = isPassword ? 'Hide' : 'Show';
    });
});


const editDriverId = document.querySelector(
    '[data-edit-driver-error]'
)?.dataset.editDriverError;

const addDriverFailed = document.querySelector(
    '#driver-validation-failed'
);

const addTricycleFailed = document.querySelector(
    '#add-tricycle-validation-failed'
);

const tricycleFailed = document.querySelector(
    '#tricycle-validation-failed'
);

// Reopen the correct Edit Driver modal.
if (editDriverId) {
    const editModal = document.querySelector(
        '#edit-driver-' + editDriverId
    );

    if (editModal) {
        Modal.getOrCreateInstance(editModal).show();
    }
}

// Reopen Add Tricycle when Add Tricycle validation fails.
else if (addTricycleFailed) {
    const addUnitModal = document.getElementById('unit-dialog');

    if (addUnitModal) {
        Modal.getOrCreateInstance(addUnitModal).show();
    }
}

// Reopen the correct Edit Tricycle modal and show the error toast.
else if (tricycleFailed) {
    const unitId = tricycleFailed.dataset.unitId;

    const button = document.querySelector(
        `[data-edit-unit][data-unit-id="${unitId}"]`
    );

    const form = document.getElementById('edit-unit-form');
    const editModal = document.getElementById('edit-unit-dialog');

    if (button && form && editModal) {
        form.action = button.dataset.updateUrl;
        form.dataset.unitId = button.dataset.unitId;

        form.querySelector('[name="unit_number"]').value =
            button.dataset.unitNumber || '';

        form.querySelector('[name="plate_number"]').value =
            button.dataset.unitPlate || '';

        form.querySelector('[name="model"]').value =
            button.dataset.unitModel || '';

        form.querySelector('[name="daily_rate"]').value =
            button.dataset.unitRate || '';

        form.querySelector('[name="status"]').value =
            button.dataset.unitStatus || 'available';

        Modal.getOrCreateInstance(editModal).show();
    }

    const toastElement = document.getElementById('tricycle-error-toast');
    const messageElement = document.getElementById('tricycle-error-message');

    if (toastElement && messageElement) {
        messageElement.textContent =
            'This tricycle is currently assigned. Complete or end its assignment before changing its status.';

        Toast.getOrCreateInstance(toastElement, {
            autohide: true,
            delay: 5000
        }).show();
    }
}

// Reopen Add Driver only when Add Driver validation fails.
else if (addDriverFailed) {
    const driverModal = document.querySelector('#driver-dialog');

    if (driverModal) {
        Modal.getOrCreateInstance(driverModal).show();
    }
}


const paymentFailed = document.querySelector(
    '#payment-validation-failed'
);

if (paymentFailed) {
    const paymentModal = document.getElementById('payment-dialog');

    if (paymentModal) {
        Modal.getOrCreateInstance(paymentModal).show();
    }
}

    let feedbackTimer;
    const notify = (message) => {
        const element = $('#admin-feedback');
        element.textContent = message; element.hidden = false;
        window.dispatchEvent(new CustomEvent("admin:notification", {detail: {message}}));
        clearTimeout(feedbackTimer);
        feedbackTimer = setTimeout(() => { element.hidden = true; }, 9000);
    };
    const formMessage = (form, message, error = false) => {
        const element = $('.ts-form-message', form);
        element.textContent = message; element.hidden = false;
        element.classList.toggle('is-error', error);
        window.dispatchEvent(new CustomEvent('admin:notification', {detail: {message, error}}));
    };
    function navigate(moveFocus = true) {
        const key = location.hash.slice(1).split('?')[0] || 'dashboard';
        const page = $$('[data-admin-page]').find((item) => item.dataset.adminPage === key) || $('[data-admin-page="dashboard"]');
        $$('[data-admin-page]').forEach((item) => { item.hidden = item !== page; });
        $$('[data-page-link]').forEach((link) => {
            const active = link.dataset.pageLink === page.dataset.adminPage;
            link.classList.toggle('active', active);
            if (active) link.setAttribute('aria-current', 'page'); else link.removeAttribute('aria-current');
        });
        $('#admin-title').textContent = page.dataset.title;
        $('#admin-description').textContent = page.dataset.description;
        document.title = `${page.dataset.title} · TriShift Admin`;
        const sidebar = $('#admin-sidebar');
        if (sidebar.classList.contains('show')) {
            sidebar.addEventListener('hidden.bs.offcanvas', () => $('#admin-content').focus({ preventScroll: true }), { once: true });
            Offcanvas.getInstance(sidebar)?.hide();
        }
        if (moveFocus) { $('#admin-content').focus({ preventScroll: true }); window.scrollTo({ top: 0, behavior: 'instant' }); }
    }

    // Restore the selected admin page after a Laravel form submission.
// Restore the selected admin page after a Laravel form submission.
const savedAdminPage = sessionStorage.getItem('active_admin_page');

if (savedAdminPage) {
    window.location.hash = savedAdminPage;
    sessionStorage.removeItem('active_admin_page');
}

window.addEventListener('hashchange', () => navigate());
navigate(false);
    $$('[data-page-link]').forEach((link) => link.addEventListener('click', () => {
        if (location.hash === link.hash) Offcanvas.getInstance($('#admin-sidebar'))?.hide();
    }));
    $$('[data-focus]').forEach((button) => button.addEventListener('click', () => document.getElementById(button.dataset.focus)?.focus()));

    // Prevent native navigation for every preview form, including when validation fails.
    $$('[data-preview-form]').forEach((form) => {
        form.addEventListener('input', () => { $('.ts-form-message', form).hidden = true; });
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            if (!form.reportValidity()) return;
            if ($$('input[required]:not([type="checkbox"]), select[required]', form).some((input) => !input.value.trim())) {
                formMessage(form, 'Required fields cannot contain only spaces.', true); return;
            }
            let error = '', message = '';
            switch (form.dataset.previewForm) {
                case 'assignment':
                    error = assignmentError({ unit: value('assignment-unit'), driver: value('assignment-driver'), start: value('assignment-start'), end: value('assignment-end') });
                    message = 'Assignment details checked. Saving is not available yet; no assignment was saved.';
                    break;
                case 'swap': {
                    const original = assignments.find((row) => row.unit === value('swap-assignment'));
                    const time = value('swap-time');
                    if (!original || time <= original.start || time >= original.end) error = 'Swap time must fall strictly inside the selected operating period on 23 November 2026.';
                    else if (original.driver === value('swap-driver')) error = 'Choose a different replacement driver.';
                    else if (assignments.some((row) => row.driver === value('swap-driver') && time < row.end && original.end > row.start)) error = 'The replacement driver has an overlapping assignment.';
                    else message = `Swap details: ${original.driver} retains ${original.start.slice(11)}–${time.slice(11)}; ${value('swap-driver')} covers ${time.slice(11)}–${original.end.slice(11)}. No swap was saved.`;
                    break;
                }
                case 'payment': message = `Payment details: ${money(Number(value('payment-amount')))} for Unit ${value('payment-assignment')}. No payment was recorded.`; break;
                case 'correction': message = `Correction details: retain the original ₱350 payment as voided and link a ${money(Number(value('correction-amount')))} replacement. Nothing was changed.`; break;
                case 'service':
                    if (value('service-due') && value('service-due') < value('service-date')) error = 'The next service date cannot be before the service date.';
                    message = 'Service details checked. Saving is not available yet; no service record was saved.'; break;
                case 'driver':
                    
                    message = 'Driver details checked. Saving is not available yet; no driver was added.'; break;
                case 'unit':
                    
                    message = 'Tricycle details checked. Saving is not available yet; no tricycle was added.'; break;
                case 'archive': message = 'Archiving is not available yet. No record was changed.'; break;
                default: message = 'Details checked. Saving is not available yet; no data was saved.';
            }
            formMessage(form, error || message, Boolean(error));
        });
    });
    $$('.modal').forEach((dialog) => dialog.addEventListener('hidden.bs.modal', () => {
        $$('form', dialog).forEach((form) => { form.reset(); $('.ts-form-message', form).hidden = true; });
    }));

    const assignmentDateInput = $('#assignment-date');

if (assignmentDateInput) {
    assignmentDateInput.addEventListener('input', () => {
        const match = false;

        $$('[data-admin-page="assignments"] [data-assignment-card]').forEach((card) => {
            card.hidden = !match;
        });

        $('#assignment-empty').hidden = match;
    });
}
    
    const paymentSearchInput = $('#payment-search');

if (paymentSearchInput) {
    paymentSearchInput.addEventListener('input', () => {
        const rows = $$('[data-payment-row]');

        rows.forEach((row) => {
            row.hidden = !normalize(row.textContent).includes(normalize(value('payment-search')));
        });

        const paymentEmpty = $('#payment-empty');

        if (paymentEmpty) {
            paymentEmpty.hidden = rows.some((row) => !row.hidden);
        }
    });
}


    // DRIVER SEARCH AND FILTER
let driverType = 'all';

    function filterDrivers() {
        const rows = $$('[data-driver-row]');
        const searchInput = $('#driver-search');
        const emptyMessage = $('#driver-empty');

    const search = normalize(searchInput.value);

    let visibleCount = 0;

    rows.forEach((row) => {
        const searchText = normalize(row.dataset.search || row.textContent);
        const rowType = normalize(row.dataset.type || '');

        const matchesSearch = searchText.includes(search);
        const matchesType = driverType === 'all' || rowType === driverType;

        row.hidden = !(matchesSearch && matchesType);

        if (!row.hidden) {
            visibleCount++;
        }
    });

    if (emptyMessage) {
        emptyMessage.hidden = visibleCount > 0;
    }
}

const driverSearchInput = $('#driver-search');

if (driverSearchInput) {
    driverSearchInput.addEventListener('input', filterDrivers);
}

const driverFilterButtons = $$('.ts-filter-buttons button[data-driver-type]');

driverFilterButtons.forEach((button) => {
    button.addEventListener('click', () => {

        driverType = normalize(button.dataset.driverType);

        driverFilterButtons.forEach((item) => {
            const selected = item === button;

            item.setAttribute('aria-pressed', String(selected));
            item.classList.toggle('btn-soft', selected);
            item.classList.toggle('btn-white', !selected);
        });

        filterDrivers();
    });
});

filterDrivers();
    function filterUnits() {
        const cards = $$('[data-unit-card]');
        cards.forEach((card) => { card.hidden = !normalize(card.dataset.search).includes(normalize(value('unit-search'))) || Boolean(value('unit-status') && value('unit-status') !== card.dataset.status); });
        $('#unit-empty').hidden = cards.some((card) => !card.hidden);
    }
    ['unit-search', 'unit-status'].forEach((id) => document.getElementById(id).addEventListener('input', filterUnits));
    $$('[data-profile]').forEach((button) => button.addEventListener('click', () => {
        $('#profile-name').textContent = button.dataset.profile;
        const row = assignments.find((item) => item.driver === button.dataset.profile);
        $('#profile-history').textContent = row ? `23 Nov 2026 · Unit ${row.unit} · ${row.start.slice(11)}–${row.end.slice(11)}` : 'No assignments in the example schedule.';
    }));
    $$('[data-unit-detail]').forEach((button) => button.addEventListener('click', () => {
        const unit = button.dataset.unitDetail;
        $('#unit-detail-name').textContent = `Unit ${unit}`;
        $('#unit-detail-plate').textContent = `SAMPLE-${unit}`;
        $('#unit-detail-status').textContent = unit === '03' ? 'Maintenance' : 'Available';
    }));
    let archiveTrigger;
    $$('[data-archive-kind]').forEach((button) => button.addEventListener('click', () => {
        archiveTrigger = button;
        $('#archive-record').textContent = button.dataset.archiveKind === 'driver' ? $('#profile-name').textContent : $('#unit-detail-name').textContent;
        const current = button.closest('.modal');
        current.addEventListener('hidden.bs.modal', () => Modal.getOrCreateInstance($('#archive-dialog')).show(), { once: true });
        Modal.getInstance(current)?.hide();
    }));
    $('#archive-dialog').addEventListener('hidden.bs.modal', () => {
        if (archiveTrigger) {
            const parent = archiveTrigger.closest('.modal');
            parent.addEventListener('shown.bs.modal', () => archiveTrigger.focus(), { once: true });
            Modal.getOrCreateInstance(parent).show();
        }
    });
    $$('[data-payment-detail]').forEach((button) => button.addEventListener('click', () => { $('#correction-record').textContent = button.dataset.paymentDetail; }));
    $$('[data-activity-detail]').forEach((button) => button.addEventListener('click', () => {
        $('#activity-record').textContent = button.dataset.record; $('#activity-change').textContent = button.dataset.activityDetail;
    }));


    // ==========================================
    // ACTIVITY HISTORY - DATABASE CONNECTED
    // ==========================================

    const activitySection = document.querySelector(
        '[data-admin-page="activity"]'
    );

    if (activitySection) {
        const activityUrl = activitySection.dataset.activityUrl;

        const startInput = document.getElementById('activity-start');
        const endInput = document.getElementById('activity-end');
        const accountInput = document.getElementById('activity-account');
        const actionInput = document.getElementById('activity-action');

        const errorElement = document.getElementById('activity-error');
        const rowsContainer = document.getElementById('activity-rows');
        const emptyMessage = document.getElementById('activity-empty');

        const pagination = document.getElementById('activity-pagination');
        const pageInfo = document.getElementById('activity-page-info');
        const previousButton = document.getElementById('activity-previous');
        const nextButton = document.getElementById('activity-next');

        let currentPage = 1;
        let lastPage = 1;
        let activityRequestNumber = 0;

        function showActivityError(message) {
            if (!errorElement) return;

            errorElement.textContent = message;
            errorElement.hidden = !message;
            errorElement.classList.toggle('is-error', Boolean(message));
        }

        function formatActivityDate(dateValue) {
            if (!dateValue) return '-';

            const date = new Date(dateValue);

            if (Number.isNaN(date.getTime())) return '-';

            return date.toLocaleString('en-PH', {
                day: '2-digit',
                month: 'short',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                hour12: true,
                timeZone: 'Asia/Manila'
            });
        }

        function getRecordName(log) {
            const properties = log.properties || {};

            return (
                properties.unit_number ||
                properties.driver_name ||
                properties.name ||
                properties.username ||
                properties.receipt_reference ||
                (
                    log.subject_type
                        ? log.subject_type.split('\\').pop() +
                          (log.subject_id ? ' #' + log.subject_id : '')
                        : 'General Activity'
                )
            );
        }

        function getActivityDetails(log) {
            const properties = log.properties || {};

            const details = [
                log.description || 'No additional description available.'
            ];

            if (Object.keys(properties).length > 0) {
                details.push('');
                details.push('Activity Details:');

                Object.entries(properties).forEach(([key, value]) => {
                    if (value === null || value === undefined || value === '') {
                        return;
                    }

                    const label = key
                        .replaceAll('_', ' ')
                        .replace(/\b\w/g, letter => letter.toUpperCase());

                    details.push(`${label}: ${value}`);
                });
            }

            return details.join('\n');
        }

        function populateFilterOptions(filters) {
            if (accountInput && Array.isArray(filters.administrators)) {
                const selectedAccount = accountInput.value;

                accountInput.replaceChildren();

                const allOption = document.createElement('option');
                allOption.value = '';
                allOption.textContent = 'All administrators';
                accountInput.appendChild(allOption);

                filters.administrators.forEach(admin => {
                    const option = document.createElement('option');

                    option.value = String(admin.id);
                    option.textContent =
                        admin.name || admin.username || 'Administrator';

                    accountInput.appendChild(option);
                });

                accountInput.value = selectedAccount;
            }

            if (actionInput && Array.isArray(filters.actions)) {
                const selectedAction = actionInput.value;

                actionInput.replaceChildren();

                const allOption = document.createElement('option');
                allOption.value = '';
                allOption.textContent = 'All actions';
                actionInput.appendChild(allOption);

                filters.actions.forEach(action => {
                    const option = document.createElement('option');

                    option.value = action;
                    option.textContent = action;

                    actionInput.appendChild(option);
                });

                actionInput.value = selectedAction;
            }
        }

        function renderActivityRows(logs) {
            rowsContainer.replaceChildren();

            if (!Array.isArray(logs) || logs.length === 0) {
                emptyMessage.hidden = false;
                return;
            }

            emptyMessage.hidden = true;

            logs.forEach(log => {
                const row = document.createElement('tr');

                const dateCell = document.createElement('th');
                dateCell.scope = 'row';
                dateCell.textContent = formatActivityDate(log.created_at);

                const accountCell = document.createElement('td');
                accountCell.textContent =
                    log.user?.name ||
                    log.user?.username ||
                    'Deleted / Unknown Account';

                const actionCell = document.createElement('td');
                actionCell.textContent = log.action || '-';

                const recordCell = document.createElement('td');

                const detailButton = document.createElement('button');
                detailButton.type = 'button';
                detailButton.className = 'ts-text-button';

                detailButton.textContent = getRecordName(log);

                detailButton.dataset.activityDetail =
                    getActivityDetails(log);

                detailButton.dataset.record = getRecordName(log);

                detailButton.setAttribute(
                    'data-bs-toggle',
                    'modal'
                );

                detailButton.setAttribute(
                    'data-bs-target',
                    '#activity-dialog'
                );

                recordCell.appendChild(detailButton);

                row.append(
                    dateCell,
                    accountCell,
                    actionCell,
                    recordCell
                );

                rowsContainer.appendChild(row);
            });
        }

        function updateActivityPagination(data) {
            currentPage = Number(data.current_page) || 1;
            lastPage = Number(data.last_page) || 1;

            if (!pagination) return;

            pagination.hidden = lastPage <= 1;

            if (pageInfo) {
                pageInfo.textContent =
                    `Page ${currentPage} of ${lastPage} · ` +
                    `${data.total || 0} total records`;
            }

            if (previousButton) {
                previousButton.disabled = currentPage <= 1;
            }

            if (nextButton) {
                nextButton.disabled = currentPage >= lastPage;
            }
        }

        async function loadActivity(page = 1) {
            if (!activityUrl) {
                showActivityError(
                    'Activity History URL is missing. Check the Blade section.'
                );
                return;
            }

            if (
                startInput?.value &&
                endInput?.value &&
                startInput.value > endInput.value
            ) {
                showActivityError(
                    'Start date must be on or before end date.'
                );
                return;
            }

            const requestNumber = ++activityRequestNumber;

            const url = new URL(activityUrl, window.location.origin);

            url.searchParams.set('page', String(page));

            if (startInput?.value) {
                url.searchParams.set('start_date', startInput.value);
            }

            if (endInput?.value) {
                url.searchParams.set('end_date', endInput.value);
            }

            if (accountInput?.value) {
                url.searchParams.set('user_id', accountInput.value);
            }

            if (actionInput?.value) {
                url.searchParams.set('action', actionInput.value);
            }

            showActivityError('');

            rowsContainer.innerHTML = `
                <tr>
                    <td colspan="4" class="text-center">
                        Loading activity records...
                    </td>
                </tr>
            `;

            emptyMessage.hidden = true;

            if (pagination) {
                pagination.hidden = true;
            }

            try {
                const response = await fetch(url, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                const data = await response.json();

                if (!response.ok) {
                    if (data.errors) {
                        throw new Error(
                            Object.values(data.errors).flat().join(' ')
                        );
                    }

                    throw new Error(
                        data.message ||
                        'Unable to retrieve activity records.'
                    );
                }

                if (requestNumber !== activityRequestNumber) return;

                if (!data.success || !data.data) {
                    throw new Error(
                        data.message ||
                        'The server returned an invalid response.'
                    );
                }

                // Populate administrator and action filters.
                if (data.filters) {
                    populateFilterOptions(data.filters);
                }

                // Laravel paginator records.
                renderActivityRows(data.data.data || []);

                updateActivityPagination(data.data);

                currentPage = Number(data.data.current_page) || page;

            } catch (error) {
                if (requestNumber !== activityRequestNumber) return;

                rowsContainer.replaceChildren();

                emptyMessage.hidden = true;

                showActivityError(
                    error.message ||
                    'Unable to load Activity History. Please try again.'
                );
            }
        }

        // Date and dropdown filters.
        [
            startInput,
            endInput,
            accountInput,
            actionInput
        ].forEach(input => {
            if (!input) return;

            input.addEventListener('change', () => {
                currentPage = 1;
                loadActivity(1);
            });
        });

        // Previous page.
        if (previousButton) {
            previousButton.addEventListener('click', () => {
                if (currentPage > 1) {
                    loadActivity(currentPage - 1);
                }
            });
        }

        // Next page.
        if (nextButton) {
            nextButton.addEventListener('click', () => {
                if (currentPage < lastPage) {
                    loadActivity(currentPage + 1);
                }
            });
        }

        // Load initial activity records.
        loadActivity(1);
    }

    

// ==========================================
// REPORTS AND SUMMARIES
// ==========================================

const reportSection = document.querySelector('[data-admin-page="reports"]');

if (reportSection) {
    const reportError = document.getElementById('report-error');

    const reportInputs = {
        start: document.getElementById('report-start'),
        end: document.getElementById('report-end'),
        driver: document.getElementById('report-driver'),
        unit: document.getElementById('report-unit'),
    };

    const reportDataUrl = reportSection.dataset.reportDataUrl;
    const reportExportUrl = reportSection.dataset.reportExportUrl;
    const reportArchivesUrl = reportSection.dataset.reportArchivesUrl;
    const reportArchiveExportUrl = reportSection.dataset.reportArchiveExportUrl;

    const warningBox = document.getElementById('report-year-end-warning');
    const warningMessage = document.getElementById('report-year-end-message');

    const archivesError = document.getElementById('report-archives-error');
    const archivesLoading = document.getElementById('report-archives-loading');
    const archivesEmpty = document.getElementById('report-archives-empty');
    const archivesContainer = document.getElementById('report-archives-container');
    const archivesRows = document.getElementById('report-archives-rows');

    let reportRequestNumber = 0;

    function showReportError(message) {
        if (!reportError) return;

        reportError.textContent = message;
        reportError.hidden = !message;
        reportError.classList.toggle('is-error', Boolean(message));
    }

    function showArchivesError(message) {
        if (!archivesError) return;

        archivesError.textContent = message;
        archivesError.hidden = !message;
    }

    function getReportFilters() {
        return {
            start_date: reportInputs.start?.value || '',
            end_date: reportInputs.end?.value || '',
            driver_id: reportInputs.driver?.value || '',
            tricycle_id: reportInputs.unit?.value || '',
        };
    }

    function validateReportDates() {
        const filters = getReportFilters();

        if (
            filters.start_date &&
            filters.end_date &&
            filters.start_date > filters.end_date
        ) {
            showReportError('Start date must be on or before end date.');
            return false;
        }

        showReportError('');
        return true;
    }

    function buildReportUrl(baseUrl, filters) {
        const url = new URL(baseUrl, window.location.origin);

        Object.entries(filters).forEach(([key, value]) => {
            if (value) {
                url.searchParams.set(key, value);
            }
        });

        return url.toString();
    }

    function formatReportMoney(amount) {
        return new Intl.NumberFormat('en-PH', {
            style: 'currency',
            currency: 'PHP',
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }).format(Number(amount) || 0);
    }

    function formatArchiveDate(dateValue) {
        if (!dateValue) return 'Not available';

        const date = new Date(dateValue);

        if (Number.isNaN(date.getTime())) {
            return 'Not available';
        }

        return new Intl.DateTimeFormat('en-PH', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            timeZone: 'Asia/Manila',
        }).format(date);
    }

    function displayYearEndWarning(data) {
        if (!warningBox || !warningMessage) return;

        const warning = data?.year_end_warning;

        if (!warning) {
            warningBox.hidden = true;
            warningMessage.textContent = '';
            return;
        }

        warningMessage.textContent = warning.message;
        warningBox.hidden = false;
    }

    function displayReportTotals(data) {
        document.getElementById('report-collections').textContent =
            formatReportMoney(data.collections?.total);

        document.getElementById('report-maintenance').textContent =
            formatReportMoney(data.maintenance?.total);

        document.getElementById('report-assignments').textContent =
            String(data.assignments?.count ?? 0);

        document.getElementById('report-payment-count').textContent =
            String(data.collections?.count ?? 0);

        document.getElementById('report-payment-total').textContent =
            formatReportMoney(data.collections?.total);

        document.getElementById('report-service-count').textContent =
            String(data.maintenance?.count ?? 0);

        document.getElementById('report-service-total').textContent =
            formatReportMoney(data.maintenance?.total);

        displayYearEndWarning(data);
    }

    function getServerErrorMessage(data) {
        if (data?.errors) {
            return Object.values(data.errors)
                .flat()
                .join(' ');
        }

        return data?.message || 'Something went wrong while processing the report.';
    }

    async function updateReports() {
        if (!validateReportDates()) return;

        if (!reportDataUrl) {
            showReportError('The report data URL is missing. Please check the Reports Blade section.');
            return;
        }

        const requestNumber = ++reportRequestNumber;

        try {
            const filters = getReportFilters();
            const url = buildReportUrl(reportDataUrl, filters);

            const response = await fetch(url, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            const data = await response.json();

            if (!response.ok) {
                throw new Error(getServerErrorMessage(data));
            }

            if (requestNumber !== reportRequestNumber) return;

            displayReportTotals(data);
            showReportError('');

        } catch (error) {
            if (requestNumber !== reportRequestNumber) return;

            showReportError(
                error.message || 'Unable to load report data. Please try again.'
            );
        }
    }

    async function exportReport(type) {
        if (!validateReportDates()) return;

        if (!reportExportUrl) {
            showReportError('The report export URL is missing. Please check the Reports Blade section.');
            return;
        }

        const button = reportSection.querySelector(`[data-export="${type}"]`);

        try {
            showReportError('');

            if (button) {
                button.disabled = true;
                button.textContent = 'Preparing...';
            }

            const filters = getReportFilters();

            const exportUrl = reportExportUrl.replace(
                'TYPE_PLACEHOLDER',
                encodeURIComponent(type)
            );

            const url = buildReportUrl(exportUrl, filters);

            const response = await fetch(url, {
                method: 'GET',
                headers: {
                    'Accept': 'text/csv, application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (!response.ok) {
                const data = await response.json();
                throw new Error(getServerErrorMessage(data));
            }

            const blob = await response.blob();

            const downloadUrl = URL.createObjectURL(blob);
            const link = document.createElement('a');

            link.href = downloadUrl;
            link.download = type === 'payments'
                ? 'trishift-rental-collections.csv'
                : 'trishift-maintenance-costs.csv';

            document.body.appendChild(link);
            link.click();
            link.remove();

            URL.revokeObjectURL(downloadUrl);

            if (typeof notify === 'function') {
                notify('Report exported successfully.');
            }

        } catch (error) {
            showReportError(
                error.message || 'Unable to export the report. Please try again.'
            );
        } finally {
            if (button) {
                button.disabled = false;
                button.textContent = 'Download CSV';
            }
        }
    }

    /**
     * Download a CSV belonging to a specific archived year.
     */
    async function exportArchivedReport(year, type, button) {
        if (!reportArchiveExportUrl) {
            showArchivesError('The archived report export URL is missing.');
            return;
        }

        const originalText = button.textContent;

        try {
            showArchivesError('');

            button.disabled = true;
            button.textContent = 'Preparing...';

            const exportUrl = reportArchiveExportUrl
                .replace('YEAR_PLACEHOLDER', encodeURIComponent(year))
                .replace('TYPE_PLACEHOLDER', encodeURIComponent(type));

            const response = await fetch(exportUrl, {
                method: 'GET',
                headers: {
                    'Accept': 'text/csv, application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (!response.ok) {
                const contentType = response.headers.get('content-type') || '';

                if (contentType.includes('application/json')) {
                    const data = await response.json();
                    throw new Error(getServerErrorMessage(data));
                }

                throw new Error('Unable to download this archived report.');
            }

            const blob = await response.blob();

            const downloadUrl = URL.createObjectURL(blob);
            const link = document.createElement('a');

            link.href = downloadUrl;
            link.download = type === 'payments'
                ? `trishift-rental-collections-${year}.csv`
                : `trishift-maintenance-costs-${year}.csv`;

            document.body.appendChild(link);
            link.click();
            link.remove();

            URL.revokeObjectURL(downloadUrl);

            if (typeof notify === 'function') {
                notify(`${year} archived report downloaded successfully.`);
            }

        } catch (error) {
            showArchivesError(
                error.message || 'Unable to download the archived report.'
            );
        } finally {
            button.disabled = false;
            button.textContent = originalText;
        }
    }

    /**
     * Display archived financial years in the table.
     */
    function displayArchives(archives) {
        if (!archivesRows) return;

        archivesRows.replaceChildren();

        if (!Array.isArray(archives) || archives.length === 0) {
            if (archivesContainer) archivesContainer.hidden = true;
            if (archivesEmpty) archivesEmpty.hidden = false;
            return;
        }

        if (archivesEmpty) archivesEmpty.hidden = true;
        if (archivesContainer) archivesContainer.hidden = false;

        archives.forEach((archive) => {
            const row = document.createElement('tr');

            const values = [
                archive.year,
                formatReportMoney(archive.total_collections),
                formatReportMoney(archive.total_maintenance_cost),
                archive.payment_count ?? 0,
                archive.maintenance_count ?? 0,
                formatArchiveDate(archive.archived_at),
            ];

            values.forEach((value) => {
                const cell = document.createElement('td');
                cell.textContent = String(value);
                row.appendChild(cell);
            });

            const downloadCell = document.createElement('td');
            downloadCell.className = 'd-flex flex-wrap gap-2';

            const paymentsButton = document.createElement('button');
            paymentsButton.type = 'button';
            paymentsButton.className = 'ts-text-button';
            paymentsButton.textContent = 'Collections CSV';

            paymentsButton.addEventListener('click', () => {
                exportArchivedReport(
                    archive.year,
                    'payments',
                    paymentsButton
                );
            });

            const servicesButton = document.createElement('button');
            servicesButton.type = 'button';
            servicesButton.className = 'ts-text-button';
            servicesButton.textContent = 'Maintenance CSV';

            servicesButton.addEventListener('click', () => {
                exportArchivedReport(
                    archive.year,
                    'services',
                    servicesButton
                );
            });

            downloadCell.append(paymentsButton, servicesButton);
            row.appendChild(downloadCell);

            archivesRows.appendChild(row);
        });
    }

    /**
     * Retrieve archived financial years from Laravel.
     */
    async function loadArchives() {
        if (!reportArchivesUrl) {
            showArchivesError('The archived reports URL is missing.');
            if (archivesLoading) archivesLoading.hidden = true;
            return;
        }

        try {
            showArchivesError('');

            if (archivesLoading) archivesLoading.hidden = false;
            if (archivesEmpty) archivesEmpty.hidden = true;
            if (archivesContainer) archivesContainer.hidden = true;

            const response = await fetch(reportArchivesUrl, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            const data = await response.json();

            if (!response.ok) {
                throw new Error(getServerErrorMessage(data));
            }

            displayArchives(data.archives);

        } catch (error) {
            showArchivesError(
                error.message || 'Unable to load archived financial years.'
            );
        } finally {
            if (archivesLoading) archivesLoading.hidden = true;
        }
    }

    // Update totals whenever a filter changes.
    Object.values(reportInputs).forEach((input) => {
        if (!input) return;

        input.addEventListener('change', updateReports);
        input.addEventListener('input', updateReports);
    });

    // Handle current-period CSV export buttons.
    reportSection.querySelectorAll('[data-export]').forEach((button) => {
        button.addEventListener('click', () => {
            exportReport(button.dataset.export);
        });
    });

    // Load initial report totals and archived financial years.
    updateReports();
    loadArchives();
}


}

if (typeof document !== 'undefined' && document.body.classList.contains('ts-admin')) initializeAdmin();

// Session-only UI notifications; backend alerts can dispatch the same event.
if (typeof document !== 'undefined' && document.querySelector('#notification-list')) {
    const list = document.querySelector('#notification-list');
    const count = document.querySelector('#notification-count');
    const empty = document.querySelector('#notifications-empty');
    const refresh = () => { count.textContent = String(list.querySelectorAll('[data-unread]').length); empty.hidden = list.children.length > 0; };
    window.addEventListener('admin:notification', (event) => {
        if (!event.detail || typeof event.detail.message !== 'string') return;
        const item = document.createElement('li'); item.className = 'ts-notification'; item.dataset.unread = 'true';
        const heading = document.createElement('strong'); heading.textContent = event.detail.error ? 'Needs attention' : 'Form update';
        const message = document.createElement('p'); message.textContent = event.detail.message;
        const time = document.createElement('small'); time.textContent = new Date().toLocaleTimeString('en-PH', {hour:'2-digit',minute:'2-digit'});
        const dismiss = document.createElement('button'); dismiss.type = 'button'; dismiss.className = 'ts-text-button'; dismiss.textContent = 'Dismiss'; dismiss.addEventListener('click', () => {item.remove();refresh();});
        item.append(heading,message,time,dismiss); list.prepend(item); if(list.children.length > 30) list.lastElementChild.remove(); refresh();
    });
    document.querySelector('#notifications-read').addEventListener('click', () => {list.querySelectorAll('[data-unread]').forEach(item => delete item.dataset.unread);refresh();});
    document.querySelector('#notifications-clear').addEventListener('click', () => {list.replaceChildren();refresh();});
}

// Stop decorative ripple work when the tab is not visible.
if (typeof document !== 'undefined' && document.body.classList.contains('ts-admin')) {
    const syncMotionVisibility = () => document.body.classList.toggle('ts-motion-paused', document.hidden);
    document.addEventListener('visibilitychange', syncMotionVisibility);
    syncMotionVisibility();
}

if (typeof document !== 'undefined' && document.body.classList.contains('ts-admin')) {
    const iso = date => `${date.getFullYear()}-${String(date.getMonth()+1).padStart(2,'0')}-${String(date.getDate()).padStart(2,'0')}`;
    const parse = value => { const [y,m,d] = value.split('T')[0].split('-').map(Number); return y && m && d ? new Date(y,m-1,d) : new Date(); };
    document.querySelectorAll('input[type="date"],input[type="datetime-local"]').forEach(input => {
        if (!('showPopover' in HTMLElement.prototype)) return;
        const timed = input.type === 'datetime-local';
        const wrapper = document.createElement('div'); wrapper.className = 'ts-date-control';
        input.before(wrapper); wrapper.append(input); input.classList.add('ts-date-enhanced');
        const trigger = document.createElement('button'); trigger.type = 'button'; trigger.className = 'ts-calendar-trigger';
        const label = input.labels?.[0]?.textContent.trim() || 'date';
        trigger.setAttribute('aria-label', `Choose ${label}`); trigger.setAttribute('aria-haspopup','dialog'); trigger.setAttribute('aria-expanded','false');
        const icon = document.createElement('i'); icon.className = 'bi bi-calendar3'; icon.setAttribute('aria-hidden','true'); trigger.append(icon); wrapper.append(trigger);
        const popup = document.createElement('div'); popup.className = 'ts-calendar'; popup.id = `${input.id}-calendar`; popup.setAttribute('popover','auto'); popup.setAttribute('role','dialog'); popup.setAttribute('aria-label', `Choose ${label}`); wrapper.append(popup); trigger.setAttribute('aria-controls',popup.id);
        let month, draft, timeValue;
        const allowed = date => (!input.min || date >= input.min.slice(0,10)) && (!input.max || date <= input.max.slice(0,10));
        function commit(value) { input.value = value; input.dispatchEvent(new Event('input',{bubbles:true})); input.dispatchEvent(new Event('change',{bubbles:true})); popup.hidePopover(); trigger.focus(); }
        function button(text, name, action) { const b=document.createElement('button'); b.type='button'; b.textContent=text; b.setAttribute('aria-label',name); b.addEventListener('click',action); return b; }
        function position() {
            const r=input.getBoundingClientRect(), width=Math.min(292,window.innerWidth-24);
            popup.style.width=`${width}px`; popup.style.left=`${Math.max(12,Math.min(r.left,window.innerWidth-width-12))}px`;
            const h=popup.getBoundingClientRect().height;
            popup.style.top=`${Math.max(12, r.bottom+h+8 <= innerHeight ? r.bottom+6 : r.top-h-6)}px`;
        }
        function render() {
            popup.replaceChildren();
            const header=document.createElement('div');header.className='ts-calendar-header';
            const title=document.createElement('strong'); title.textContent=month.toLocaleDateString('en-PH',{month:'long',year:'numeric'}); title.setAttribute('aria-live','polite');
            header.append(button('‹','Previous month',()=>{month.setMonth(month.getMonth()-1);render();popup.querySelector('[aria-label="Previous month"]')?.focus();}),title,button('›','Next month',()=>{month.setMonth(month.getMonth()+1);render();popup.querySelector('[aria-label="Next month"]')?.focus();}));popup.append(header);
            const weekdays=document.createElement('div');weekdays.className='ts-calendar-weekdays';weekdays.setAttribute('aria-hidden','true');
            ['Su','Mo','Tu','We','Th','Fr','Sa'].forEach(day=>{const span=document.createElement('span');span.textContent=day;weekdays.append(span);});popup.append(weekdays);
            const grid=document.createElement('div');grid.className='ts-calendar-days';
            const start=new Date(month.getFullYear(),month.getMonth(),1-month.getDay());
            for(let i=0;i<42;i++) {
                const day=new Date(start); day.setDate(start.getDate()+i); const value=iso(day);
                const b=button(String(day.getDate()),day.toLocaleDateString('en-PH',{weekday:'long',day:'numeric',month:'long',year:'numeric'}),()=>{draft=value;if(timed){render();popup.querySelector('input[type="time"]').focus();}else commit(value);});
                b.dataset.date=value;b.disabled=!allowed(value);b.classList.toggle('outside-month',day.getMonth()!==month.getMonth());b.classList.toggle('selected',value===draft);b.setAttribute('aria-pressed',String(value===draft));if(value===iso(new Date()))b.setAttribute('aria-current','date');
                b.tabIndex=value===(draft || iso(new Date()))?0:-1;
                b.addEventListener('keydown',event=>{const offsets={ArrowLeft:-1,ArrowRight:1,ArrowUp:-7,ArrowDown:7};if(!(event.key in offsets))return;event.preventDefault();const next=new Date(day);next.setDate(next.getDate()+offsets[event.key]);const nextValue=iso(next);if(!allowed(nextValue))return;month=new Date(next.getFullYear(),next.getMonth(),1);render();const target=popup.querySelector(`[data-date="${nextValue}"]`);popup.querySelectorAll('.ts-calendar-days button').forEach(day=>day.tabIndex=-1);target.tabIndex=0;target.focus();});grid.append(b);
            }
            if(!grid.querySelector('button[tabindex="0"]:not(:disabled)')){const first=grid.querySelector('button:not(:disabled)');if(first)first.tabIndex=0;}popup.append(grid);
            if(timed){const timeLabel=document.createElement('label');timeLabel.className='ts-calendar-time';timeLabel.textContent='Time';const time=document.createElement('input');time.type='time';time.className='form-control';time.value=timeValue;time.addEventListener('input',()=>{timeValue=time.value;});timeLabel.append(time);popup.append(timeLabel);}
            const footer=document.createElement('div');footer.className='ts-calendar-footer';footer.append(button('Clear','Clear date',()=>commit('')));
            const today=button('Today','Choose today',()=>{draft=iso(new Date());month=new Date(new Date().getFullYear(),new Date().getMonth(),1);if(timed)render();else commit(draft);});today.disabled=!allowed(iso(new Date()));footer.append(today);
            if(timed){const apply=button('Apply','Apply date and time',()=>{const value=`${draft}T${timeValue}`;if(draft&&timeValue&&(!input.min||value>=input.min)&&(!input.max||value<=input.max))commit(value);else {const message=popup.querySelector('.ts-calendar-error');message.textContent='Choose a date and time within the allowed range.';}});footer.append(apply);}popup.append(footer);
            const error=document.createElement('p');error.className='ts-calendar-error';error.setAttribute('role','status');popup.append(error);
            if(popup.matches(':popover-open'))position();
        }
        function open(){if(input.disabled||input.readOnly)return;if(popup.matches(':popover-open')){popup.hidePopover();return;}draft=input.value.slice(0,10);timeValue=input.value.split('T')[1]?.slice(0,5)||'00:00';const date=parse(input.value);month=new Date(date.getFullYear(),date.getMonth(),1);render();popup.showPopover();position();popup.querySelector('.ts-calendar-days button[tabindex="0"]')?.focus();}
        trigger.addEventListener('click',open);
        input.addEventListener('keydown',event=>{if(event.key==='ArrowDown'&&event.altKey){event.preventDefault();open();}});
        popup.addEventListener('toggle',()=>trigger.setAttribute('aria-expanded',String(popup.matches(':popover-open'))));
        popup.addEventListener('keydown',event=>{if(event.key==='Escape'){event.preventDefault();popup.hidePopover();trigger.focus();}});
        window.addEventListener('resize',()=>{if(popup.matches(':popover-open'))position();});
        document.addEventListener('scroll',event=>{if(popup.matches(':popover-open')&&!popup.contains(event.target))popup.hidePopover();},true);
        window.addEventListener('hashchange',()=>{if(popup.matches(':popover-open'))popup.hidePopover();});
        input.closest('.modal')?.addEventListener('hide.bs.modal',()=>{if(popup.matches(':popover-open'))popup.hidePopover();});
    });
}


document.addEventListener('DOMContentLoaded', function () {

    // Search and filter tricycle units
    const unitSearch = document.getElementById('unit-search');
    const unitStatus = document.getElementById('unit-status');
    const unitCards = document.querySelectorAll('[data-unit-card]');
    const unitEmpty = document.getElementById('unit-empty');

    function filterUnits() {
        if (!unitSearch || !unitStatus) return;

        const searchValue = unitSearch.value.toLowerCase().trim();
        const statusValue = unitStatus.value.toLowerCase();

        let visibleCount = 0;

        unitCards.forEach(function (card) {
            const searchData = card.dataset.search || '';
            const cardStatus = card.dataset.status || '';

            const matchesSearch = searchData.includes(searchValue);
            const matchesStatus = !statusValue || cardStatus === statusValue;

            const shouldShow = matchesSearch && matchesStatus;

            card.hidden = !shouldShow;

            if (shouldShow) {
                visibleCount++;
            }
        });

        if (unitEmpty) {
            unitEmpty.hidden = visibleCount !== 0;
        }
    }

    if (unitSearch) {
        unitSearch.addEventListener('input', filterUnits);
    }

    if (unitStatus) {
        unitStatus.addEventListener('change', filterUnits);
    }

    // Display actual tricycle details
    document.addEventListener('click', function (event) {
        const button = event.target.closest('[data-unit-detail]');

        if (!button) return;

        const name = document.getElementById('unit-detail-name');
        const plate = document.getElementById('unit-detail-plate');
        const model = document.getElementById('unit-detail-model');
        const rate = document.getElementById('unit-detail-rate');
        const status = document.getElementById('unit-detail-status');

        if (name) {
            name.textContent = button.dataset.unitName || '-';
        }

        if (plate) {
            plate.textContent = button.dataset.unitPlate || '-';
        }

        if (model) {
            model.textContent = button.dataset.unitModel || '-';
        }

        if (rate) {
            rate.textContent = '₱' +
                Number(button.dataset.unitRate || 0).toLocaleString('en-PH', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
        }

        if (status) {
            status.textContent = button.dataset.unitStatus || '-';
        }
    });

});


// EDIT TRICYCLE INFORMATION
document.addEventListener('click', function (event) {
    const button = event.target.closest('[data-edit-unit]');

    if (!button) return;

    const form = document.getElementById('edit-unit-form');

    if (!form) return;

    form.action = button.dataset.updateUrl;
    form.dataset.unitId = button.dataset.unitId;

    form.querySelector('[name="unit_number"]').value =
        button.dataset.unitNumber || '';

    form.querySelector('[name="plate_number"]').value =
        button.dataset.unitPlate || '';

    form.querySelector('[name="model"]').value =
        button.dataset.unitModel || '';

    form.querySelector('[name="daily_rate"]').value =
        button.dataset.unitRate || '';

    // Display current status as read-only
    const statusField = document.getElementById('edit-tricycle-status');

    if (statusField) {
        statusField.value =
            button.dataset.unitStatus || 'available';
    }
});



// MAINTENANCE: SHOW OTHER REASON FIELD
document.addEventListener('change', function (event) {
    if (event.target.name !== 'service_type') return;

    const otherReasonContainer = document.getElementById(
        'maintenance-other-reason'
    );

    if (!otherReasonContainer) return;

    const otherReasonInput = otherReasonContainer.querySelector(
        '[name="other_reason"]'
    );

    const isOther = event.target.value === 'other';

    otherReasonContainer.hidden = !isOther;

    if (otherReasonInput) {
        otherReasonInput.required = isOther;

        if (!isOther) {
            otherReasonInput.value = '';
        }
    }
});

// MAINTENANCE: REOPEN MODAL AFTER VALIDATION ERROR
function reopenMaintenanceModal() {
    const failed = document.getElementById(
        'maintenance-validation-failed'
    );

    if (!failed) return;

    sessionStorage.setItem('active_admin_page', '#maintenance');

    const modal = document.getElementById('maintenance-dialog');

    if (modal) {
        Modal.getOrCreateInstance(modal).show();
    }

    const serviceType = document.querySelector(
        '#maintenance-dialog [name="service_type"]'
    );

    if (serviceType) {
        serviceType.dispatchEvent(new Event('change', {
            bubbles: true
        }));
    }
}

if (document.readyState === 'loading') {
    document.addEventListener(
        'DOMContentLoaded',
        reopenMaintenanceModal
    );
} else {
    reopenMaintenanceModal();
}


// ======================================================
// CSV IMPORT
// ======================================================


// ======================================================
// CSV IMPORT - BACKEND CONNECTED
// ======================================================

(() => {
    const section = document.querySelector('[data-admin-page="import"]');

    if (!section) return;

    const fileInput = document.getElementById('csv-file');
    const typeInput = document.getElementById('import-type');
    const previewBody = document.getElementById('csv-preview');
    const confirmButton = document.getElementById('csv-confirm');
    const templateButton = document.getElementById('csv-template');
    const statusText = document.getElementById('csv-status');
    const dropzone = document.getElementById('csv-dropzone');

    const previewUrl = section.dataset.importPreviewUrl;
    const confirmUrl = section.dataset.importConfirmUrl;
    const csrfToken = section.dataset.csrfToken;

    let validCount = 0;
    let previewToken = null;
    let previewReady = false;
    let previewRequestNumber = 0;

    if (
        !fileInput ||
        !typeInput ||
        !previewBody ||
        !confirmButton ||
        !statusText ||
        !previewUrl ||
        !confirmUrl ||
        !csrfToken
    ) {
        console.error('CSV import elements or route URLs are missing.');
        return;
    }

    function setStatus(message, isError = false) {
        statusText.textContent = message;
        statusText.classList.toggle('text-danger', isError);
        statusText.classList.toggle('text-success', !isError);
    }

    function resetPreview() {
        previewRequestNumber++;
        previewBody.replaceChildren();
        confirmButton.disabled = true;
        validCount = 0;
        previewToken = null;
        previewReady = false;
    }

    function addPreviewRow(row) {
        const tr = document.createElement('tr');

        const recordData = row.data || {};

        const recordLabel = typeInput.value === 'drivers'
            ? recordData.name
            : recordData.unit_number;

        const values = [
            row.row_number,
            recordLabel || 'Invalid record',
            row.valid ? 'Valid' : 'Invalid',
            row.reason || ''
        ];

        values.forEach((cell, index) => {
            const td = document.createElement(index === 0 ? 'th' : 'td');

            if (index === 0) {
                td.scope = 'row';
            }

            td.textContent = String(cell ?? '');

            if (index === 2) {
                td.classList.add(
                    row.valid ? 'text-success' : 'text-danger',
                    'fw-semibold'
                );
            }

            tr.appendChild(td);
        });

        previewBody.appendChild(tr);
    }

    async function readError(response) {
        try {
            const data = await response.json();

            if (data.errors) {
                return Object.values(data.errors).flat().join(' ');
            }

            return data.message || 'Something went wrong. Please try again.';
        } catch {
            return 'The server returned an unexpected response.';
        }
    }

    async function previewCsv() {
        resetPreview();

        const requestNumber = previewRequestNumber;
        const file = fileInput.files[0];

        if (!file) {
            setStatus('No file selected. Choose a CSV to preview its records.');
            return;
        }

        if (!file.name.toLowerCase().endsWith('.csv')) {
            setStatus('Please select a CSV file.', true);
            fileInput.value = '';
            return;
        }

        if (file.size > 1024 * 1024) {
            setStatus('The CSV file exceeds the 1 MB limit.', true);
            fileInput.value = '';
            return;
        }

        const formData = new FormData();

        // Must match ImportController::preview()
        formData.append('import_type', typeInput.value);
        formData.append('file', file);

        confirmButton.disabled = true;
        setStatus('Uploading and validating CSV records...');

        try {
            const response = await fetch(previewUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: formData
            });

            if (!response.ok) {
                throw new Error(await readError(response));
            }

            const data = await response.json();

            // Ignore an outdated response if the user changed the file/type.
            if (requestNumber !== previewRequestNumber) return;

            if (!Array.isArray(data.rows) || !data.token) {
                throw new Error('The server returned an invalid preview response.');
            }

            data.rows.forEach(addPreviewRow);

            validCount = Number(data.valid) || 0;
            const invalidCount = Number(data.invalid) || 0;

            previewToken = data.token;
            previewReady = validCount > 0;

            confirmButton.disabled = !previewReady;

            setStatus(
                `Preview complete: ${validCount} valid record(s), ` +
                `${invalidCount} invalid record(s).`
            );

            if (!previewReady) {
                previewToken = null;
                setStatus(
                    'No valid records found. Correct the CSV and upload it again.',
                    true
                );
            }

        } catch (error) {
            if (requestNumber !== previewRequestNumber) return;

            resetPreview();
            setStatus(error.message, true);
        }
    }

    async function confirmImport() {
        if (!previewReady || validCount < 1 || !previewToken) {
            setStatus('Please preview a valid CSV file before confirming.', true);
            return;
        }

        const confirmed = window.confirm(
            `Import ${validCount} valid record(s)? Invalid records will be skipped.`
        );

        if (!confirmed) return;

        confirmButton.disabled = true;
        fileInput.disabled = true;
        typeInput.disabled = true;

        setStatus('Importing records. Please wait...');

        try {
            const formData = new FormData();

            // confirm() requires this preview token.
            formData.append('token', previewToken);

            const response = await fetch(confirmUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: formData
            });

            if (!response.ok) {
                throw new Error(await readError(response));
            }

            const data = await response.json();

            const importedCount = Number(data.imported) || 0;

            // ImportController returns temporary_passwords.
            const credentials = Array.isArray(data.temporary_passwords)
                ? data.temporary_passwords
                : [];

            let message =
                `${data.message || 'Import completed.'} ` +
                `${importedCount} record(s) imported successfully.`;

            previewReady = false;
            validCount = 0;
            previewToken = null;
            previewBody.replaceChildren();
            fileInput.value = '';

            if (credentials.length > 0) {
                const header = [
                    'Name',
                    'Username',
                    'Temporary Password'
                ];

                const rows = credentials.map(account => [
                    account.name,
                    account.username,
                    account.temporary_password
                ]);

                const escapeCsv = value =>
                    `"${String(value ?? '').replace(/"/g, '""')}"`;

                const csvContent = '\uFEFF' + [
                    header.map(escapeCsv).join(','),
                    ...rows.map(row => row.map(escapeCsv).join(','))
                ].join('\r\n');

                const blob = new Blob([csvContent], {
                    type: 'text/csv;charset=utf-8;'
                });

                const url = URL.createObjectURL(blob);
                const link = document.createElement('a');

                link.href = url;
                link.download = 'trishift-temporary-driver-credentials.csv';

                document.body.appendChild(link);
                link.click();
                link.remove();

                URL.revokeObjectURL(url);

                message +=
                    ' A temporary credentials CSV has been downloaded. ' +
                    'Keep it secure and provide each driver with their own credentials.';

                window.alert(message);

            } else {
                window.alert(message);
            }

            setStatus(message);

        } catch (error) {
            setStatus(error.message, true);

        } finally {
            fileInput.disabled = false;
            typeInput.disabled = false;
            confirmButton.disabled = true;
        }
    }

    function downloadTemplate() {
        const templates = {
            drivers:
                'name,username,email,contact,type\n' +
                'Juan Dela Cruz,juandc,juan@example.com,09123456789,Regular\n' +
                'Pedro Santos,pedrosantos,pedro@example.com,09987654321,Substitute',

            tricycles:
                'unit_number,plate_number,model,daily_rate\n' +
                'TRI-001,ABC1234,TVS King,500\n' +
                'TRI-002,XYZ5678,Piaggio Ape,450'
        };

        const content = '\uFEFF' + templates[typeInput.value];

        const blob = new Blob([content], {
            type: 'text/csv;charset=utf-8;'
        });

        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');

        link.href = url;
        link.download = `${typeInput.value}-import-template.csv`;

        document.body.appendChild(link);
        link.click();
        link.remove();

        URL.revokeObjectURL(url);
    }

    fileInput.addEventListener('change', previewCsv);

    typeInput.addEventListener('change', () => {
        fileInput.value = '';
        resetPreview();

        setStatus('Import type changed. Choose a CSV file to preview.');

        const help = document.getElementById('csv-help');

        if (help) {
            help.textContent = typeInput.value === 'drivers'
                ? 'Required columns: name, username, email, contact, type (Regular or Substitute).'
                : 'Required columns: unit_number, plate_number, model, daily_rate.';
        }
    });

    confirmButton.addEventListener('click', confirmImport);

    if (templateButton) {
        templateButton.addEventListener('click', downloadTemplate);
    }

    if (dropzone) {
        ['dragenter', 'dragover'].forEach(eventName => {
            dropzone.addEventListener(eventName, event => {
                event.preventDefault();
                dropzone.classList.add('is-dragging');
            });
        });

        ['dragleave', 'drop'].forEach(eventName => {
            dropzone.addEventListener(eventName, event => {
                event.preventDefault();
                dropzone.classList.remove('is-dragging');
            });
        });

        dropzone.addEventListener('drop', event => {
            const files = event.dataTransfer.files;

            if (files.length !== 1) {
                fileInput.value = '';
                resetPreview();
                setStatus('Choose exactly one CSV file.', true);
                return;
            }

            try {
                const transfer = new DataTransfer();
                transfer.items.add(files[0]);
                fileInput.files = transfer.files;
                fileInput.dispatchEvent(new Event('change', {
                    bubbles: true
                }));
            } catch {
                setStatus(
                    'Unable to read the dropped file. Please click to select it instead.',
                    true
                );
            }
        });
    }
})();


/* ==========================================
   DAILY ASSIGNMENT DATE SEARCH
========================================== */
(() => {
    const section = document.querySelector(
        '[data-admin-page="assignments"]'
    );

    if (!section) return;

    const dateInput = document.getElementById('assignment-date');
    const clearButton = document.getElementById('clear-assignment-date');
    const resultMessage = document.getElementById('assignment-date-result');
    const rowsContainer = document.getElementById('assignment-rows');

    if (!dateInput || !clearButton || !resultMessage || !rowsContainer) {
        return;
    }

    const searchUrl = section.dataset.assignmentDateUrl;
    const originalRows = rowsContainer.innerHTML;

    let requestNumber = 0;

    function createCell(text) {
        const cell = document.createElement('td');
        cell.textContent = text ?? '—';
        return cell;
    }

    function showEmptyMessage(message) {
        rowsContainer.replaceChildren();

        const row = document.createElement('tr');
        const cell = document.createElement('td');

        cell.colSpan = 8;
        cell.className = 'text-center';
        cell.textContent = message;

        row.appendChild(cell);
        rowsContainer.appendChild(row);
    }

    function renderAssignments(assignments) {
        rowsContainer.replaceChildren();

        if (!assignments.length) {
            showEmptyMessage('No assignments were found for this date.');
            return;
        }

        assignments.forEach((assignment) => {
            const row = document.createElement('tr');

            row.appendChild(createCell(assignment.driver_name));
            row.appendChild(createCell(
                `${assignment.tricycle} (${assignment.plate_number})`
            ));
            row.appendChild(createCell(assignment.start_date));
            row.appendChild(createCell(assignment.expected_return_date));
            row.appendChild(createCell(`₱${assignment.daily_rate}`));

            const statusCell = document.createElement('td');
            const statusBadge = document.createElement('span');

            statusBadge.className = 'badge ' +
                (assignment.status === 'active'
                    ? 'bg-success'
                    : 'bg-primary');

            statusBadge.textContent = assignment.status
                ? assignment.status.charAt(0).toUpperCase() +
                  assignment.status.slice(1)
                : 'Unknown';

            statusCell.appendChild(statusBadge);
            row.appendChild(statusCell);

            // Historical search is read-only.
            row.appendChild(createCell('Historical record'));

            // Display driver swap history.
            const swapCell = document.createElement('td');
            const swaps = assignment.swap_history || [];

            if (swaps.length) {
                swaps.forEach((swap) => {
                    const item = document.createElement('div');
                    item.className = 'mb-2';

                    const drivers = document.createElement('strong');
                    drivers.textContent =
                        `${swap.previous_driver} → ${swap.replacement_driver}`;

                    const date = document.createElement('div');
                    date.className = 'ts-muted';
                    date.textContent = swap.swap_date;

                    item.appendChild(drivers);
                    item.appendChild(date);

                    if (swap.reason) {
                        const reason = document.createElement('small');
                        reason.textContent = swap.reason;
                        item.appendChild(reason);
                    }

                    swapCell.appendChild(item);
                });
            } else {
                swapCell.textContent = 'No swaps';
            }

            row.appendChild(swapCell);
            rowsContainer.appendChild(row);
        });
    }

    async function searchAssignments() {
        const selectedDate = dateInput.value;

        if (!selectedDate) return;

        if (!searchUrl) {
            resultMessage.textContent = 'Assignment search URL is missing.';
            return;
        }

        const currentRequest = ++requestNumber;

        resultMessage.textContent = 'Searching assignments...';

        try {
            const url = new URL(searchUrl, window.location.origin);
            url.searchParams.set('date', selectedDate);

            const response = await fetch(url, {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const data = await response.json();

            if (currentRequest !== requestNumber) return;

            if (!response.ok || !data.success) {
                throw new Error(data.message || 'Unable to search assignments.');
            }

            renderAssignments(data.data || []);

            const count = data.count || 0;

            resultMessage.textContent =
                `${count} assignment record(s) found for ${selectedDate}.`;

        } catch (error) {
            if (currentRequest !== requestNumber) return;

            showEmptyMessage('Unable to load assignment records.');
            resultMessage.textContent =
                error.message || 'An error occurred while searching.';
        }
    }

    dateInput.addEventListener('change', searchAssignments);

    clearButton.addEventListener('click', () => {
        requestNumber++;

        dateInput.value = '';
        rowsContainer.innerHTML = originalRows;

        resultMessage.textContent =
            'Select a date to see which drivers were assigned to each tricycle.';
    });
})();
// ==========================================
// ADMIN NOTIFICATIONS DRAWER
// ==========================================
function setupAdminNotifications() {
    const notifDrawer = document.getElementById('admin-notifications');
    const notifList = document.getElementById('notification-list');
    const notifCount = document.getElementById('notification-count');
    const notifEmpty = document.getElementById('notifications-empty');
    const markAllReadBtn = document.getElementById('notifications-read');
    const clearAllBtn = document.getElementById('notifications-clear');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

    if (!notifDrawer || !notifList) {
        return;
    }

    // Replace buttons with clean clones so any old session-only listeners don't conflict
    const cleanReadBtn = markAllReadBtn?.cloneNode(true);
    if (markAllReadBtn && cleanReadBtn) {
        markAllReadBtn.replaceWith(cleanReadBtn);
    }

    const cleanClearBtn = clearAllBtn?.cloneNode(true);
    if (clearAllBtn && cleanClearBtn) {
        clearAllBtn.replaceWith(cleanClearBtn);
    }

    function syncAdminNotificationUI() {
        const items = [...notifList.querySelectorAll('[data-admin-notif]')];
        const unread = items.filter((item) => item.classList.contains('is-unread')).length;

        if (notifCount) {
            notifCount.textContent = String(unread);
        }
        if (notifEmpty) {
            notifEmpty.hidden = items.length > 0;
        }
        if (cleanReadBtn) {
            cleanReadBtn.disabled = unread === 0;
        }
        if (cleanClearBtn) {
            cleanClearBtn.disabled = items.length === 0;
        }
    }

    function postAdminNotifAction(url, payload = {}) {
        if (!url || !csrfToken) return;
        fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify(payload),
        }).catch(() => {});
    }

    notifList.addEventListener('click', (event) => {
        const item = event.target.closest('[data-admin-notif]');
        if (!item) return;

        if (item.classList.contains('is-unread')) {
            item.classList.remove('is-unread', 'border-success', 'bg-light');
            syncAdminNotificationUI();
            if (item.dataset.notifKey) {
                postAdminNotifAction(notifDrawer.dataset.readUrl, { key: item.dataset.notifKey });
            }
        }

        if (item.dataset.notifTarget) {
            Offcanvas.getInstance(notifDrawer)?.hide();
            window.location.hash = item.dataset.notifTarget;
        }
    });

    cleanReadBtn?.addEventListener('click', () => {
        const items = [...notifList.querySelectorAll('[data-admin-notif]')];
        const keys = items.map((item) => item.dataset.notifKey).filter(Boolean);

        items.forEach((item) => item.classList.remove('is-unread', 'border-success', 'bg-light'));
        syncAdminNotificationUI();
        postAdminNotifAction(notifDrawer.dataset.readUrl, { keys });
    });

    cleanClearBtn?.addEventListener('click', () => {
        const items = [...notifList.querySelectorAll('[data-admin-notif]')];
        const keys = items.map((item) => item.dataset.notifKey).filter(Boolean);

        notifList.replaceChildren();
        syncAdminNotificationUI();
        postAdminNotifAction(notifDrawer.dataset.clearUrl, { keys });
    });

    window.addEventListener('admin:notification', (event) => {
        if (!event.detail?.message) return;

        const li = document.createElement('li');
        li.className = 'card p-3 border-success bg-light is-unread';
        li.dataset.adminNotif = '';
        li.innerHTML = `
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="badge ${event.detail.error ? 'text-bg-danger' : 'text-bg-info'}">${event.detail.error ? 'Validation' : 'Session Update'}</span>
                <small class="text-muted">Just now</small>
            </div>
            <small class="text-muted">${event.detail.message}</small>
        `;
        notifList.prepend(li);
        syncAdminNotificationUI();
    });

    syncAdminNotificationUI();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', setupAdminNotifications);
} else {
    setupAdminNotifications();
}