jQuery(document).ready(function ($) {
    $('button.delete').on('click', function () {
        var deviceId = $(this).data('device_id');
        var tr = $(this).closest('tr');
        var spinner = tr.find('.spinner-img');

        if (spinner.length) {
            spinner.show();
        }

        var data = {
            action: 'delete_device',
            device_id: deviceId,
            _ajax_nonce: wpMaAjax.nonce
        };

        $.ajax({
            url: wpMaAjax.ajax_url,
            type: 'POST',
            data: data,
            dataType: 'json',
            success: function (response) {
                if (response.success === true) {
                    tr.remove();
                    $('div.deleted').show();
                } else if (response.success === false) {
                    $('div.not_deleted').show();
                }
            },
            error: function () {
                console.error('Request failed');
            },
            complete: function () {
                spinner.hide();
            }
        });
    });

    $('button.notice-dismiss').on('click', function () {
        $(this).closest('div').hide();
    });
});
