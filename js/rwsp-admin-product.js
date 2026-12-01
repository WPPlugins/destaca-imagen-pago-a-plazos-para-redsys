window.rwsp_init_variation_validation = false;

jQuery(document).ready(function ($) {

    /**
     * Submit validation
     */

    function rwsp_validate($container, simpleProduct) {

        var value = $container.find('input[name^="_rwsp_payment_data"]:checked').val(),
            error = false;
        if (value == 'installment') {
            var $installmentsTotalInput = $container.find('input[name^="_rwsp_installments_total"]'),
                installmentsTotal = $installmentsTotalInput.val(),
                $installmentsTimeInput = $container.find('input[name^="_rwsp_installments_time"]'),
                installmentsTime = $installmentsTimeInput.val(),
                $installmentsPeriodInput = $container.find('select[name^="_rwsp_installments_period"]'),
                installmentsPeriod = $installmentsPeriodInput.val();

            if (!installmentsTotal.match(/^\d+$/) || parseInt(installmentsTotal) < 2) {
                $installmentsTotalInput.addClass('rwsp_input_error');
                error = true;
            }

            if (!installmentsTime.match(/^\d+$/) || parseInt(installmentsTime) < 1) {
                $installmentsTimeInput.addClass('rwsp_input_error');
                error = true;
            }

            if (installmentsPeriod != 'days' && installmentsPeriod != 'months') {
                $installmentsPeriodInput.addClass('rwsp_input_error');
                error = true;
            }


        }

        return error;
    }

    $('#post').on('submit', function (e) {
        if (!rwsp_is_variable_product()) {
            var error = rwsp_validate($('.rwsp_fields_container.rwsp_fields_container_simple').eq(0), true);
        } else {
            var error = false;
            $('.rwsp_fields_container.rwsp_fields_container_variation').each(function (index, container) {
                if (rwsp_validate($(container), false)) {
                    error = true;
                }
            });
        }

        if (error) {
            toastr.error("Por favor, revisa tu configuración de pago aplazado");
            e.preventDefault();
            e.stopPropagation();
            if (!rwsp_is_variable_product())
                $('.rwsp_split_payment_data_options.rwsp_split_payment_data_tab a').click();

            return false;
        }
    });



    $('#woocommerce-product-data').on('change', 'input[name^="_rwsp_payment_data"]', function () {
        var $container = $(this).parents('.rwsp_fields_container'),
            value = $container.find('input[name^="_rwsp_payment_data"]:checked').val();

        if (value == 'installment') {
            $container.find('.rwsp-installments-field').show();
            $container.find('.rwsp-deposit-field').hide();
            $container.find('.rwsp-calendar-field').hide();
        } else if (value == 'deposit') {
            $container.find('.rwsp-installments-field').hide();
            $container.find('.rwsp-deposit-field').show();
            $container.find('.rwsp-calendar-field').hide();
        } else if (value == 'calendar') {
            $container.find('.rwsp-installments-field').hide();
            $container.find('.rwsp-deposit-field').hide();
            $container.find('.rwsp-calendar-field').show();
        } else {
            $container.find('.rwsp-installments-field').hide();
            $container.find('.rwsp-deposit-field').hide();
            $container.find('.rwsp-calendar-field').hide();
        }
        renderCurrentExample($container);
    });
    $('input[name^="_rwsp_payment_data"]:checked').change();


    $(document).on('woocommerce_variations_loaded', function () {
        $('input[name^="_rwsp_payment_data"]:checked').change();

        //Precios
        $('#woocommerce-product-data').on('change keyup', 'input[name^="variable_regular_price"]', function () {
            var $container = $(this).parents('.woocommerce_variable_attributes');
            if (this.value == '') {
                $container.find('.rwsp-all-data').hide();
                $container.find('.rwsp-price-empty-warning').show();
            } else {
                $container.find('.rwsp-all-data').show();
                $container.find('.rwsp-price-empty-warning').hide();
            }
            renderCurrentExample($container.find('.rwsp_fields_container_variation'));
        }).change();


        $('#woocommerce-product-data').on('change keyup', 'input[name^="variable_sale_price"]', function () {
            var $container = $(this).parents('.woocommerce_variable_attributes');
            renderCurrentExample($container.find('.rwsp_fields_container_variation'));
        });


    });


    $('#woocommerce-product-data').on('change', '.rwsp_input_error', function () {
        $(this).removeClass('rwsp_input_error');
    });

    $('#woocommerce-product-data').on('click', '.rwsp_input_error', function () {
        $(this).removeClass('rwsp_input_error');
    });

    $('select#product-type').on('change', function () {
        if (this.value != 'simple') {
            $('.rwsp_split_payment_data_options.rwsp_split_payment_data_tab').hide();
        } else {
            $('.rwsp_split_payment_data_options.rwsp_split_payment_data_tab').show();
        }
        renderCurrentExample($('.rwsp_fields_container.rwsp_fields_container_simple').eq(0));
    }).change();
    setTimeout(function () {
        $('select#product-type').change();
    }, 500);



    $('#_regular_price').on('change', function () {
        var $container = $('.rwsp_fields_container.rwsp_fields_container_simple').eq(0);
        if (this.value == '') {
            $container.find('.rwsp-all-data').hide();
            $container.find('.rwsp-price-empty-warning').show();
        } else {
            $container.find('.rwsp-all-data').show();
            $container.find('.rwsp-price-empty-warning').hide();
        }
        renderCurrentExample($container);
    }).change();

    $('#_sale_price').on('change', function () {
        renderCurrentExample($('.rwsp_fields_container.rwsp_fields_container_simple').eq(0));
    });

    $('#woocommerce-product-data').on('change keyup', '._rwsp_installments_total', function () {
        var $container = $(this).parents('.rwsp_fields_container');
        renderCurrentExample($container);
    });
    $('#woocommerce-product-data').on('change keyup', '._rwsp_installments_time', function () {
        var $container = $(this).parents('.rwsp_fields_container');
        renderCurrentExample($container);
    });
    $('#woocommerce-product-data').on('change keyup', '._rwsp_installments_period', function () {
        var $container = $(this).parents('.rwsp_fields_container');
        renderCurrentExample($container);
    });

    $('.variations_tab').on('click', function () {
        if (!window.rwsp_init_variation_validation) {
            initVariationValidation();
            window.rwsp_init_variation_validation = true;
        }
    });

    /**
     * Inicializa el evento de la validación. Si lo hacemos en el .ready no funciona
     */
    function initVariationValidation() {
        $('.save-variation-changes').on('click', function (e) {
            if (rwsp_is_variable_product()) {
                var error = false;
                $('.rwsp_fields_container.rwsp_fields_container_variation').each(function (index, container) {
                    if (rwsp_validate($(container), false)) {
                        error = true;
                    }
                });
                if (error) {
                    toastr.error("Por favor, revisa tu configuración de pago aplazado");
                    e.preventDefault();
                    e.stopPropagation();
                    return false;
                }
            }
        });
    }

    /**
     * Parser de cantidad a numérico
     */
    function parseAmout(v) {
        return parseFloat(v.toString().replace(',', '.'));
    }

    /**
     * Muestra el cuadro de ejemplo de la configuración actual
     */
    function renderCurrentExample($container) {
        if ($container.length == 0)
            return;

        var splitPayment = $container.find('input[name^="_rwsp_payment_data"]:checked').val();
        if ($container.hasClass('rwsp_fields_container_simple')) {
            var normal = $('#_regular_price').val().replace(',', '.'),
                reduced = $('#_sale_price').val().replace(',', '.');
        } else {
            var normal = $container.parents('.woocommerce_variable_attributes').find('input[name^="variable_regular_price"]').val().replace(',', '.'),
                reduced = $container.parents('.woocommerce_variable_attributes').find('input[name^="variable_sale_price"]').val().replace(',', '.');
        }
        var total = reduced ? reduced : normal,
            content = '',
            today = moment(),
            error = false;

        if (splitPayment == 'installment') {
            var installments = $container.find('._rwsp_installments_total').val(),
                time = $container.find('._rwsp_installments_time').val(),
                period = $container.find('._rwsp_installments_period').val();


            var payment = round(total / installments, 2),
                adjust = round(total - (payment * installments), 2);

            if (!installments || !time || !period)
                error = true;

            for (var i = 0; i < installments; i++) {

                content += 'Pago ' + (i + 1) + ": " + today.format("DD-MM-YYYY") + " - " + formatToEuroCurrency(payment + (i == 0 ? adjust : 0)) + '<br>';
                if (period == 'months')
                    today.add(time, 'months');
                else
                    today.add(time, 'days');
            }
            content += 'Total: ' + formatToEuroCurrency(total);

        }

        if (!error && content) {
            var title = "<h3>Ejemplo de compra con fecha de hoy</h3>";
            $container.find('.rwsp_example-cont').html(title + content);
        } else {
            $container.find('.rwsp_example-cont').html('');
        }
    }

    function toDateStr(date) {
        const day = String(date.getDate()).padStart(2, '0');
        const month = String(date.getMonth() + 1).padStart(2, '0'); // Meses empiezan en 0
        const year = date.getFullYear();

        return `${day}-${month}-${year}`;
    }

    function formatToEuroCurrency(amount) {
        return new Intl.NumberFormat('es-ES', {
            style: 'currency',
            currency: 'EUR'
        }).format(amount);
    }


    /**
     * Comprueba si el producto es variable
     * @returns {boolean} True si el producto es variable
     */
    function rwsp_is_variable_product() {
        return $('select#product-type').val() == 'variable';
    }
});