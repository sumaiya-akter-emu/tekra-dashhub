(function () {
// State management
let tekraDashhubState = {
    currentTab: 'all',
    forms: [],
    bookings: []
};

// Interactive navigation tab switcher
document.querySelectorAll('#nav-tabs .nav-tab').forEach(tab => {
    tab.addEventListener('click', function() {
        document.querySelectorAll('#nav-tabs .nav-tab').forEach(t => {
            t.classList.remove('active-tab');
        });
        this.classList.add('active-tab');
        
        tekraDashhubState.currentTab = this.getAttribute('data-target') || 'all';
        renderState();

        // Close mobile dropdown if open
        const navTabs = document.getElementById('nav-tabs');
        if (navTabs) navTabs.classList.remove('is-open');
    });
});

// Mobile Hamburger Toggle
const hamburgerBtn = document.getElementById('tdh-hamburger-btn');
const navTabsContainer = document.getElementById('nav-tabs');
if (hamburgerBtn && navTabsContainer) {
    hamburgerBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        navTabsContainer.classList.toggle('is-open');
    });

    document.addEventListener('click', (e) => {
        if (!navTabsContainer.contains(e.target) && !hamburgerBtn.contains(e.target)) {
            navTabsContainer.classList.remove('is-open');
        }
    });
}

// Mobile Profile Drawer Handler (Smooth Left Off-Canvas)
const mobileProfileTrigger = document.getElementById('tdh-mobile-profile-trigger');
const profileModal = document.getElementById('tdh-profile-modal');
const profileModalClose = document.getElementById('tdh-profile-modal-close');

function openProfileDrawer() {
    if (profileModal) {
        profileModal.classList.add('is-active');
        document.body.style.overflow = 'hidden';
    }
}

function closeProfileDrawer() {
    if (profileModal) {
        profileModal.classList.remove('is-active');
        document.body.style.overflow = '';
    }
}

if (mobileProfileTrigger && profileModal) {
    mobileProfileTrigger.addEventListener('click', (e) => {
        e.preventDefault();
        openProfileDrawer();
    });

    if (profileModalClose) {
        profileModalClose.addEventListener('click', (e) => {
            e.preventDefault();
            closeProfileDrawer();
        });
    }

    profileModal.addEventListener('click', (e) => {
        if (e.target === profileModal) {
            closeProfileDrawer();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && profileModal.classList.contains('is-active')) {
            closeProfileDrawer();
        }
    });
}

function renderState() {
    const secForms = document.getElementById('section-forms');
    const secBookings = document.getElementById('section-bookings');
    const mainHeader = document.getElementById('tdh-main-header');
    
    if (tekraDashhubState.currentTab === 'all') {
        if (secForms) secForms.style.display = 'flex';
        if (secBookings) secBookings.style.display = 'flex';
        if (mainHeader) mainHeader.style.display = 'block';
    } else if (tekraDashhubState.currentTab === 'forms') {
        if (secForms) secForms.style.display = 'flex';
        if (secBookings) secBookings.style.display = 'none';
        if (mainHeader) mainHeader.style.display = 'none';
    } else if (tekraDashhubState.currentTab === 'bookings') {
        if (secForms) secForms.style.display = 'none';
        if (secBookings) secBookings.style.display = 'flex';
        if (mainHeader) mainHeader.style.display = 'none';
    }
    
    renderFormTable();
    renderBookingTable();
}

// Copy Email Helper Function
function copyEmail() {
    const emailText = document.getElementById('email-text').innerText;
    
    const tempInput = document.createElement('input');
    tempInput.value = emailText;
    document.body.appendChild(tempInput);
    tempInput.select();
    document.execCommand('copy');
    document.body.removeChild(tempInput);

    const copyBtn = document.getElementById('copy-btn');
    const copyText = document.getElementById('copy-text');
    const originalText = copyText.innerText;

    copyText.innerText = 'Copied!';
    copyBtn.style.backgroundColor = 'var(--emerald-50)';
    copyBtn.style.color = 'var(--emerald-700)';
    copyBtn.style.borderColor = 'var(--emerald-200)';

    setTimeout(() => {
        copyText.innerText = originalText;
        copyBtn.style.backgroundColor = '';
        copyBtn.style.color = '';
        copyBtn.style.borderColor = '';
    }, 2000);
}

// Data Fetching Logic for DashHub
document.addEventListener('DOMContentLoaded', () => {
    if (window.tekraDashhubConfig && window.tekraDashhubConfig.apiUrl) {
        fetchFormData();
        fetchBookingData();
    }
});

async function fetchFormData() {
    try {
        const response = await fetch(window.tekraDashhubConfig.apiUrl + 'forms/entries', {
            method: 'GET',
            headers: {
                'X-WP-Nonce': window.tekraDashhubConfig.nonce,
                'Content-Type': 'application/json'
            }
        });
        const data = await response.json();
        
        if (data.success && data.items) {
            tekraDashhubState.forms = data.items;
        } else {
            tekraDashhubState.forms = [];
        }
        
        // Update header badges
        const badge = document.getElementById('badge-forms-count');
        if (badge) badge.innerText = tekraDashhubState.forms.length;
        
        renderFormTable();
    } catch (error) {
        console.error('TDH Fetch Error:', error);
    }
}

function renderFormTable() {
    const tableBody = document.getElementById('forms-table-body');
    if (!tableBody) return;
    
    const totalCount = tekraDashhubState.forms.length;
    const isTruncated = tekraDashhubState.currentTab === 'all' && totalCount > 3;
    const itemsToShow = isTruncated ? tekraDashhubState.forms.slice(0, 3) : tekraDashhubState.forms;
    
    const headerCount = document.getElementById('header-forms-count');
    if (headerCount) headerCount.innerText = itemsToShow.length + ' of ' + totalCount + ' forms';
    
    const viewAllBtn = document.getElementById('btn-view-all-forms');
    if (viewAllBtn) viewAllBtn.style.display = isTruncated ? 'inline-flex' : 'none';
    
    const footerSpan = document.getElementById('footer-forms-count');
    if (footerSpan) {
        footerSpan.innerHTML = isTruncated
            ? 'Showing 3 of ' + totalCount + ' form records <em style="font-style: normal; color: var(--slate-400); font-weight: 400;">(click View All Forms to view complete list)</em>'
            : 'Showing all ' + totalCount + ' form records';
    }

    if (itemsToShow.length === 0) {
        tableBody.innerHTML = '<tr><td colspan="5" class="text-center-cell" style="padding: 2rem; color: var(--slate-500);">No forms found.</td></tr>';
        return;
    }
    
    tableBody.innerHTML = '';
    itemsToShow.forEach(item => {
        tableBody.innerHTML += buildFormRow(item);
    });
}

function formatCountBadge(value, singular, plural) {
    if (!value && value !== 0) return '0 ' + plural;
    let str = value.toString().trim();
    let numMatch = str.match(/\d+/);
    if (!numMatch) return str;
    let n = parseInt(numMatch[0], 10);
    return n.toLocaleString() + ' ' + (n === 1 ? singular : plural);
}

function cleanItemName(name, rawId) {
    if (!name) return 'Untitled';
    let cleaned = name.trim();
    if (rawId) {
        let safeId = rawId.toString().replace(/^(FORM|BOOK|GF|AMELIA|NF|FRM|SSA)-/i, '');
        cleaned = cleaned.replace(new RegExp('\\s*\\(#' + safeId + '\\)$', 'i'), '');
    }
    cleaned = cleaned.replace(/\s*\(\s*#?\d+\s*\)$/, '');
    return cleaned;
}

function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function sanitizeUrl(url) {
    if (!url) return '#';
    const trimmed = String(url).trim();
    if (/^(https?:\/\/|\/)/i.test(trimmed)) {
        return escapeHtml(trimmed);
    }
    return '#';
}

function buildFormRow(item) {
    let rawId = escapeHtml(item.id ? item.id.toString().replace('FORM-', '') : '');
    let formName = escapeHtml(cleanItemName(item.name || 'Unknown Form', rawId));
    let countBadge = escapeHtml(formatCountBadge(item.entire_number, 'Entry', 'Entries'));
    let createdBy = escapeHtml(item.created_by || 'Admin');
    let createdDate = escapeHtml(item.created_date || 'Unknown');
    let actionUrl = sanitizeUrl(item.action_url);
    let actionLabel = escapeHtml(item.action_label || 'View');

    return `
        <tr>
            <td data-label="Form">
                <div class="item-cell">
                    <svg class="icon-md" style="color: var(--indigo-500);" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/></svg>
                    <div>
                        <div class="item-title">${formName}</div>
                        <div class="item-code">FORM-${rawId}</div>
                    </div>
                </div>
            </td>
            <td data-label="Created By">
                <div class="flex-cell" style="color: var(--slate-600);">
                    <svg class="icon-sm" style="color: var(--indigo-500);" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    <span>${createdBy}</span>
                </div>
            </td>
            <td data-label="Date" style="color: var(--slate-500);">
                <div class="flex-cell">
                    <svg class="icon-sm" style="color: var(--slate-400);" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/></svg>
                    <span>${createdDate}</span>
                </div>
            </td>
            <td data-label="Total Entries" class="text-center-cell">
                <span class="badge-pill badge-pill-indigo">
                    ${countBadge}
                </span>
            </td>
            <td data-label="Action" class="text-right-cell">
                <a href="${actionUrl}" target="_blank" rel="noopener noreferrer" class="btn-table-action btn-table-action-indigo" style="text-decoration:none;">
                    <svg class="icon-sm" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0z"/><circle cx="12" cy="12" r="3"/></svg>
                    ${actionLabel}
                </a>
            </td>
        </tr>
    `;
}

async function fetchBookingData() {
    try {
        const response = await fetch(window.tekraDashhubConfig.apiUrl + 'bookings/schedules', {
            method: 'GET',
            headers: {
                'X-WP-Nonce': window.tekraDashhubConfig.nonce,
                'Content-Type': 'application/json'
            }
        });
        const data = await response.json();
        
        if (data.success && data.items) {
            tekraDashhubState.bookings = data.items;
        } else {
            tekraDashhubState.bookings = [];
        }
        
        const badge = document.getElementById('badge-bookings-count');
        if (badge) badge.innerText = tekraDashhubState.bookings.length;
        
        renderBookingTable();
    } catch (error) {
        console.error('TDH Fetch Error:', error);
    }
}

function renderBookingTable() {
    const tableBody = document.getElementById('bookings-table-body');
    if (!tableBody) return;
    
    const totalCount = tekraDashhubState.bookings.length;
    const isTruncated = tekraDashhubState.currentTab === 'all' && totalCount > 3;
    const itemsToShow = isTruncated ? tekraDashhubState.bookings.slice(0, 3) : tekraDashhubState.bookings;
    
    const headerCount = document.getElementById('header-bookings-count');
    if (headerCount) headerCount.innerText = itemsToShow.length + ' of ' + totalCount + ' schedules';
    
    const viewAllBtn = document.getElementById('btn-view-all-bookings');
    if (viewAllBtn) viewAllBtn.style.display = isTruncated ? 'inline-flex' : 'none';
    
    const footerSpan = document.getElementById('footer-bookings-count');
    if (footerSpan) {
        footerSpan.innerHTML = isTruncated
            ? 'Showing 3 of ' + totalCount + ' booking records <em style="font-style: normal; color: var(--slate-400); font-weight: 400;">(click View All Bookings to view complete list)</em>'
            : 'Showing all ' + totalCount + ' booking records';
    }

    if (itemsToShow.length === 0) {
        tableBody.innerHTML = '<tr><td colspan="5" class="text-center-cell" style="padding: 2rem; color: var(--slate-500);">No bookings found.</td></tr>';
        return;
    }
    
    tableBody.innerHTML = '';
    itemsToShow.forEach(item => {
        tableBody.innerHTML += buildBookingRow(item);
    });
}

function buildBookingRow(item) {
    let rawId = escapeHtml(item.id ? item.id.toString().replace('BOOK-', '') : '');
    let bookingName = escapeHtml(cleanItemName(item.name || 'Unknown Booking', rawId));
    let countBadge = escapeHtml(formatCountBadge(item.entire_number, 'Booking', 'Bookings'));
    let createdBy = escapeHtml(item.created_by || 'Staff');
    let createdDate = escapeHtml(item.created_date || 'Unknown');
    let actionUrl = sanitizeUrl(item.action_url);
    let actionLabel = escapeHtml(item.action_label || 'View');

    return `
        <tr>
            <td data-label="Booking">
                <div class="item-cell">
                    <svg class="icon-md" style="color: var(--teal-600);" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/></svg>
                    <div>
                        <div class="item-title">${bookingName}</div>
                        <div class="item-code">BOOK-${rawId}</div>
                    </div>
                </div>
            </td>
            <td data-label="Host">
                <div class="flex-cell" style="color: var(--slate-600);">
                    <svg class="icon-sm" style="color: var(--teal-600);" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    <span>${createdBy}</span>
                </div>
            </td>
            <td data-label="Date" style="color: var(--slate-500);">
                <div class="flex-cell">
                    <svg class="icon-sm" style="color: var(--slate-400);" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    <span>${createdDate}</span>
                </div>
            </td>
            <td data-label="Total Bookings" class="text-center-cell">
                <span class="badge-pill">
                    ${countBadge}
                </span>
            </td>
            <td data-label="Action" class="text-right-cell">
                <a href="${actionUrl}" target="_blank" rel="noopener noreferrer" class="btn-table-action btn-table-action-teal" style="text-decoration:none;">
                    <svg class="icon-sm" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0z"/><circle cx="12" cy="12" r="3"/></svg>
                    ${actionLabel}
                </a>
            </td>
        </tr>
    `;
}

function bindTableSearch(inputId, getItems, tbodyId, buildRow, emptyText, renderDefault) {
    const input = document.getElementById(inputId);
    if (!input) return;

    input.addEventListener('input', () => {
        const q = input.value.trim().toLowerCase();
        if (!q) {
            renderDefault();
            return;
        }

        const tableBody = document.getElementById(tbodyId);
        if (!tableBody) return;

        const filtered = getItems().filter(item =>
            (item.name || '').toLowerCase().includes(q) ||
            (item.created_by || '').toLowerCase().includes(q) ||
            (item.created_date || '').toLowerCase().includes(q)
        );

        if (filtered.length === 0) {
            tableBody.innerHTML = `<tr><td colspan="5" class="text-center-cell" style="padding: 2rem; color: var(--slate-500);">${emptyText}</td></tr>`;
            return;
        }

        tableBody.innerHTML = filtered.map(buildRow).join('');
    });
}

bindTableSearch('form-search', () => tekraDashhubState.forms, 'forms-table-body', buildFormRow, 'No forms found.', renderFormTable);
bindTableSearch('booking-search', () => tekraDashhubState.bookings, 'bookings-table-body', buildBookingRow, 'No bookings found.', renderBookingTable);
})();
