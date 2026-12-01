jQuery(document).ready(function ($) {
    function loadSchedule() {
        if ($('.wc-block-cart-item__image img').length <= 0) {
            setTimeout(loadSchedule, 500);
            return;
        }

        $.ajax({
            url: rwspAjaxCartBlockAjax.ajax_url,
            method: 'POST',
            dataType: 'json',
            data: {
                action: 'rwsp_get_cart_schedules',
                nonce: rwspAjaxCartBlockAjax.nonce
            },
            success: function (response) {
                if (response.success && response.data) {
                    $('.rwsp-cart-schedule').remove();
                    $('.rwsp-cart-schedule-list').remove();
                    for (var i = 0; i < response.data.length; i++) {
                        $('.wc-block-cart-items__row').eq(i).find('.wc-block-cart-item__product').append(response.data[i].content);
                    }
                } else {
                    console.error('Error en la respuesta del servidor');
                }
            },
            error: function (xhr, status, error) {
                console.error('Error AJAX:', error);
            }
        });
    }

    function updateGlobalSchedule() {
        $.ajax({
            url: rwspAjaxCartBlockAjax.ajax_url,
            method: 'POST',
            dataType: 'json',
            data: {
                action: 'rwsp_get_cart_global_schedule',
                nonce: rwspAjaxCartBlockAjax.nonce
            },
            success: function (response) {
                if (response.success && response.data) {
                    $('.rwsp-cart-block').remove(); // Limpiar cualquier calendario previo
                    if (response.data) {
                        $('.wp-block-woocommerce-proceed-to-checkout-block').before(response.data);
                    }
                } else {
                    console.error('Error en la respuesta del servidor');
                }
            },
            error: function (xhr, status, error) {
                console.error('Error AJAX:', error);
            }
        });
    }

    wp.hooks.addAction(
        'experimental__woocommerce_blocks-cart-set-item-quantity',
        'test',
        ({ product, quantity }) => {
            const key = product.key;
            const unsubscribe = wp.data.subscribe(() => {
                const isPendingQuantity = wp.data.select('wc/store/cart').isItemPendingQuantity(key);
                if (!isPendingQuantity) {
                    unsubscribe();
                    loadSchedule();
                    updateGlobalSchedule();
                }
            }, 'wc/store/cart');
        }
    );

    wp.hooks.addAction(
        'experimental__woocommerce_blocks-cart-remove-item',
        'test',
        ({ product }) => {
            const key = product.key;
            console.log("remove", key);
            setTimeout(() => {
                updateGlobalSchedule();
            }, 1250);
        }
    );

    loadSchedule();
});
