<script>
$(document).ready(function () {
    function loadLogs() {
        $('#refresh_logs').prop('disabled', true);
        $('#logs_error').addClass('hidden');
        ajaxGet('/api/pingexporter/logs/get', {}, function (data) {
            $('#refresh_logs').prop('disabled', false);
            if (data.result !== 'ok') {
                $('#logs_error').text("{{ lang._('Unable to read Ping Exporter logs. Check the system logs.') }}").removeClass('hidden');
                return;
            }
            $('#log_content').text(data.content || (data.missing ?
                "{{ lang._('No log file yet. Enable and start Ping Exporter to create it.') }}" :
                "{{ lang._('The log file is empty.') }}"));
        });
    }

    $('#refresh_logs').click(loadLogs);
    loadLogs();
});
</script>

<div class="content-box" style="padding: 1.5em;">
    <p>{{ lang._('Latest 200 lines of Ping Exporter output.') }}</p>
    <button class="btn btn-default" id="refresh_logs" type="button">{{ lang._('Refresh') }}</button>
    <div id="logs_error" class="alert alert-danger hidden" role="alert"></div>
    <pre id="log_content" style="margin-top: 1em; max-height: 65vh; overflow: auto;">{{ lang._('Loading...') }}</pre>
</div>
