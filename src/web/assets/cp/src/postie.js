// ==========================================================================

// Postie Plugin for Craft CMS
// Author: Verbb - https://verbb.io/

// ==========================================================================

if (typeof Craft.Postie === typeof undefined) {
    Craft.Postie = {};
}

// A provider's page has the settings, boxes and services of every carrier, which together go over PHP's default
// `max_input_vars` limit. Only the selected carrier's are saved, so the others don't need to be posted.
Craft.Postie.isOtherCarrierSetting = function(name) {
    var type = $('select[name="type"]').val();

    return !!type && name.startsWith('types[') && !name.startsWith('types[' + type + ']');
};

$(function() {

    // -----------------------------------------
    // Quick enable/disable all shipping methods
    // -----------------------------------------

    $(document).on('change', '.provider-shipping-methods-all-switch .lightswitch', function() {
        var $lightSwitchFields = $('.provider-shipping-methods').find('.lightswitch');

        if ($(this).hasClass('on')) {
            $lightSwitchFields.each(function() {
                $(this).data('lightswitch').turnOn();
            })
        } else {
            $lightSwitchFields.each(function() {
                $(this).data('lightswitch').turnOff();
            })
        }
    });

    // -----------------------------------------
    // Provider settings
    // -----------------------------------------

    $('#main-form').on('formdata', function(e) {
        var formData = e.originalEvent.formData;

        Array.from(formData.keys()).forEach((name) => {
            if (Craft.Postie.isOtherCarrierSetting(name)) {
                formData.delete(name);
            }
        });
    });

    // -----------------------------------------
    // Price table CSV import and export
    // -----------------------------------------

    $(document).on('click', '.js-postie-price-table-import', function() {
        $(this).closest('.postie-price-table').find('.js-postie-price-table-file').trigger('click');
    });

    $(document).on('change', '.js-postie-price-table-file', function() {
        var $container = $(this).closest('.postie-price-table');
        var file = this.files && this.files[0];

        // Clear it, so choosing the same file again still imports it
        this.value = '';

        if (!file) {
            return;
        }

        var reader = new FileReader();

        reader.onload = function() {
            var data = {
                type: $container.data('type'),
                csv: reader.result,
            };

            Craft.sendActionRequest('POST', 'postie/providers/import-price-table', { data })
                .then((response) => {
                    var $field = $(response.data.html);

                    $container.replaceWith($field);
                    Craft.appendHeadHtml(response.data.headHtml);
                    Craft.appendBodyHtml(response.data.bodyHtml);
                    Craft.initUiElements($field);
                    Craft.cp.displayNotice(response.data.message);
                })
                .catch(({ response }) => {
                    Craft.cp.displayError(response && response.data && response.data.message);
                });
        };

        reader.readAsText(file);
    });

    $(document).on('click', '.js-postie-price-table-export', function() {
        var $container = $(this).closest('.postie-price-table');
        var data = $container.find('select, textarea, input').serialize() + '&type=' + encodeURIComponent($container.data('type'));

        Craft.sendActionRequest('POST', 'postie/providers/export-price-table', { data })
            .then((response) => {
                var blob = new Blob([response.data.csv], { type: 'text/csv' });
                var $link = $('<a/>', {
                    href: URL.createObjectURL(blob),
                    download: response.data.filename,
                }).appendTo(Garnish.$bod);

                $link[0].click();

                // Revoked after the download starts, as some browsers cancel it otherwise
                setTimeout(() => {
                    URL.revokeObjectURL($link.attr('href'));
                    $link.remove();
                }, 1000);
            })
            .catch(({ response }) => {
                Craft.cp.displayError(response && response.data && response.data.message);
            });
    });
});

Craft.Postie.ProviderRatesTest = Garnish.Base.extend({
    init() {
        this.$result = $('.js-postie-rates-test-results')
        this.$testBtn = $('.js-postie-rates-test-btn')

        this.addListener(this.$testBtn, 'click', 'runTest');
    },

    runTest(e) {
        e.preventDefault();

        // Don't use `#main-form` as it won't exist for a read-only page
        var data = $('#main-content').find('select, textarea, input').filter(function() {
            return !Craft.Postie.isOtherCarrierSetting(this.name);
        }).serialize();

        this.$testBtn.addClass('vui-loading');
        this.$result.empty();

        Craft.sendActionRequest('POST', 'postie/providers/test-rates', { data })
            .then((response) => {
                if (response.data.errors.length) {
                    throw {
                        response: {
                            data: {
                                message: JSON.stringify(response.data.errors),
                            },
                        },
                    };
                }

                if (!response.data.rates || !response.data.rates.length) {
                    var $message = $('<div/>').text(Craft.t('postie', 'No rates returned.'));

                    this.$result.append($('<br/>'), $message);
                } else {
                    var $table = $('<div class="postie-rates-tester-table"></div>');
                    var $ul = $('<ul/>').appendTo($table);

                    $.each(response.data.rates, function(index, item) {
                        let currencyValue = '$';
                        const currency = item.currency || 'USD';

                        const currencySymbols = {
                            USD: '$',     // US Dollar
                            EUR: '€',     // Euro
                            GBP: '£',     // British Pound
                            JPY: '¥',     // Japanese Yen
                            CNY: '¥',     // Chinese Yuan
                            INR: '₹',     // Indian Rupee
                            KRW: '₩',     // South Korean Won
                            RUB: '₽',     // Russian Ruble
                            ZAR: 'R',     // South African Rand
                            CHF: 'CHF',   // Swiss Franc
                            SEK: 'kr',    // Swedish Krona
                            NOK: 'kr',    // Norwegian Krone
                            DKK: 'kr',    // Danish Krone
                            AED: 'د.إ',   // UAE Dirham
                            THB: '฿',     // Thai Baht
                            TRY: '₺',     // Turkish Lira
                            PLN: 'zł',    // Polish Zloty
                            CZK: 'Kč',    // Czech Koruna
                            HUF: 'Ft',    // Hungarian Forint
                        };

                        if (currency in currencySymbols) {
                            currencyValue = currencySymbols[currency];
                        }

                        var $item = $('<li/>').appendTo($ul);

                        $('<span/>', { class: 'label' }).text(item.serviceName).appendTo($item);
                        $item.append(document.createTextNode(' '));
                        $('<code/>').text(item.serviceCode).appendTo($item);
                        $item.append(document.createTextNode(' '));
                        $('<span/>', { class: 'price' }).text(currencyValue + item.rate).appendTo($item);
                    })

                    this.$result.append($table);
                }
            })
            .catch((error) => {
                var message = error.response && error.response.data && error.response.data.message ?
                    error.response.data.message :
                    Craft.t('postie', 'Unable to fetch test rates.');
                var $error = $('<span/>', { class: 'error' });

                $('<br/>').appendTo($error);
                $('<code/>').text(message).appendTo($error);
                this.$result.empty().append($error);
            })
            .finally(() => {
                this.$testBtn.removeClass('vui-loading');
            });        
    },
});

Craft.Postie.OrderShipments = Garnish.Base.extend({
    init(settings) {
        this.orderId = settings.orderId;
        this.rateId = settings.rateId;

        this.$newBtn = $('.js-postie-new-shipment');

        this.addListener(this.$newBtn, 'click', 'openNewModal');
    },

    openNewModal(e) {
        // A shipment changes the order's status, which saving an order that's still being edited would change back
        if (window.OrderDetailsApp && window.OrderDetailsApp.$store.state.editing) {
            Craft.cp.displayError(Craft.t('postie', 'Save or cancel your changes to the order before creating a shipment.'));

            return;
        }

        new Craft.Postie.OrderShipmentModal({
            orderId: this.orderId,
            rateId: this.rateId,
        });
    },
});


Craft.Postie.OrderShipmentModal = Garnish.Modal.extend({
    init(settings) {
        this.orderId = settings.orderId;
        this.rateId = settings.rateId;

        this.$form = $('<form class="modal fitted create-shipment-modal" method="post" accept-charset="UTF-8"/>').appendTo(Garnish.$bod);
        this.$body = $('<div class="body"></div>').appendTo(this.$form);
        this.$spinner = $('<div class="spinner spinner-absolute"/>').appendTo(this.$body);
        this.$footer = $('<div class="footer hidden"/>').appendTo(this.$form);
        this.$footerSpinner = $('<div class="spinner right hidden"/>').appendTo(this.$footer);
        this.$buttons = $('<div class="buttons right"/>').appendTo(this.$footer);
        this.$cancelBtn = $('<input type="button" class="btn" value="' + Craft.t('postie', 'Cancel') + '" />').appendTo(this.$buttons);
        this.$createButton = $('<input type="submit" class="btn submit" value="' + Craft.t('postie', 'Create Shipment') + '" />').appendTo(this.$buttons);

        this.addListener(this.$cancelBtn, 'click', 'hide');
        this.addListener(this.$createButton, 'click', 'onSubmit');

        this.base(this.$form, settings);
    },

    onFadeIn: function() {
        var data = {
            orderId: this.orderId,
            rateId: this.rateId,
        };

        Craft.sendActionRequest('POST', 'postie/shipments/shipment-modal', { data })
            .then((response) => {
                this.$body.html(response.data.html);
                this.$footer.removeClass('hidden');

                setTimeout(() => {
                    this.updateSizeAndPosition();
                }, 100);
            })
            .catch(({response}) => {
                if (response && response.data && response.data.message) {
                    Craft.cp.displayError(response.data.message);
                } else {
                    Craft.cp.displayError();
                }
            })
            .finally(() => {
                this.$spinner.addClass('hidden');
            });

        this.base();
    },

    onSubmit: function(e) {
        e.preventDefault();

        // Creating a shipment can be charged for, so a second click mustn't create another
        if (this.isSubmitting) {
            return;
        }

        this.isSubmitting = true;
        this.$footerSpinner.removeClass('hidden');

        const data = this.$form.serialize();

        Craft.sendActionRequest('POST', 'postie/shipments/create-shipment', { data })
            .then((response) => {
                if (response.data.success) {
                    Craft.cp.displayNotice(Craft.t('postie', 'Shipment Created.'));

                    // Leave the button off, as it can still be clicked until the page reloads
                    location.reload();
                } else {
                    Craft.cp.displayError();
                    this.onSubmitEnd();
                }
            })
            .catch(({response}) => {
                if (response && response.data && response.data.message) {
                    Craft.cp.displayError(response.data.message);
                } else {
                    Craft.cp.displayError();
                }

                this.onSubmitEnd();
            });
    },

    onSubmitEnd: function() {
        this.isSubmitting = false;
        this.$footerSpinner.addClass('hidden');
    },
});
