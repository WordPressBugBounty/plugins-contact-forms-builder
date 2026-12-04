/**
 * Contact Form WpDevArt - front-end script.
 *
 * Sends the forms with AJAX, refreshes the math captcha and handles the
 * cancel button and the redirect after a successful submission.
 */
(function ($) {
	'use strict';

	var settings = window.wpdaFormSettings || {};
	var ajaxUrl = settings.ajaxUrl || '';

	// Gets a new captcha challenge for every captcha field of a form, so that each
	// visitor gets their own challenge even when the page comes from a cache.
	function refreshCaptcha($form) {
		var formId = $form.attr('data-wpda-form');
		if (!ajaxUrl || !formId || !$form.find('[data-wpda-captcha-field]').length) {
			return;
		}
		$.ajax({
			url: ajaxUrl,
			method: 'POST',
			dataType: 'json',
			cache: false,
			data: { action: 'wpda_form_captcha', form_id: formId }
		}).done(function (response) {
			if (!response || !response.success || !response.data) {
				return;
			}
			$.each(response.data, function (fieldId, challenge) {
				var $field = $form.find('[data-wpda-captcha-field="' + parseInt(fieldId, 10) + '"]');
				if (!$field.length || !challenge) {
					return;
				}
				$field.find('.wpda-captcha-question').text(challenge.question);
				$field.find('input[name="wpda_captcha_token[' + parseInt(fieldId, 10) + ']"]').val(challenge.token);
				$field.find('input[name="wpda_captcha_answer[' + parseInt(fieldId, 10) + ']"]').val('');
			});
		});
	}

	// Follows the redirect set in the form settings after a successful submission.
	function followRedirect($container) {
		var $redirect = $container.find('.wpda-form-redirect[data-wpda-redirect]').first();
		if (!$redirect.length) {
			return false;
		}
		var url = String($redirect.attr('data-wpda-redirect') || '');
		if (/^https?:\/\//i.test(url) || url.charAt(0) === '/') {
			window.location.href = url;
			return true;
		}
		return false;
	}

	function showResponse($form, html) {
		var formId = $form.attr('data-wpda-form');
		var $messages = $('#frontend_form_messages_' + formId);
		$messages.html(html);

		if ($messages.find('.successmsg_').length) {
			$messages.find('.successmsg_').removeClass('successmsg_');
			if (followRedirect($messages)) {
				return;
			}
			if ($form[0]) {
				// The Reset button is named "reset", which hides form.reset(): call the original method.
				window.HTMLFormElement.prototype.reset.call($form[0]);
			}
			setTimeout(function () {
				$messages.find('.success_message').fadeOut();
			}, 5000);
		}
		refreshCaptcha($form);
	}

	$(function () {
		var $forms = $('form.wpdevart-forms[data-wpda-form]');

		// Date picker.
		if ($.fn.datetimepicker) {
			$('.date-picker').datetimepicker({
				timepicker: false,
				format: 'd/m/Y',
				formatDate: 'Y/m/d'
			});
		}

		// Submit button position in the inline skins.
		$('.wpdevart-forms').each(function () {
			var $this = $(this);
			if (/(^|\s)[a-z]+_inline(_small|_medium|_large)?-skin(\s|$)/.test($this.attr('class') || '')) {
				var $input = $this.find('.wpdevart-input-field > .input-text').first();
				if ($input.length) {
					$this.find("button[name='btn_send_form_email']").css('margin-left', ($input.position().left + 2) + 'px');
				}
			}
		});

		// Loader position.
		$("button[name='btn_send_form_email']").each(function () {
			$(this).parent().find('.form-loader').css('padding-top', $(this).css('padding-top'));
		});

		// A new captcha challenge for this visitor.
		$forms.each(function () {
			refreshCaptcha($(this));
		});

		// A redirect returned by a submission sent without JavaScript.
		followRedirect($(document.body));
	});

	// Do not send the form when Enter is pressed in a single line field.
	$(document).on('keypress', 'form.wpdevart-forms[data-wpda-form] :input:not(textarea)', function (event) {
		return event.keyCode !== 13;
	});

	// Send the form with AJAX.
	$(document).on('submit', 'form.wpdevart-forms[data-wpda-form]', function (event) {
		var $form = $(this);
		if (!ajaxUrl || typeof window.FormData === 'undefined') {
			return true; // Normal submission.
		}
		event.preventDefault();

		var formId = $form.attr('data-wpda-form');
		var data = new window.FormData(this);
		data.append('btn_send_form_email', '1');
		data.append('process_ajax', '1');
		data.append('atts', JSON.stringify({ id: formId }));
		data.append('action', 'get_post_information');

		var $loader = $('#loader-icon-' + formId).show();
		var $button = $form.find("button[name='btn_send_form_email']").prop('disabled', true);

		$.ajax({
			url: ajaxUrl,
			method: 'POST',
			data: data,
			processData: false,
			contentType: false,
			dataType: 'html'
		}).done(function (html) {
			try {
				showResponse($form, html);
			} catch (e) {
				refreshCaptcha($form);
			}
		}).fail(function () {
			var $messages = $('#frontend_form_messages_' + formId);
			$messages.empty().append($('<div class="failure_message reply_msg"></div>').text(settings.errorText || 'Error'));
			refreshCaptcha($form);
		}).always(function () {
			$loader.hide();
			$button.prop('disabled', false);
		});
		return false;
	});

	// Cancel button.
	$(document).on('click', '.wpda-form-cancel[data-wpda-cancel-url]', function () {
		var url = String($(this).attr('data-wpda-cancel-url') || '');
		if (url && url !== '#' && (/^https?:\/\//i.test(url) || url.charAt(0) === '/')) {
			window.location.href = url;
		}
		return false;
	});

	// Labels of the floating label skins.
	$(document).on('focusin', '.wpdevart-input-field .input-field-inner input, .date-picker', function () {
		$(this).parent().parent().find('label').addClass('active');
		$(this).css('text-indent', '0px');
	});
	$(document).on('focusout', '.wpdevart-input-field .input-field-inner input, .date-picker', function () {
		var value = $(this).val();
		if (value === '' || ($(this).closest('.input-number').length && Number(value) === 0)) {
			$(this).parent().parent().find('label').removeClass('active');
		}
	});
	$(document).on('focusin', '.wpdevart-textarea textarea', function () {
		$(this).parent().find('label').addClass('active');
		$(this).css('text-indent', '0px');
	});
	$(document).on('focusout', '.wpdevart-textarea textarea', function () {
		if ($(this).val() === '') {
			$(this).parent().find('label').removeClass('active');
		}
	});
})(jQuery);

// Shows the name of the chosen file next to a custom upload button.
function readURLImage(input) {
	var $upload = jQuery(input);
	var fileName = String($upload.val() || '').split('\\').pop();
	$upload.parent().find('.file-upload-btn + span').text(input.files && input.files[0] ? fileName : '');
}
