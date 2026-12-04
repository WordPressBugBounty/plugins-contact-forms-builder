/**
 * Contact Form WpDevArt - front-end list of submissions ([wpdevart_forms_submissions]).
 *
 * Deleting a submission is only possible for users the server allowed to edit the
 * list: the list then carries a nonce (data-wpda-nonce) that the server checks.
 */
(function ($) {
	'use strict';

	var settings = window.wpdaFormSubmissions || {};

	$(function () {
		// Message after a submission was updated.
		$('.wpdevart-forms-submission-template[data-wpda-updated="1"]').each(function () {
			var $modal = $('#submissions_updated_modal');
			if ($modal.length && $.fn.modal) {
				$modal.modal('show');
				setTimeout(function () { $modal.modal('hide'); }, 2000);
			}
		});

		if ($.fn.datetimepicker) {
			$('.wpdevart_edit_submission_form_popup .date-picker').datetimepicker({
				timepicker: false,
				format: 'd/m/Y',
				formatDate: 'Y/m/d'
			});
		}
	});

	// Remember which record the confirmation window is for.
	$(document).on('click', '.wpdevart-forms-submission-template .delFormRecord', function (e) {
		e.preventDefault();
		$('#del-record-ok').attr('data-id', $(this).attr('data-id'));
	});

	// Delete the record.
	$(document).on('click', '#del-record-ok', function (e) {
		e.preventDefault();
		var $list = $('.wpdevart-forms-submission-template[data-wpda-nonce]').filter(function () {
			return $(this).attr('data-wpda-nonce') !== '';
		}).first();
		var recordId = parseInt($(this).attr('data-id'), 10);
		if (!$list.length || !recordId || !settings.ajaxUrl) {
			return;
		}

		$('#loader-icon-delete-submission').show();
		$.ajax({
			url: settings.ajaxUrl,
			method: 'POST',
			data: {
				action: 'get_post_information',
				delSubmitedFormRecord: '1',
				submitedFormRecordId: recordId,
				wpda_frontend_nonce: $list.attr('data-wpda-nonce')
			}
		}).done(function (data) {
			if (String(data) === '1') {
				$('tr#' + recordId).remove();
				$('#delete-record').modal('hide');
				$('#record-deleted').modal('show');
				setTimeout(function () {
					// Go back one page when the last row of a page was deleted.
					if ($('#show_submissions_table tbody tr').length) {
						$('#record-deleted').modal('hide');
						return;
					}
					var url = new window.URL(window.location.href);
					var page = parseInt(url.searchParams.get('cpage') || '1', 10);
					if (page > 1) {
						url.searchParams.set('cpage', String(page - 1));
					}
					window.location.href = url.toString();
				}, 1500);
			} else {
				window.alert(settings.errorText || 'Error');
			}
		}).fail(function () {
			window.alert(settings.errorText || 'Error');
		}).always(function () {
			$('#loader-icon-delete-submission').hide();
		});
	});
})(jQuery);
