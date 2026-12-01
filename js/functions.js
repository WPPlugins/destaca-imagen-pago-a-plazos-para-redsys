jQuery(document).ready(function($) {
    
    // Escuchar el evento cuando se selecciona una variación
    $('form.variations_form').on('found_variation', function(event, variation) {
        
        // Comprobamos que el campo personalizado esté disponible
        if (variation.schedule !== undefined) {
            
            // Mostramos el valor en el lugar deseado
            $('.rwsp-product-calendar').remove(); // Limpiar cualquier calendario previo
            $('.single_variation').after(variation.schedule);
        } else {
            $('.rwsp-product-calendar').remove();
        }
    });

    // Limpiar el valor cuando no hay variación seleccionada
    $('form.variations_form').on('reset_data', function() {
        $('.rwsp-product-calendar').remove();
    });

    //Ocultar filas de información en el resumen del checkout
    $('#order_review').on('change', 'input[name="payment_method"]', function() {
        if ($('input[name="payment_method"]:checked').val() === 'red_woo_split_payment') {
            $('.rwsp-info-row').show();
        } else {
            $('.rwsp-info-row').hide();
        }
    }).change();
});
