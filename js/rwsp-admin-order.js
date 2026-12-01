/**
 * Scripts de la pantalla de administración del pedido.
 * Los datos dinámicos (id del pedido, nonces, textos) llegan en rwspOrder (wp_localize_script).
 */
jQuery(document).ready(function ($) {

	$('a.rwsp_retry_failed').on('click', function (e) {
		e.preventDefault();
		$('#btn_rwsp_confirm_retry').attr('data-iteration', $(this).attr('data-iteration'));
		$('#rwsp_retry_fail').modal();
	});

	$('#btn_rwsp_confirm_retry').on('click', function (e) {
		e.preventDefault();
		$.modal.close();
		var iteration = $(this).attr('data-iteration');
		$.post(
			ajaxurl,
			{
				'action': 'rwsp_retry_payment',
				'id': rwspOrder.orderId,
				'iteration': iteration,
				'security': rwspOrder.nonce,
			},
			function () {
				document.location.reload();
			}
		);
	});

});
