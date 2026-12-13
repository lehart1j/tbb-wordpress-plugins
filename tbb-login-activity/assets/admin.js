(function ($) {
	'use strict';

	var strings = (window.TBBLoginTracker && window.TBBLoginTracker.strings) || {
		noPages: 'No pages recorded for this session.',
		referrer: 'Referrer',
		duration: 'Duration',
		close: 'Close',
		noPreview: 'Preview not available for this resource.',
		error: 'Unable to load session details.',
		loading: 'Loading…'
	};

	var modalInitialized = false;

	function safeText(value) {
		return $('<div>').text(value || '').html();
	}

	function decodeLabel($link) {
		var encoded = $link.attr('data-label');
		if (encoded) {
			try {
				return decodeURIComponent(encoded);
			} catch (err) {
				return $link.text();
			}
		}
		return $link.text();
	}

	function isPreviewable(url) {
		if (!url) {
			return false;
		}

		var parsed;
		try {
			parsed = new URL(url, window.location.origin);
		} catch (err) {
			return false;
		}

		if (parsed.host !== window.location.host || parsed.protocol !== window.location.protocol) {
			return false;
		}

		var path = parsed.pathname || '';

		if (/\/wp-json/i.test(path) || /\.json($|\?)/i.test(path)) {
			return false;
		}

		if (/\.(pdf|zip|csv|xml|txt|docx?|xlsx?|pptx?|mp[34]|wav|avi|mov)$/i.test(path)) {
			return false;
		}

		return true;
	}

	function ensureModal() {
		if (modalInitialized) {
			return $('#tbb-activity-modal');
		}

		var $modal = $(
			'<div id="tbb-activity-modal" class="tbb-activity-modal" role="dialog" aria-modal="true" style="display:none;">' +
				'<div class="tbb-activity-modal__backdrop"></div>' +
				'<div class="tbb-activity-modal__dialog" role="document">' +
					'<button type="button" class="tbb-activity-modal__close" aria-label="' + strings.close + '">×</button>' +
					'<div class="tbb-activity-modal__header"><h3 class="tbb-activity-modal__title"></h3></div>' +
					'<div class="tbb-activity-modal__body">' +
						'<iframe class="tbb-activity-modal__frame" src="about:blank" frameborder="0" loading="lazy"></iframe>' +
					'</div>' +
				'</div>' +
			'</div>'
		);

		$('body').append($modal);
		modalInitialized = true;
		return $modal;
	}

	function openModal(url, label) {
		var $modal = ensureModal();
		var $frame = $modal.find('.tbb-activity-modal__frame');
		var $title = $modal.find('.tbb-activity-modal__title');

		$title.text(label || url);
		$frame.attr('src', url);
		$('body').addClass('tbb-activity-modal-open');
		$modal.fadeIn(150).addClass('is-active');
	}

	function closeModal() {
		var $modal = $('#tbb-activity-modal');
		if (!$modal.length) {
			return;
		}
		$modal.removeClass('is-active').fadeOut(150, function () {
			$modal.find('.tbb-activity-modal__frame').attr('src', 'about:blank');
		});
		$('body').removeClass('tbb-activity-modal-open');
	}

	function renderPageViews(pageviews) {
		if (!pageviews || !pageviews.length) {
			return '<p>' + strings.noPages + '</p>';
		}

		var items = pageviews.map(function (view) {
			var parts = [];

			var visitedAt = view.visited_at_human || view.visited_at;
			if (visitedAt) {
				parts.push('<strong>' + safeText(visitedAt) + '</strong>');
			}

			if (view.url) {
				var rawLabel = view.label ? view.label : view.url;
				var encodedLabel = encodeURIComponent(rawLabel);
				var safeUrl = safeText(view.url);
				var safeLabel = safeText(rawLabel);
				parts.push(
					'<a href="' + safeUrl + '" class="tbb-activity-preview-link" data-label="' + encodedLabel + '">' + safeLabel + '</a>'
				);
			}

			if (view.context) {
				parts.push('<em>(' + safeText(view.context) + ')</em>');
			}

			if (typeof view.duration_human !== 'undefined') {
				parts.push('<span class="tbb-login-tracker__duration">' + safeText(strings.duration) + ': ' + safeText(view.duration_human) + '</span>');
			}

			if (view.referrer) {
				parts.push('<div class="tbb-login-tracker__referrer">' + safeText(strings.referrer) + ': ' + safeText(view.referrer) + '</div>');
			}

			return '<li>' + parts.join(' — ') + '</li>';
		});

		return '<ul>' + items.join('') + '</ul>';
	}

	function renderError(message) {
		return '<p class="notice notice-error"><strong>' + (message || strings.error) + '</strong></p>';
	}

	$(function () {
		var $container = $('.tbb-login-tracker');

		if (!$container.length || typeof TBBLoginTracker === 'undefined') {
			return;
		}

		$container.on('click', '.view-session-pages', function (event) {
			event.preventDefault();

			var $button = $(this);
			var $row = $button.closest('tr');
			var sessionId = $row.data('session-id');
			var $detailsRow = $row.next('.tbb-login-tracker__pages-row');
			var $content = $detailsRow.find('.tbb-login-tracker__pages-content');

			if (!sessionId || !$detailsRow.length) {
				return;
			}

			if ($detailsRow.is(':visible')) {
				$detailsRow.slideUp('fast');
				return;
			}

			$detailsRow.slideDown('fast');

			if ($detailsRow.data('loaded')) {
				return;
			}

			$button.addClass('loading');
			$content.html('<p>' + strings.loading + '</p>');

			$.post(
				TBBLoginTracker.ajaxUrl,
				{
					action: 'tbb_login_tracker_session_details',
					nonce: TBBLoginTracker.nonce,
					session_id: sessionId
				}
			)
				.done(function (response) {
					if (!response || !response.success) {
						$content.html(renderError(response && response.data ? response.data.message : null));
						return;
					}

					$content.html(renderPageViews(response.data.pageviews));
					$detailsRow.data('loaded', true);
				})
				.fail(function () {
					$content.html(renderError());
				})
				.always(function () {
					$button.removeClass('loading');
				});
		});

		$(document).on('click', '.tbb-activity-preview-link', function (event) {
			if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0) {
				return;
			}
			event.preventDefault();

			var $link = $(this);
			var url = $link.attr('href');
			var label = decodeLabel($link);

			if (!isPreviewable(url)) {
				window.open(url, '_blank', 'noopener');
				var $notice = $link.siblings('.tbb-activity-no-preview');
				if (!$notice.length) {
					$link.after('<div class="tbb-activity-no-preview">' + safeText(strings.noPreview) + '</div>');
				}
				return;
			}

			if (url) {
				openModal(url, label);
			}
		});

		$(document).on('click', '.tbb-activity-modal__close', function () {
			closeModal();
		});

		$(document).on('click', '.tbb-activity-modal', function (event) {
			if ($(event.target).is('.tbb-activity-modal, .tbb-activity-modal__backdrop')) {
				closeModal();
			}
		});

		$(document).on('keyup', function (event) {
			if (event.key === 'Escape') {
				closeModal();
			}
		});
	});
})(jQuery);

