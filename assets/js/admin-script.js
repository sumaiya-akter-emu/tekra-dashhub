jQuery(document).ready(function($) {
	'use strict';

	// Clean third-party notices on Tekra DashHub screen
	if ($('.tdh-admin-wrap').length) {
		$('#wpbody-content').children('div.notice, div.updated, div.error, div.is-dismissible, div.update-nag').not('.tdh-admin-wrap').hide();
	}

	function showToast(msg) {

		$('#tdh-toast-message').text(msg);
		$('#tdh-toast').fadeIn(200).delay(2500).fadeOut(300);
	}

	function loadProviderStats() {
		$.ajax({
			url: tekraDashhubAdminData.restUrl + '/forms/entries',
			method: 'GET',
			beforeSend: function(xhr) {
				xhr.setRequestHeader('X-WP-Nonce', tekraDashhubAdminData.nonce);
			},
			success: function(res) {
				if (res.success) {
					$('#tdh-active-form-name').text(res.provider || 'Form System Provider');
					
					if (res.stats) {
						$('#tdh-form-count').text(res.stats.total_forms || 0);
						$('#tdh-form-sync-state').text(res.stats.sync_state || 'Not Active');
					}

					var $icon = $('#tdh-form-status-icon');
					var $banner = $('#tdh-form-status-banner');
					var $notice = $('#tdh-form-notice-msg');

					if (!res.provider || res.stats.sync_state === 'Not Selected') {
						$icon.text('ℹ️').css('background', '#94a3b8');
						$('#tdh-form-sync-state').attr('class', '').css('color', '#64748b');
						$notice.text(res.message).show();
					} else if (!res.is_installed) {
						$icon.text('⚠️').css('background', '#f59e0b');
						$('#tdh-form-sync-state').attr('class', '').css('color', '#dc2626');
						$notice.text(res.message).show();
					} else {
						$icon.text('✓').css({ background: '#10b981', color: '#ffffff' });
						$('#tdh-form-sync-state').attr('class', 'text-green').css('color', '#10b981');
						$notice.hide();
					}
				}
			}
		});
	}

	function loadBookingStats() {
		$.ajax({
			url: tekraDashhubAdminData.restUrl + '/bookings/schedules',
			method: 'GET',
			beforeSend: function(xhr) {
				xhr.setRequestHeader('X-WP-Nonce', tekraDashhubAdminData.nonce);
			},
			success: function(res) {
				if (res.success) {
					$('#tdh-active-booking-name').text(res.provider || 'Booking Provider');
					
					if (res.stats) {
						$('#tdh-booking-count').text(res.stats.total_bookings || 0);
						$('#tdh-booking-sync-state').text(res.stats.sync_state || 'Not Active');
					}

					var $icon = $('#tdh-booking-status-icon');
					var $notice = $('#tdh-booking-notice-msg');

					if (!res.is_installed) {
						$icon.text('⚠️').css('background', '#f59e0b');
						$('#tdh-booking-sync-state').attr('class', '').css('color', '#dc2626');
						$notice.text(res.message).show();
					} else {
						$icon.text('✓').css({ background: '#10b981', color: '#ffffff' });
						$('#tdh-booking-sync-state').attr('class', 'text-green').css('color', '#10b981');
						$notice.hide();
					}
				}
			}
		});
	}

	function saveSettings(data, onSuccess) {
		$.ajax({
			url: tekraDashhubAdminData.restUrl + '/settings',
			method: 'POST',
			beforeSend: function(xhr) {
				xhr.setRequestHeader('X-WP-Nonce', tekraDashhubAdminData.nonce);
			},
			contentType: 'application/json',
			data: JSON.stringify(data),
			success: function(res) {
				if (res.success) {
					showToast(res.message || 'Settings updated & pipeline synchronized!');
					loadProviderStats();
					loadBookingStats();

					// Synchronize portal URL across the admin interface only after successful save
					if (res.portal_url) {
						updateSavedPortalDestination(res.portal_url);
					}
					if (res.settings && res.settings.app_slug) {
						$('#tdh-app-slug').val(res.settings.app_slug);
					}

					if (typeof onSuccess === 'function') {
						onSuccess(res);
					}
				}
			},
			error: function(err) {
				var errMsg = (err && err.responseJSON && err.responseJSON.message)
					? err.responseJSON.message
					: 'Failed to save settings.';
				showToast(errMsg);
				if (typeof onSuccess === 'function') {
					onSuccess(null, errMsg);
				}
			}
		});
	}

	$('#tdh-active-form-select').on('change', function() {
		var val = $(this).val();
		var badgeText = 'Not Selected';
		if (val === 'fluent_form') {
			badgeText = 'Fluent Form';
		} else if (val === 'gravity_forms') {
			badgeText = 'Gravity Forms';
		} else if (val === 'ninja_forms') {
			badgeText = 'Ninja Forms';
		} else if (val === 'formidable_forms') {
			badgeText = 'Formidable Forms';
		}
		$('#tdh-form-header-badge').text(badgeText);
		saveSettings({ active_form_provider: val });
	});

	$('#tdh-active-booking-select').on('change', function() {
		var val = $(this).val();
		var label = 'Fluent Booking Provider';
		var badgeText = 'Fluent Booking';

		if (val === 'bookly') {
			label = 'Bookly Booking Provider';
			badgeText = 'Bookly';
		}

		$('#tdh-active-booking-name').text(label);
		$('#tdh-booking-header-badge').text(badgeText);

		saveSettings({ active_booking_provider: val });
	});

	// Load live stats on initial load
	loadProviderStats();
	loadBookingStats();

	function copyToClipboard(text) {
		if (navigator.clipboard && window.isSecureContext) {
			return navigator.clipboard.writeText(text);
		}
		return new Promise(function(resolve, reject) {
			var $tempInput = $('<input>');
			$('body').append($tempInput);
			$tempInput.val(text).select();
			try {
				var successful = document.execCommand('copy');
				$tempInput.remove();
				if (successful) {
					resolve();
				} else {
					reject(new Error('Copy failed'));
				}
			} catch (err) {
				$tempInput.remove();
				reject(err);
			}
		});
	}

	$('#tdh-copy-shortcode-btn').on('click', function(e) {
		e.preventDefault();
		var text = ($('#tdh-shortcode-text').text() || '[tekra_dashhub]').trim();
		var $btn = $(this);
		copyToClipboard(text).then(function() {
			$btn.text('Copied!');
			showToast('Shortcode copied to clipboard!');
			setTimeout(function() {
				$btn.text('Copy Shortcode');
			}, 2000);
		}).catch(function() {
			showToast('Copy failed. Please select and copy [tekra_dashhub].');
		});
	});

	// WordPress Media Uploader for Custom Profile Avatar
	var avatarMediaFrame;
	$('#tdh-upload-avatar-btn').on('click', function(e) {
		e.preventDefault();

		if (avatarMediaFrame) {
			avatarMediaFrame.open();
			return;
		}

		avatarMediaFrame = wp.media({
			title: 'Select or Upload Personnel Avatar',
			button: {
				text: 'Use this Image'
			},
			multiple: false
		});

		avatarMediaFrame.on('select', function() {
			var attachment = avatarMediaFrame.state().get('selection').first().toJSON();
			var imageUrl = attachment.sizes && attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : attachment.url;
			
			$('#tdh-personnel-avatar-url').val(attachment.url);
			
			var $wrap = $('#tdh-avatar-preview-wrap');
			$wrap.empty().append(
				$('<img>', {
					id: 'tdh-avatar-preview-img',
					src: attachment.url,
					alt: 'Avatar Preview'
				}).css({
					width: '100%',
					height: '100%',
					objectFit: 'cover'
				})
			);
			$('#tdh-remove-avatar-btn').show();
		});

		avatarMediaFrame.open();
	});

	// Remove avatar button
	$('#tdh-remove-avatar-btn').on('click', function(e) {
		e.preventDefault();
		$('#tdh-personnel-avatar-url').val('');
		$('#tdh-avatar-preview-wrap').html('<span id="tdh-avatar-preview-placeholder" style="font-size:28px;">👤</span>');
		$(this).hide();
	});

	// Dynamic vs Manual Profile Field Interactive Display Helpers
	// Segmented Pill Switcher Handler (Idea 1)
	function applyFieldMode(fieldKey, mode) {
		var $hiddenInput = $('#tdh-mode-' + fieldKey);
		$hiddenInput.val(mode);

		var $ctrl = $('.tdh-seg-ctrl[data-field="' + fieldKey + '"]');
		$ctrl.find('.tdh-seg-btn').removeClass('active');
		$ctrl.find('.tdh-seg-btn[data-mode="' + mode + '"]').addClass('active');

		var $hintWrap   = $('#tdh-dynamic-hint-' + fieldKey);
		var $manualWrap = $('#tdh-manual-wrap-' + fieldKey);
		var $noticeWrap = $('#tdh-hidden-notice-' + fieldKey);

		if (mode === 'dynamic') {
			$noticeWrap.slideUp(150);
			$manualWrap.slideUp(150);
			$hintWrap.slideDown(180);
		} else if (mode === 'custom') {
			$noticeWrap.slideUp(150);
			$hintWrap.slideUp(150);
			$manualWrap.slideDown(180);
		} else { // hidden
			$hintWrap.slideUp(150);
			$manualWrap.slideUp(150);
			$noticeWrap.slideDown(180);
		}
	}

	$(document).on('click', '.tdh-seg-btn', function(e) {
		e.preventDefault();
		var $btn = $(this);
		var mode = $btn.data('mode');
		var fieldKey = $btn.closest('.tdh-seg-ctrl').data('field');
		if (fieldKey && mode) {
			applyFieldMode(fieldKey, mode);
		}
	});

	// Save Appearance & Profile settings
	$('#tdh-save-appearance-btn').on('click', function(e) {
		e.preventDefault();
		var $btn = $(this);
		$btn.text('Saving...');
		
		var modeAvatar   = $('#tdh-mode-avatar').val() || 'dynamic';
		var modeName     = $('#tdh-mode-name').val() || 'dynamic';
		var modeRole     = $('#tdh-mode-role').val() || 'custom';
		var modeEmail    = $('#tdh-mode-email').val() || 'dynamic';
		var modeLocation = $('#tdh-mode-location').val() || 'custom';
		var modeJoined   = $('#tdh-mode-joined').val() || 'dynamic';
		var modeBio      = $('#tdh-mode-bio').val() || 'dynamic';

		var dynamicAvatar   = (modeAvatar === 'dynamic');
		var dynamicName     = (modeName === 'dynamic');
		var dynamicRole     = (modeRole === 'dynamic');
		var dynamicEmail    = (modeEmail === 'dynamic');
		var dynamicLocation = (modeLocation === 'dynamic');
		var dynamicJoined   = (modeJoined === 'dynamic');
		var dynamicBio      = (modeBio === 'dynamic');

		var showAvatar      = (modeAvatar !== 'hidden');
		var showName        = (modeName !== 'hidden');
		var showRole        = (modeRole !== 'hidden');
		var showEmail       = (modeEmail !== 'hidden');
		var showLocation    = (modeLocation !== 'hidden');
		var showJoined      = (modeJoined !== 'hidden');
		var showBio         = (modeBio !== 'hidden');

		var showProfile     = $('#tdh-toggle-show-profile').is(':checked');

		var data = {
			hub_main_title: $('#tdh-hub-main-title').val(),
			hub_subtitle: $('#tdh-hub-subtitle').val(),
			form_section_title: $('#tdh-form-section-title').val(),
			form_section_desc: $('#tdh-form-section-desc').val(),
			booking_section_title: $('#tdh-booking-section-title').val(),
			booking_section_desc: $('#tdh-booking-section-desc').val(),
			show_personnel_profile: showProfile,
			dynamic_avatar: dynamicAvatar,
			dynamic_name: dynamicName,
			dynamic_role: dynamicRole,
			dynamic_email: dynamicEmail,
			dynamic_location: dynamicLocation,
			dynamic_joined: dynamicJoined,
			dynamic_bio: dynamicBio,
			show_avatar: showAvatar,
			show_name: showName,
			show_role: showRole,
			show_email: showEmail,
			show_location: showLocation,
			show_joined: showJoined,
			show_bio: showBio,
			// Backward compatibility mapping for override_* keys
			override_avatar: !dynamicAvatar,
			override_name: !dynamicName,
			override_role: !dynamicRole,
			override_email: !dynamicEmail,
			override_location: !dynamicLocation,
			override_joined: !dynamicJoined,
			override_bio: !dynamicBio,
			personnel_name: $('#tdh-personnel-name').val(),
			personnel_role: $('#tdh-personnel-role').val(),
			personnel_email: $('#tdh-personnel-email').val(),
			personnel_location: $('#tdh-personnel-location').val(),
			personnel_joined: $('#tdh-personnel-joined').val(),
			personnel_bio: $('#tdh-personnel-bio').val(),
			personnel_avatar_url: $('#tdh-personnel-avatar-url').val(),
			primary_color: $('#tdh-primary-color').val(),
			header_bg_color: $('#tdh-header-bg-color').val(),
			header_text_color: $('#tdh-header-text-color').val(),
			sidebar_active_bg: $('#tdh-sidebar-active-bg').val(),
			sidebar_active_color: $('#tdh-sidebar-active-color').val(),
			logo_height: parseInt($('#tdh-logo-height').val(), 10) || 34,
			restricted_title: $('#tdh-restricted-title').val(),
			restricted_message: $('#tdh-restricted-message').val(),
			restricted_bg_color: $('#tdh-restricted-bg-color').val(),
			restricted_card_bg: $('#tdh-restricted-card-bg').val(),
			restricted_text_color: $('#tdh-restricted-text-color').val(),
			restricted_btn_color: $('#tdh-restricted-btn-color').val(),
			restricted_login_btn_text_color: $('#tdh-restricted-login-btn-text-color').val(),
			restricted_home_btn_bg: $('#tdh-restricted-home-btn-bg').val(),
			restricted_home_btn_text_color: $('#tdh-restricted-home-btn-text-color').val(),
			restricted_show_icon: $('#tdh-restricted-show-icon').is(':checked'),
			restricted_icon_color: $('#tdh-restricted-icon-color').val(),
			restricted_icon_bg: $('#tdh-restricted-icon-bg').val(),
			restricted_show_login_btn: $('#tdh-restricted-show-login').is(':checked'),
			restricted_login_btn_text: $('#tdh-restricted-login-text').val(),
			restricted_login_btn_url: $('#tdh-restricted-login-url').val(),
			restricted_show_home_btn: $('#tdh-restricted-show-home').is(':checked'),
			restricted_home_btn_text: $('#tdh-restricted-home-text').val(),
			restricted_home_btn_url: $('#tdh-restricted-home-url').val()
		};

		saveSettings(data, function() {
			$btn.text('Save Appearance & Profile');
		});
	});

	// Master Profile Toggle Listener
	$('#tdh-toggle-show-profile').on('change', function() {
		var isChecked = $(this).is(':checked');
		$('#tdh-profile-status-pill').text(isChecked ? 'Visible' : 'Hidden');
		if (isChecked) {
			$('#tdh-profile-status-pill').removeClass('tdh-pill-muted');
		} else {
			$('#tdh-profile-status-pill').addClass('tdh-pill-muted');
		}
	});

	// Logo Height Range & Number Sync
	$('#tdh-logo-height').on('input change', function() {
		var val = $(this).val();
		$('#tdh-logo-height-num').val(val);
		$('#tdh-logo-height-val').text(val + 'px');
	});

	$('#tdh-logo-height-num').on('input change', function() {
		var val = parseInt($(this).val(), 10);
		if (val >= 18 && val <= 80) {
			$('#tdh-logo-height').val(val);
			$('#tdh-logo-height-val').text(val + 'px');
		}
	});

	// Portal Slug Helpers & Event Listeners
	var homeUrl = (tekraDashhubAdminData && tekraDashhubAdminData.homeUrl) ? tekraDashhubAdminData.homeUrl : (window.location.origin + '/');
	var defaultSlug = (tekraDashhubAdminData && tekraDashhubAdminData.defaultSlug) ? tekraDashhubAdminData.defaultSlug : 'tekra-dashhub';

	function formatSlug(raw) {
		if (!raw) return '';
		return raw.toLowerCase()
			.replace(/[^a-z0-9\-]/g, '-')
			.replace(/-+/g, '-')
			.replace(/^-+|-+$/g, '');
	}

	function updateSavedPortalDestination(savedUrl) {
		if (!savedUrl) return;
		$('#tdh-header-preview-btn').attr('href', savedUrl);
		$('#tdh-live-portal-link').attr('href', savedUrl).text(savedUrl);
		$('#tdh-open-portal-btn').attr('href', savedUrl);

		// Flash subtle green confirmation state
		var $card = $('.tdh-portal-preview-card');
		$card.addClass('tdh-highlight-updated');
		setTimeout(function() {
			$card.removeClass('tdh-highlight-updated');
		}, 1600);
	}

	// Auto-restore default slug if user clears and leaves field empty
	$('#tdh-app-slug').on('blur', function() {
		var val = $(this).val().trim();
		if (!val) {
			$(this).val(defaultSlug);
		}
	});

	// Reset to Default button
	$('#tdh-reset-slug-btn').on('click', function(e) {
		e.preventDefault();
		$('#tdh-app-slug').val(defaultSlug);
		submitPortalSlug();
	});

	// Save Advanced Settings (Portal URL)
	function submitPortalSlug() {
		var $btn = $('#tdh-save-advanced-btn');
		var rawSlug = $('#tdh-app-slug').val().trim();
		var cleanSlug = formatSlug(rawSlug);

		if (!cleanSlug) {
			cleanSlug = defaultSlug;
		}
		$('#tdh-app-slug').val(cleanSlug);

		var $errorBox = $('#tdh-slug-error-box');
		$errorBox.hide().text('');

		var originalText = $btn.text();
		$btn.prop('disabled', true).text('Saving URL...');

		saveSettings({ app_slug: cleanSlug }, function(res, errMsg) {
			$btn.prop('disabled', false).text(originalText);
			if (!res && errMsg) {
				$errorBox.text(errMsg).stop(true, true).fadeIn(150);
			}
		});
	}

	$('#tdh-app-slug').on('input', function() {
		$('#tdh-slug-error-box').hide().text('');
	});

	$('#tdh-save-advanced-btn').on('click', function(e) {
		e.preventDefault();
		submitPortalSlug();
	});

	// Support pressing Enter inside the slug input field
	$('#tdh-app-slug').on('keydown', function(e) {
		if (e.key === 'Enter') {
			e.preventDefault();
			submitPortalSlug();
		}
	});

	// Copy full portal URL button
	$('#tdh-copy-portal-url-btn').on('click', function(e) {
		e.preventDefault();
		var url = $('#tdh-live-portal-link').text().trim();
		var $btn = $(this);
		copyToClipboard(url).then(function() {
			var orig = $btn.html();
			$btn.html('✓ Copied!');
			showToast('Portal URL copied to clipboard!');
			setTimeout(function() {
				$btn.html(orig);
			}, 2000);
		}).catch(function() {
			showToast('Failed to copy URL.');
		});
	});

	// Copy shortcode button
	$('#tdh-copy-shortcode-btn').on('click', function(e) {
		e.preventDefault();
		var code = $('#tdh-shortcode-text').text().trim();
		var $btn = $(this);
		copyToClipboard(code).then(function() {
			var orig = $btn.html();
			$btn.html('✓ Copied!');
			showToast('Shortcode copied to clipboard!');
			setTimeout(function() {
				$btn.html(orig);
			}, 2000);
		}).catch(function() {
			showToast('Failed to copy shortcode.');
		});
	});

	// Tab Navigation Logic
	$('.tdh-tab-btn').on('click', function(e) {
		e.preventDefault();
		
		var $btn = $(this);
		var targetId = $btn.attr('data-target');
		
		// Update buttons
		$('.tdh-tab-btn').removeClass('active');
		$btn.addClass('active');
		
		// Update contents
		$('.tdh-tab-content').hide();
		$('#' + targetId).show();
	});

	// Integration Cards Collapsible Toggle
	$('.tdh-card-toggle').on('click', function(e) {
		e.preventDefault();
		var $card = $(this).closest('.tdh-collapsible-card');
		var targetId = $(this).attr('data-target');
		var $body = $('#' + targetId);

		$card.toggleClass('open');
		$body.slideToggle(250);
	});

	// Accordion Logic
	$('.tdh-accordion-header').on('click', function() {
		var $accordion = $(this).closest('.tdh-accordion');
		var $content = $accordion.find('.tdh-accordion-content');
		
		$accordion.toggleClass('open');
		$content.slideToggle(200);
	});

	// Color Circle Sync Logic
	$('.tdh-hidden-color-input').on('input', function() {
		var color = $(this).val();
		$(this).siblings('.tdh-color-circle').css('background-color', color);
	});
});


