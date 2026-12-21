/**
 * ONBBITS OTP Login Form - Frontend JavaScript
 */

(function($) {
    'use strict';

    let sessionId = '';

    function showMessage(message, type) {
        let messageBox = $('#onbbits-otp-message');
        messageBox.removeClass('success error').addClass(type);
        messageBox.html(message).fadeIn();

        setTimeout(function() {
            messageBox.fadeOut();
        }, 5000);
    }

    function showLoading(show) {
        if (show) {
            $('#onbbits-loading').show();
            $('#onbbits-send-otp, #onbbits-verify-otp, #onbbits-resend-otp').prop('disabled', true);
        } else {
            $('#onbbits-loading').hide();
            $('#onbbits-send-otp, #onbbits-verify-otp, #onbbits-resend-otp').prop('disabled', false);
        }
    }

    function sendOTP() {
        let phone = $('#onbbits_phone').val().trim();

        if (!phone) {
            showMessage('⚠️ Please enter mobile number', 'error');
            return;
        }

        if (phone.length < 10) {
            showMessage('⚠️ Please enter valid mobile number', 'error');
            return;
        }

        showLoading(true);

        $.ajax({
            url: onbbitsOTP.ajax_url,
            type: 'POST',
            data: {
                action: 'onbbits_send_otp',
                nonce: onbbitsOTP.nonce,
                phone: phone
            },
            success: function(response) {
                showLoading(false);

                if (response.success) {
                    sessionId = response.data.session;
                    $('#phone-group').hide();
                    $('#otp-group').show();
                    $('#onbbits_otp').focus();
                    showMessage(response.data.message, 'success');
                } else {
                    showMessage('❌ ' + response.data, 'error');
                }
            },
            error: function() {
                showLoading(false);
                showMessage('❌ Connection error. Please try again.', 'error');
            }
        });
    }

    function verifyOTP() {
        let otp = $('#onbbits_otp').val().trim();

        if (!otp) {
            showMessage('⚠️ Please enter OTP', 'error');
            return;
        }

        if (otp.length !== 4) {
            showMessage('⚠️ OTP must be 4 digits', 'error');
            return;
        }

        showLoading(true);

        $.ajax({
            url: onbbitsOTP.ajax_url,
            type: 'POST',
            data: {
                action: 'onbbits_verify_otp',
                nonce: onbbitsOTP.nonce,
                otp: otp,
                session: sessionId
            },
            success: function(response) {
                showLoading(false);

                if (response.success) {
                    showMessage('✅ ' + response.data.message, 'success');
                    setTimeout(function() {
                        window.location.href = response.data.redirect;
                    }, 1500);
                } else {
                    showMessage('❌ ' + response.data, 'error');
                    $('#onbbits_otp').val('').focus();
                }
            },
            error: function() {
                showLoading(false);
                showMessage('❌ Connection error. Please try again.', 'error');
            }
        });
    }

    $(document).ready(function() {
        $('#onbbits-send-otp').click(function(e) {
            e.preventDefault();
            sendOTP();
        });

        $('#onbbits-resend-otp').click(function(e) {
            e.preventDefault();
            $('#otp-group').hide();
            $('#phone-group').show();
            $('#onbbits_otp').val('');
            showMessage('📱 Enter your mobile number to resend OTP', 'success');
        });

        $('#onbbits-otp-form').submit(function(e) {
            e.preventDefault();
            verifyOTP();
        });

        $('#onbbits_otp').keypress(function(e) {
            return e.charCode >= 48 && e.charCode <= 57;
        });

        $('#onbbits_phone').keypress(function(e) {
            if (e.which === 13) {
                e.preventDefault();
                sendOTP();
            }
        });
    });

})(jQuery);
