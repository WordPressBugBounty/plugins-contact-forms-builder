/**
 * Contact Form WpDevArt - "Insert form" window of the classic editor button.
 */
function insert_poll() {
	var select = document.getElementById('wpdevart_forms_id');
	if (select && select.value && select.value !== '0') {
		var id = parseInt(select.value, 10);
		if (id > 0) {
			window.parent.tinyMCE.execCommand('mceInsertContent', false, '[wpdevart_forms id="' + id + '" ]');
		}
	}
	tinyMCEPopup.close();
}
