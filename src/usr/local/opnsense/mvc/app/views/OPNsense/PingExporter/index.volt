<script>
$(document).ready(function () {
    var $status = $('#svc_status');

    function updateStatus() {
        ajaxGet('/api/pingexporter/service/status', {}, function (data) {
            $status.text(data.result === 'running' ? '🟢 Running' :
                (data.result === 'stopped' ? '🔴 Stopped' : 'Status unavailable'));
        });
    }

    function loadData() {
        mapDataToFormUI({'frm_GeneralSettings': '/api/pingexporter/service/get'}).done(function () {
            updateStatus();
        });
    }

    $('#btn_start').click(function () {
        ajaxCall('/api/pingexporter/service/start', {}, function (data) {
            if (data.result !== 'done') { alert('Unable to start Ping Exporter. Check the system logs.'); }
            updateStatus();
        });
    });

    $('#btn_stop').click(function () {
        ajaxCall('/api/pingexporter/service/stop', {}, function (data) {
            if (data.result !== 'done') { alert('Unable to stop Ping Exporter. Check the system logs.'); }
            updateStatus();
        });
    });

    $('#btn_save').click(function () {
        saveFormToEndpoint('/api/pingexporter/service/set', 'frm_GeneralSettings', function (data) {
            if (data.result !== 'saved') {
                alert('Unable to save Ping Exporter settings.');
                return;
            }
            ajaxCall('/api/pingexporter/service/reconfigure', {}, function (data) {
                if (data.result !== 'done') { alert('Unable to apply Ping Exporter settings. Check the system logs.'); }
                updateStatus();
            });
        }, false, function (data) {
            if (!data.validations) { alert('Unable to save Ping Exporter settings.'); }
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
