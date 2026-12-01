/**
 * Validación del formulario de ajustes de la pasarela Redsys.
 * Los datos (id de la pasarela y textos traducidos) llegan en rwspGateway (wp_localize_script).
 */
jQuery(document).ready(function ($) {
	var prefix = 'woocommerce_' + rwspGateway.id + '_',
		fields = ['title', 'merchantName', 'fuc', 'terminal', 'key'],
		rules = {},
		messages = {};

	$.validator.addMethod('requiredIfChecked', function (val) {
		if ($('#' + prefix + 'enabled').is(':checked') && $.trim(val) === '') {
			return false;
		}
		return true;
	}, rwspGateway.i18n.required);

	$.each(fields, function (i, field) {
		rules[prefix + field] = 'requiredIfChecked';
		messages[prefix + field] = rwspGateway.i18n[field];
	});

	$('#mainform').validate({
		rules: rules,
		messages: messages
	});
});
