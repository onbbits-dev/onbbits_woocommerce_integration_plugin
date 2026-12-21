/**
 * ONBBITS WP Admin JavaScript - Phase 2
 */

(function($) {
    'use strict';

    const orderFields = {
        order_no: 'Order Number',
        order_date: 'Order Date',
        order_total: 'Order Total',
        order_products: 'Products',
        customer_name: 'Customer Name'
    };

    // ========== PHASE 1: WOOCOMMERCE AUTOMATION ==========

    function applySavedMapping(status) {
        let saved = window['saved_' + status] || {};
        if (!saved.mapping) return;

        $('#box_' + status + ' .map_select').each(function() {
            let param = $(this).data('param');
            if (saved.mapping[param]) {
                $(this).val(saved.mapping[param]);
            }
        });

        buildPreview(status);
    }

    function loadTemplates(status, selectedTemplate) {
        $.post(ajaxurl, { 
            action: 'onbbits_get_templates',
            nonce: onbbitsAdmin.nonce
        }, function(res) {
            if (!res.success) {
                $('#box_' + status + ' .template_dd').html('<option value="">Error: ' + (res.data || 'Unknown error') + '</option>');
                console.error('Template error:', res.data);
                return;
            }

            let dd = $('#box_' + status + ' .template_dd');
            dd.html('');

            if (!res.data || res.data.length === 0) {
                dd.html('<option value="">No templates found</option>');
                return;
            }

            res.data.forEach(function(t) {
                let selected = (t.name == selectedTemplate) ? 'selected' : '';
                dd.append('<option ' + selected + ' data-body="' + _.escape(t.body) + '" value="' + _.escape(t.name) + '">' + _.escape(t.name) + '</option>');
            });

            generateMapping(status);
            setTimeout(function() { applySavedMapping(status); }, 200);
        }).fail(function() {
            $('#box_' + status + ' .template_dd').html('<option value="">Connection error</option>');
        });
    }

    function generateMapping(status) {
        let dd = $('#box_' + status + ' .template_dd option:selected');
        if (!dd.length) return;

        let body = dd.data('body') || '';
        let matches = body.match(/{{\d+}}/g) || [];
        let unique = [...new Set(matches)];

        let area = $('#box_' + status + ' .mapping_area');
        area.html('');

        if (unique.length === 0) {
            area.html('<p style="color: #d63638;"><em>No parameters found in this template</em></p>');
            buildPreview(status);
            return;
        }

        unique.forEach(function(param) {
            let index = param.replace(/[{}]/g, '');
            let select = '<select class="map_select" data-param="' + index + '">';
            for (let key in orderFields) {
                select += '<option value="' + key + '">' + orderFields[key] + '</option>';
            }
            select += '</select>';
            area.append('<div style="margin-bottom:10px;"><strong>Parameter ' + param + '</strong> → ' + select + '</div>');
        });

        buildPreview(status);
    }

    function buildPreview(status) {
        let dd = $('#box_' + status + ' .template_dd option:selected');
        if (!dd.length) return;

        let body = dd.data('body') || '';

        if (!body) {
            $('#box_' + status + ' .wa-body').html('<p><em>No template text</em></p>');
            return;
        }

        $('#box_' + status + ' .map_select').each(function() {
            let param = $(this).data('param');
            let field = $(this).val() || 'order_no';
            body = body.replace(new RegExp('{{' + param + '}}', 'g'), '<strong class="wa-highlight">[' + orderFields[field] + ']</strong>');
        });

        body = body.replace(/\\n/g, '<br>');
        $('#box_' + status + ' .wa-body').html(body);
        $('#box_' + status + ' .wa-footer').html('<em>Developed by ONBBITS</em>');
    }

    function saveStatus(status) {
        let postData = {
            action: 'onbbits_save_settings',
            nonce: onbbitsAdmin.nonce,
            status: status,
            enabled: $('.enable_status[data-status="' + status + '"]').val()
        };

        if (postData.enabled === 'yes') {
            postData.template = $('#box_' + status + ' .template_dd').val();
            postData.mapping = {};
            $('#box_' + status + ' .map_select').each(function() {
                postData.mapping[$(this).data('param')] = $(this).val();
            });
        }

        $.post(ajaxurl, postData, function(res) {
            alert(res.success ? '✅ Settings Saved!' : '❌ Error: ' + (res.data || 'Unknown'));
        }).fail(function() {
            alert('❌ Connection error');
        });
    }

    // ========== PHASE 2: OTP LOGIN MODULE ==========

    function loadOTPTemplates() {
        $.post(ajaxurl, { 
            action: 'onbbits_get_templates',
            nonce: onbbitsAdmin.nonce
        }, function(res) {
            if (!res.success) {
                $('#otp_template').html('<option value="">Error loading templates</option>');
                return;
            }

            let dropdown = $('#otp_template');
            dropdown.html('<option value="">-- Select OTP Template --</option>');

            if (res.data && res.data.length > 0) {
                res.data.forEach(function(t) {
                    let selected = (t.name == window.otp_settings.template) ? 'selected' : '';
                    dropdown.append('<option ' + selected + ' data-body="' + _.escape(t.body) + '" value="' + _.escape(t.name) + '">' + _.escape(t.name) + '</option>');
                });
            }

            if (window.otp_settings.template) {
                updateOTPPreview();
            }
        });
    }

    function updateOTPPreview() {
        let selected = $('#otp_template option:selected');
        let body = selected.data('body') || '';

        if (!body) {
            $('#otp_template_preview').hide();
            return;
        }

        body = body.replace(/{{1}}/g, '<strong class="wa-highlight">[1234]</strong>');
        body = body.replace(/\\n/g, '<br>');

        $('#otp_preview_body').html(body);
        $('#otp_template_preview').show();
    }

    // ========== DOCUMENT READY ==========

    $(document).ready(function() {
        // Phase 1: WooCommerce Automation Events
        $('.enable_status').change(function() {
            let status = $(this).data('status');
            if ($(this).val() == 'yes') {
                $('#box_' + status).show();
                loadTemplates(status, '');
            } else {
                $('#box_' + status).hide();
            }
        });

        $(document).on('change', '.template_dd', function() {
            generateMapping($(this).data('status'));
        });

        $(document).on('change', '.map_select', function() {
            buildPreview($(this).closest('.status_box').attr('id').replace('box_', ''));
        });

        $(document).on('click', '.save_status', function(e) {
            e.preventDefault();
            saveStatus($(this).data('status'));
        });

        $('.enable_status').each(function() {
            if ($(this).val() == 'yes') {
                let status = $(this).data('status');
                let saved = window['saved_' + status] || {};
                loadTemplates(status, saved.template || '');
            }
        });

        // Phase 2: OTP Module Events
        $('#otp_enable').change(function() {
            if ($(this).val() == 'yes') {
                $('#otp_settings_box').show();
                loadOTPTemplates();
            } else {
                $('#otp_settings_box').hide();
            }
        });

        if ($('#otp_enable').val() == 'yes') {
            loadOTPTemplates();
        }

        $('#otp_template').change(function() {
            updateOTPPreview();
        });

        $('#save_otp_settings').click(function(e) {
            e.preventDefault();

            let postData = {
                action: 'onbbits_save_otp_settings',
                nonce: onbbitsAdmin.nonce,
                enabled: $('#otp_enable').val(),
                template: $('#otp_template').val()
            };

            if (postData.enabled === 'yes' && !postData.template) {
                alert('❌ Please select an OTP template');
                return;
            }

            $.post(ajaxurl, postData, function(res) {
                alert(res.success ? '✅ OTP Settings Saved!' : '❌ Error: ' + (res.data || 'Unknown'));
            }).fail(function() {
                alert('❌ Connection error');
            });
        });
    });

})(jQuery);
