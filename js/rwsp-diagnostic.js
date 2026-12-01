jQuery(document).ready(function ($) {

    // Mueve el panel fuera de #mainform y lo coloca justo después, debajo del botón guardar.
    var $panel = $('#rwsp-diag-panel');
    if ($panel.length) {
        $panel.insertAfter('#mainform').show();
    }

    var $video = $('#rwsp-diag-panel-video');
    if ($video.length) {
        $video.insertAfter('#mainform').show();
    }

    // Al volver del paso 1 (UrlOK/UrlKO de Redsys), baja hasta el final de la página.
    if (/[?&]rwsp_step1_result=/.test(location.search)) {
        window.scrollTo({ top: document.documentElement.scrollHeight, behavior: 'smooth' });
    }


    // Paso 1 – Obtiene parámetros via AJAX y envía el formulario a Redsys dinámicamente.
    // El formulario se crea en JS para evitar el anidamiento con cualquier <form> de la página.
    $(document).on('click', '#rwsp-diag-step1-btn', function () {
        var $btn = $(this);
        var $loading = $('#rwsp-diag-step1-loading');
        var $result = $('#rwsp-diag-step1-result');

        $btn.prop('disabled', true);
        $loading.show();
        $result.html('');

        $.ajax({
            url: rwspDiag.ajaxUrl,
            method: 'POST',
            data: {
                action: 'rwsp_diagnostic_init_step1',
                nonce: rwspDiag.nonce,
            },
            success: function (response) {
                if (response.success) {
                    submitFormToRedsys(response.data.gateway, response.data.fields);
                } else {
                    $result.html(
                        '<div class="notice notice-error inline" style="margin-left:0;"><p>' +
                        escHtml(response.data.message) +
                        '</p></div>'
                    );
                    $btn.prop('disabled', false);
                    $loading.hide();
                }
            },
            error: function () {
                $result.html(
                    '<div class="notice notice-error inline" style="margin-left:0;"><p>Error de conexión. Inténtalo de nuevo.</p></div>'
                );
                $btn.prop('disabled', false);
                $loading.hide();
            },
        });
    });

    // Paso 2 – Enviar pago directo MIT via AJAX REST.
    $(document).on('click', '#rwsp-diag-step2-btn', function () {
        var $btn = $(this);
        var $loading = $('#rwsp-diag-step2-loading');
        var $result = $('#rwsp-diag-step2-result');

        $btn.prop('disabled', true);
        $loading.show();
        $result.html('');

        $.ajax({
            url: rwspDiag.ajaxUrl,
            method: 'POST',
            data: {
                action: 'rwsp_diagnostic_step2',
                nonce: rwspDiag.nonce,
            },
            success: function (response) {
                if (response.success) {
                    $result.html(
                        '<div class="notice notice-success inline" style="margin-left:0;"><p>' +
                        escHtml(response.data.message) +
                        '</p></div>'
                    );
                    setTimeout(function () { location.reload(); }, 1500);
                } else {
                    $result.html(
                        '<div class="notice notice-error inline" style="margin-left:0;"><p>' +
                        escHtml(response.data.message) +
                        '</p></div>'
                    );
                    $btn.prop('disabled', false);
                }
            },
            error: function () {
                $result.html(
                    '<div class="notice notice-error inline" style="margin-left:0;"><p>Error de conexión. Inténtalo de nuevo.</p></div>'
                );
                $btn.prop('disabled', false);
            },
            complete: function () {
                $loading.hide();
            },
        });
    });

    // Reiniciar test
    $(document).on('click', '#rwsp-diag-reset-btn', function () {
        if (!confirm('¿Seguro que quieres reiniciar el test? Se eliminarán todos los datos guardados.')) return;

        var $btn = $(this);
        $btn.prop('disabled', true);

        $.ajax({
            url: rwspDiag.ajaxUrl,
            method: 'POST',
            data: {
                action: 'rwsp_diagnostic_reset',
                nonce: rwspDiag.nonce,
            },
            success: function (response) {
                if (response.success) {
                    location.reload();
                } else {
                    alert('Error al reiniciar el test.');
                    $btn.prop('disabled', false);
                }
            },
            error: function () {
                alert('Error de conexión.');
                $btn.prop('disabled', false);
            },
        });
    });

    /**
     * Crea un <form> fuera del DOM del admin, lo rellena con los campos de Redsys
     * y lo envía. Al hacerlo vía JS el formulario nunca está anidado en ningún
     * <form> existente de la página.
     *
     * @param {string} gateway  URL de acción de Redsys
     * @param {Object} fields   { Ds_SignatureVersion, Ds_MerchantParameters, Ds_Signature }
     */
    function submitFormToRedsys(gateway, fields) {
        var form = document.createElement('form');
        form.method = 'POST';
        form.action = gateway;
        form.target = '_top';

        Object.keys(fields).forEach(function (key) {
            var input = document.createElement('input');
            input.type = 'hidden';
            input.name = key;
            input.value = fields[key];
            form.appendChild(input);
        });

        // Añadir al body fuera de cualquier <form> existente
        document.body.appendChild(form);
        form.submit();
    }

    function escHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }
});
