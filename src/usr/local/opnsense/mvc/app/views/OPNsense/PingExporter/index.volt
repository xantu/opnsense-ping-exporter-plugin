<style>
#frm_GeneralSettings .ping-exporter-config {
    width: 100%;
    min-width: 20em;
    max-width: none;
    resize: both;
    font-family: monospace;
}
@media (max-width: 767px) {
    #frm_GeneralSettings .ping-exporter-config {
        min-width: 0;
    }
}
</style>

<script>
$(document).ready(function () {
    function showError(message) {
        BootstrapDialog.alert({
            type: BootstrapDialog.TYPE_DANGER,
            title: "{{ lang._('Ping Exporter') }}",
            message: message
        });
    }

    $(document).ajaxComplete(function (event, xhr, settings) {
        var data = xhr.responseJSON;
        if (settings.url === '/api/pingexporter/service/status' &&
            (!data || data.status === 'failed')) {
            $('#service_status_container').text("{{ lang._('Status unavailable') }}");
        } else if (/^\/api\/pingexporter\/service\/(start|stop|restart)$/.test(settings.url) &&
                   (!data || data.result !== 'done')) {
            showError("{{ lang._('Unable to control Ping Exporter. Check the Logs page and system logs.') }}");
        }
    });

    mapDataToFormUI({'frm_GeneralSettings': '/api/pingexporter/service/get'});
    updateServiceControlUI('pingexporter');

    $('#btn_save').click(function () {
        saveFormToEndpoint('/api/pingexporter/service/set', 'frm_GeneralSettings', function (data) {
            if (data.result !== 'saved') {
                showError("{{ lang._('Unable to save Ping Exporter settings.') }}");
                return;
            }
            ajaxCall('/api/pingexporter/service/reconfigure', {}, function (data) {
                if (data.result !== 'done') {
                    showError("{{ lang._('Unable to apply Ping Exporter settings. Check the Logs page and system logs.') }}");
                }
                updateServiceControlUI('pingexporter');
            });
        }, false, function (data) {
            if (!data.validations) {
                showError("{{ lang._('Unable to save Ping Exporter settings.') }}");
            }
        });
    });
});
</script>

<div class="content-box" style="padding-bottom: 1.5em;">
    {{ partial('layout_partials/base_form', ['fields': generalForm, 'id': 'frm_GeneralSettings', 'msgzone_width': 2]) }}
    <div class="col-md-12">
        <hr />
        <button class="btn btn-primary" id="btn_save" type="button">{{ lang._('Save & Reconfigure') }}</button>
    </div>
</div>
