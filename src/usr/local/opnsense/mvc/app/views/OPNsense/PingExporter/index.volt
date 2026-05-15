<script>
$(document).ready(function () {
    var $status = $('#svc_status');

    function updateStatus() {
        ajaxGet('/api/OPNsense/PingExporter/Service/status', {}, function (data) {
            $status.text(data.result === 'running' ? '🟢 Running' : '🔴 Stopped');
        });
    }

    function loadData() {
        mapDataToFormUI({'frm_GeneralSettings': '/api/OPNsense/PingExporter/Service/get'}).done(function () {
            updateStatus();
        });
    }

    $('#btn_start').click(function () {
        ajaxCall('/api/OPNsense/PingExporter/Service/start', {}, function () { updateStatus(); });
    });

    $('#btn_stop').click(function () {
        ajaxCall('/api/OPNsense/PingExporter/Service/stop', {}, function () { updateStatus(); });
    });

    $('#btn_save').click(function () {
        saveFormToEndpoint('/api/OPNsense/PingExporter/Service/set', 'frm_GeneralSettings', function () {
            ajaxCall('/api/OPNsense/PingExporter/Service/reconfigure', {}, function () {
                updateStatus();
            });
        });
    });

    loadData();
});
</script>

<div class="content-box" style="padding: 1.5em;">
    <h2>Ping Exporter</h2>
    <p>Status: <strong id="svc_status">...</strong></p>
    {{ partial('layout_partials/base_form', ['fields': generalForm, 'id': 'frm_GeneralSettings']) }}
    <div class="form-group">
        <button class="btn btn-primary" id="btn_save" type="button">Save &amp; Reconfigure</button>
        <button class="btn btn-success" id="btn_start" type="button">Start</button>
        <button class="btn btn-default" id="btn_stop" type="button">Stop</button>
    </div>
</div>
