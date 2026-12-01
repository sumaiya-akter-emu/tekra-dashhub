jQuery(document).ready(function($) {
	'use strict';

	var formsData = [];
	var bookingsData = [];

    const svgForm = '<svg class="icon-md" style="color: var(--indigo-500);" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/></svg>';
    const svgUserForm = '<svg class="icon-sm" style="color: var(--indigo-500);" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>';
    const svgCalendarForm = '<svg class="icon-sm" style="color: var(--slate-400);" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/></svg>';
    const svgEye = '<svg class="icon-sm" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0z"/><circle cx="12" cy="12" r="3"/></svg>';
    
    const svgBooking = '<svg class="icon-md" style="color: var(--teal-600);" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/></svg>';
    const svgUserBooking = '<svg class="icon-sm" style="color: var(--teal-600);" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>';
    const svgClockBooking = '<svg class="icon-sm" style="color: var(--slate-400);" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>';


	function formatCountBadge(value, singular, plural) {
		if (!value && value !== 0) return '0 ' + plural;
		var str = value.toString().trim();
		var numMatch = str.match(/\d+/);
		if (!numMatch) return str;
		var n = parseInt(numMatch[0], 10);
		return n.toLocaleString() + ' ' + (n === 1 ? singular : plural);
	}

	function cleanItemName(name, rawId) {
		if (!name) return 'Untitled';
		var cleaned = name.trim();
		if (rawId) {
			var safeId = rawId.toString().replace(/^(FORM|BOOK|GF|AMELIA|NF|FRM|SSA)-/i, '');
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
		var trimmed = String(url).trim();
		if (/^(https?:\/\/|\/)/i.test(trimmed)) {
			return escapeHtml(trimmed);
		}
		return '#';
	}

	function renderFormRows(items, message) {
		var $tbody = $('#tdh-forms-tbody');
		$tbody.empty();

		if (!items || items.length === 0) {
			var msg = escapeHtml(message || 'No form records found.');
			var html = '<tr><td colspan="5" style="text-align:center; padding: 2rem;">' +
				'<div style="color: var(--slate-500);">' +
					'<p>' + msg + '</p>' +
				'</div>' +
			'</td></tr>';
			$tbody.append(html);
			return;
		}

		items.forEach(function(item) {
			var actionUrl = sanitizeUrl(item.action_url);
			var actionLabel = escapeHtml(item.action_label || 'View');
			var actionBtnHtml = item.action_url ? 
				'<a href="' + actionUrl + '" target="_blank" rel="noopener noreferrer" class="btn-table-action btn-table-action-indigo" style="text-decoration:none;">' + svgEye + ' ' + actionLabel + '</a>' : 
				'<button class="btn-table-action btn-table-action-indigo">' + svgEye + ' ' + actionLabel + '</button>';

			var displayName = escapeHtml(cleanItemName(item.name, item.id));
			var badgeText = escapeHtml(formatCountBadge(item.entire_number, 'Entry', 'Entries'));
			var itemId = escapeHtml(item.id);
			var createdBy = escapeHtml(item.created_by || '');
			var createdDate = escapeHtml(item.created_date || '');

			var html = '<tr>' +
				'<td data-label="Form">' +
                    '<div class="item-cell">' +
                        svgForm +
                        '<div>' +
                            '<div class="item-title">' + displayName + '</div>' +
                            '<div class="item-code">' + itemId + '</div>' +
                        '</div>' +
                    '</div>' +
                '</td>' +
				'<td data-label="Created By">' +
                    '<div class="flex-cell" style="color: var(--slate-600);">' +
                        svgUserForm +
                        '<span>' + createdBy + '</span>' +
                    '</div>' +
                '</td>' +
				'<td data-label="Date" style="color: var(--slate-500);">' +
                    '<div class="flex-cell">' +
                        svgCalendarForm +
                        '<span>' + createdDate + '</span>' +
                    '</div>' +
                '</td>' +
				'<td data-label="Total Entries" class="text-center-cell">' +
                    '<span class="badge-pill">' +
                        badgeText +
                    '</span>' +
                '</td>' +
				'<td data-label="Action" class="text-right-cell">' + actionBtnHtml + '</td>' +
			'</tr>';
			$tbody.append(html);
		});
	}

	function renderBookingRows(items, message) {
		var $tbody = $('#tdh-bookings-tbody');
		$tbody.empty();

		if (!items || items.length === 0) {
			var msg = escapeHtml(message || 'No booking records found.');
			var html = '<tr><td colspan="5" style="text-align:center; padding: 2rem;">' +
				'<div style="color: var(--slate-500);">' +
					'<p>' + msg + '</p>' +
				'</div>' +
			'</td></tr>';
			$tbody.append(html);
			return;
		}

		items.forEach(function(item) {
			var actionUrl = sanitizeUrl(item.action_url);
			var actionLabel = escapeHtml(item.action_label || 'View');
			var actionBtnHtml = item.action_url ? 
				'<a href="' + actionUrl + '" target="_blank" rel="noopener noreferrer" class="btn-table-action btn-table-action-teal" style="text-decoration:none;">' + svgEye + ' ' + actionLabel + '</a>' : 
				'<button class="btn-table-action btn-table-action-teal">' + svgEye + ' ' + actionLabel + '</button>';

			var displayName = escapeHtml(cleanItemName(item.name, item.id));
			var badgeText = escapeHtml(formatCountBadge(item.entire_number, 'Booking', 'Bookings'));
			var itemId = escapeHtml(item.id);
			var createdBy = escapeHtml(item.created_by || '');
			var createdDate = escapeHtml(item.created_date || '');

			var html = '<tr>' +
				'<td data-label="Booking">' +
                    '<div class="item-cell">' +
                        svgBooking +
                        '<div>' +
                            '<div class="item-title">' + displayName + '</div>' +
                            '<div class="item-code">' + itemId + '</div>' +
                        '</div>' +
                    '</div>' +
                '</td>' +
				'<td data-label="Host">' +
                    '<div class="flex-cell" style="color: var(--slate-600);">' +
                        svgUserBooking +
                        '<span>' + createdBy + '</span>' +
                    '</div>' +
                '</td>' +
				'<td data-label="Date" style="color: var(--slate-500);">' +
                    '<div class="flex-cell">' +
                        svgClockBooking +
                        '<span>' + createdDate + '</span>' +
                    '</div>' +
                '</td>' +
				'<td data-label="Total Bookings" class="text-center-cell">' +
                    '<span class="badge-pill">' +
                        badgeText +
                    '</span>' +
                '</td>' +
				'<td data-label="Action" class="text-right-cell">' + actionBtnHtml + '</td>' +
			'</tr>';
			$tbody.append(html);
		});
	}

	var currentTab = 'all';

	function updateFormView() {
		var totalCount = formsData.length;
		var displayItems = formsData;

		if (currentTab === 'all') {
			displayItems = formsData.slice(0, 3);
			if (totalCount > 3) {
				$('#tdh-form-count-badge .count-val').text('3 of ' + totalCount);
				$('#tdh-form-view-all-btn').show();
				$('#tdh-form-footer-text').html('Showing 3 of ' + totalCount + ' form records <em style="font-style: normal; color: var(--slate-400); font-weight: 400;">(click View All Forms to view complete list)</em>');
			} else {
				$('#tdh-form-count-badge .count-val').text(totalCount);
				$('#tdh-form-view-all-btn').hide();
				$('#tdh-form-footer-text').html('Showing all ' + totalCount + ' form records');
			}
		} else {
			$('#tdh-form-count-badge .count-val').text(totalCount);
			$('#tdh-form-view-all-btn').hide();
			$('#tdh-form-footer-text').html('Showing all ' + totalCount + ' form records');
		}

		$('#tdh-tab-forms-count').text(totalCount);
		renderFormRows(displayItems);
	}

	function updateBookingView() {
		var totalCount = bookingsData.length;
		var displayItems = bookingsData;

		if (currentTab === 'all') {
			displayItems = bookingsData.slice(0, 3);
			if (totalCount > 3) {
				$('#tdh-booking-count-badge .count-val').text('3 of ' + totalCount);
				$('#tdh-booking-view-all-btn').show();
				$('#tdh-booking-footer-text').html('Showing 3 of ' + totalCount + ' booking records <em style="font-style: normal; color: var(--slate-400); font-weight: 400;">(click View All Bookings to view complete list)</em>');
			} else {
				$('#tdh-booking-count-badge .count-val').text(totalCount);
				$('#tdh-booking-view-all-btn').hide();
				$('#tdh-booking-footer-text').html('Showing all ' + totalCount + ' booking records');
			}
		} else {
			$('#tdh-booking-count-badge .count-val').text(totalCount);
			$('#tdh-booking-view-all-btn').hide();
			$('#tdh-booking-footer-text').html('Showing all ' + totalCount + ' booking records');
		}

		$('#tdh-tab-bookings-count').text(totalCount);
		renderBookingRows(displayItems);
	}

	function fetchEntries() {
		var ajaxHeaders = tekraDashhubFrontendData.nonce ? { 'X-WP-Nonce': tekraDashhubFrontendData.nonce } : {};

		// Fetch Form Entries
		$.ajax({
			url: tekraDashhubFrontendData.restUrl + '/forms/entries',
			method: 'GET',
			headers: ajaxHeaders,
			success: function(res) {
				if (res.success) {
					formsData = res.items || [];
					updateFormView();
					if (formsData.length === 0) {
						renderFormRows([], res.message);
					}
				}
			}
		});

		// Fetch Booking Entries
		$.ajax({
			url: tekraDashhubFrontendData.restUrl + '/bookings/schedules',
			method: 'GET',
			headers: ajaxHeaders,
			success: function(res) {
				if (res.success && res.items) {
					bookingsData = res.items || [];
					updateBookingView();
					if (bookingsData.length === 0) {
						renderBookingRows([], res.message);
					}
				}
			}
		});
	}

	// Tab Navigation Handler
	$('.tdh-tab-btn').on('click', function() {
		$('.tdh-tab-btn').removeClass('active-tab');
		$(this).addClass('active-tab');

		currentTab = $(this).data('tab');
		if (currentTab === 'all') {
			$('#tdh-form-section, #tdh-booking-section').fadeIn(200);
			$('#tdh-main-header').show();
		} else if (currentTab === 'forms') {
			$('#tdh-form-section').fadeIn(200);
			$('#tdh-booking-section').hide();
			$('#tdh-main-header').hide();
		} else if (currentTab === 'bookings') {
			$('#tdh-booking-section').fadeIn(200);
			$('#tdh-form-section').hide();
			$('#tdh-main-header').hide();
		}

		updateFormView();
		updateBookingView();
	});

	// View All Buttons Handler -> Switch Tabs
	$('#tdh-form-view-all-btn').on('click', function(e) {
		e.preventDefault();
		$('.tdh-tab-btn[data-tab="forms"]').trigger('click');
	});

	$('#tdh-booking-view-all-btn').on('click', function(e) {
		e.preventDefault();
		$('.tdh-tab-btn[data-tab="bookings"]').trigger('click');
	});

	// Mobile Hamburger Toggle
	$('#tdh-hamburger-btn').on('click', function(e) {
		e.stopPropagation();
		$('#nav-tabs').toggleClass('is-open');
	});

	// Auto-close hamburger menu on tab select
	$('.tdh-tab-btn').on('click', function() {
		$('#nav-tabs').removeClass('is-open');
	});

	// Close hamburger menu when clicking outside
	$(document).on('click', function(e) {
		if (!$(e.target).closest('#nav-tabs, #tdh-hamburger-btn').length) {
			$('#nav-tabs').removeClass('is-open');
		}
	});

	// Mobile Profile Drawer Handler (Smooth Left Off-Canvas)
	function openProfileDrawer() {
		$('#tdh-profile-modal').addClass('is-active');
		$('body').css('overflow', 'hidden');
	}

	function closeProfileDrawer() {
		$('#tdh-profile-modal').removeClass('is-active');
		$('body').css('overflow', '');
	}

	$('#tdh-mobile-profile-trigger').on('click', function(e) {
		e.preventDefault();
		openProfileDrawer();
	});

	$('#tdh-profile-modal-close').on('click', function(e) {
		e.preventDefault();
		closeProfileDrawer();
	});

	$('#tdh-profile-modal').on('click', function(e) {
		if ($(e.target).is('#tdh-profile-modal')) {
			closeProfileDrawer();
		}
	});

	$(document).on('keydown', function(e) {
		if (e.key === 'Escape' && $('#tdh-profile-modal').hasClass('is-active')) {
			closeProfileDrawer();
		}
	});

	// Search Filters
	$('#tdh-form-search').on('input', function() {
		var q = $(this).val().toLowerCase();
		var filtered = formsData.filter(function(item) {
			return item.name.toLowerCase().indexOf(q) !== -1 ||
			       item.created_by.toLowerCase().indexOf(q) !== -1 ||
			       item.created_date.toLowerCase().indexOf(q) !== -1;
		});
		renderFormRows(filtered);
	});

	$('#tdh-booking-search').on('input', function() {
		var q = $(this).val().toLowerCase();
		var filtered = bookingsData.filter(function(item) {
			return item.name.toLowerCase().indexOf(q) !== -1 ||
			       item.created_by.toLowerCase().indexOf(q) !== -1 ||
			       item.created_date.toLowerCase().indexOf(q) !== -1;
		});
		renderBookingRows(filtered);
	});

	// Initial Load
	fetchEntries();
});

window.tekraDashhubCopyEmail = function(btn) {
	var emailText = btn.getAttribute('data-copy');
	var tempInput = document.createElement('input');
	tempInput.value = emailText;
	document.body.appendChild(tempInput);
	tempInput.select();
	document.execCommand('copy');
	document.body.removeChild(tempInput);

	var span = btn.querySelector('span');
	if (!span) return;
	var originalText = span.innerText;
	span.innerText = 'Copied!';

	btn.style.backgroundColor = 'var(--emerald-50)';
	btn.style.color = 'var(--emerald-700)';
	btn.style.borderColor = 'var(--emerald-200)';

	setTimeout(function() {
		span.innerText = originalText;
		btn.style.backgroundColor = '';
		btn.style.color = '';
		btn.style.borderColor = '';
	}, 2000);
};
