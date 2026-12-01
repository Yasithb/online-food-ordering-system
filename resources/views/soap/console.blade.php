@extends('layouts.app')

@section('title', 'SOAP console')

@section('content')
    <div class="bg-brand-soft border-bottom py-4">
        <div class="container">
            <div class="eyebrow">Web Service Technology</div>
            <h1 class="h2 mb-2">SOAP console</h1>
            <p class="text-muted mb-3">Send a real SOAP request to the food ordering web service and inspect the XML that travels over HTTP.</p>
            <div class="flow">
                <span class="node"><i class="bi bi-window text-brand"></i> Browser</span><i class="bi bi-arrow-right"></i>
                <span class="node">Laravel controller</span><i class="bi bi-arrow-right"></i>
                <span class="node hot">PHP SoapClient</span><i class="bi bi-arrow-left-right"></i>
                <span class="node hot">PHP SoapServer</span><i class="bi bi-arrow-right"></i>
                <span class="node">Service classes</span><i class="bi bi-arrow-right"></i>
                <span class="node"><i class="bi bi-database text-brand"></i> MySQL</span>
            </div>
        </div>
    </div>

    <div class="container py-4">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card mb-4">
                    <div class="card-body p-4">
                        <h2 class="h5 mb-3"><i class="bi bi-send text-brand me-2"></i>Try an operation</h2>
                        <form id="soap-form" action="{{ route('soap.console.run') }}">
                            <label for="operation" class="form-label">Operation</label>
                            <select id="operation" name="operation" class="form-select mb-3">
                                @foreach ($operations as $name => $parameter)
                                    <option value="{{ $name }}" data-parameter="{{ $parameter['name'] ?? '' }}" data-type="{{ $parameter['type'] ?? '' }}" data-default="{{ $parameter['default'] ?? '' }}">
                                        {{ $name }}({{ $parameter['name'] ?? '' }})
                                    </option>
                                @endforeach
                            </select>
                            <div id="parameter-group" class="mb-3">
                                <label for="value" class="form-label"><span id="parameter-name">foodId</span></label>
                                <input id="value" name="value" class="form-control" value="1" maxlength="100">
                                <div class="form-text">Try an ID that does not exist (e.g. 9999) to see a SOAP Fault.</div>
                            </div>
                            <button type="submit" class="btn btn-brand w-100"><i class="bi bi-play-fill me-1"></i>Send SOAP request</button>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body p-4 small">
                        <h2 class="h6 mb-3"><i class="bi bi-hdd-network text-brand me-2"></i>Service details</h2>
                        <dl class="mb-0">
                            <dt>Endpoint</dt><dd><code>{{ config('soap.endpoint') }}</code></dd>
                            <dt>WSDL</dt><dd><a href="{{ config('soap.wsdl_url') }}" target="_blank" rel="noopener"><code>{{ config('soap.wsdl_url') }}</code></a></dd>
                            <dt>Protocol</dt><dd>SOAP 1.1 over HTTP · rpc/literal</dd>
                            <dt>Namespace</dt><dd><code>{{ config('soap.namespace') }}</code></dd>
                            <dt>Implementation</dt><dd class="mb-0">PHP <code>SoapServer</code> + <code>SoapClient</code> (ext-soap)</dd>
                        </dl>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card mb-4">
                    <div class="card-body p-4">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <h2 class="h5 mb-0"><i class="bi bi-arrow-left-right text-brand me-2"></i>Message exchange</h2>
                            <span id="soap-meta" class="small text-muted">Nothing sent yet</span>
                        </div>
                        <div id="soap-placeholder" class="empty-state py-4">
                            <span class="emoji">📨</span>
                            Choose an operation and press <strong>Send SOAP request</strong>.
                        </div>
                        <div id="soap-result" hidden>
                            <div id="soap-fault" class="alert alert-danger" hidden></div>
                            <div class="small fw-bold mb-1"><i class="bi bi-arrow-up-right-circle text-brand"></i> SOAP request <span class="fw-normal text-muted" id="soap-action"></span></div>
                            <pre class="xml-view mb-3" id="soap-request"></pre>
                            <div class="small fw-bold mb-1"><i class="bi bi-arrow-down-left-circle text-success"></i> SOAP response</div>
                            <pre class="xml-view" id="soap-response"></pre>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body p-4">
                        <h2 class="h5 mb-1"><i class="bi bi-list-check text-brand me-2"></i>Service contract</h2>
                        <p class="small text-muted">Read live from the WSDL with <code>SoapClient::__getFunctions()</code> and <code>__getTypes()</code>.</p>
                        <ul class="nav nav-pills mb-3" role="tablist">
                            <li class="nav-item"><button class="nav-link active py-1" data-bs-toggle="pill" data-bs-target="#tab-functions" type="button">Operations ({{ count($functions) }})</button></li>
                            <li class="nav-item"><button class="nav-link py-1" data-bs-toggle="pill" data-bs-target="#tab-types" type="button">Types ({{ count($types) }})</button></li>
                        </ul>
                        <div class="tab-content">
                            <div class="tab-pane fade show active" id="tab-functions">
                                <div class="table-responsive" style="max-height: 26rem">
                                    <table class="table table-sm small mb-0">
                                        <thead><tr><th>Signature (from WSDL)</th><th>Access</th><th>Description</th></tr></thead>
                                        <tbody>
                                            @foreach ($functions as $signature)
                                                @php($operationName = Str::before(Str::after($signature, ' '), '('))
                                                <tr>
                                                    <td><code>{{ $signature }}</code></td>
                                                    <td><span class="badge text-bg-{{ ['public' => 'success', 'client' => 'info', 'customer' => 'warning', 'admin' => 'danger'][$contract[$operationName]['access'] ?? 'public'] }}">{{ $contract[$operationName]['access'] ?? '' }}</span></td>
                                                    <td class="text-muted">{{ $contract[$operationName]['doc'] ?? '' }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <div class="tab-pane fade" id="tab-types">
                                <pre class="xml-view" style="max-height: 26rem">{{ implode("\n\n", $types) }}</pre>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <style>.nav-pills .nav-link { color: var(--ink-soft); font-weight: 600; } .nav-pills .nav-link.active { background: var(--brand); }</style>
@endpush

@push('scripts')
<script>
(() => {
    const form = document.getElementById('soap-form');
    const operation = document.getElementById('operation');
    const value = document.getElementById('value');
    const group = document.getElementById('parameter-group');

    const syncParameter = () => {
        const option = operation.selectedOptions[0];
        group.hidden = !option.dataset.parameter;
        document.getElementById('parameter-name').textContent = option.dataset.parameter;
        value.type = option.dataset.type || 'text';
        value.value = option.dataset.default;
    };
    operation.addEventListener('change', syncParameter);
    syncParameter();

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = form.querySelector('button[type="submit"]');
        FoodHub.setLoading(button, true);

        try {
            const data = await FoodHub.request(form.action, 'POST', { operation: operation.value, value: value.value });
            document.getElementById('soap-placeholder').hidden = true;
            document.getElementById('soap-result').hidden = false;
            document.getElementById('soap-meta').textContent = `${data.summary} · ${data.durationMs} ms · POST ${data.endpoint}`;
            document.getElementById('soap-action').textContent = `SOAPAction: "${data.soapAction}"`;
            document.getElementById('soap-request').innerHTML = FoodHub.highlightXml(data.request);
            document.getElementById('soap-response').innerHTML = FoodHub.highlightXml(data.response);

            const fault = document.getElementById('soap-fault');
            fault.hidden = !data.fault;
            if (data.fault) fault.textContent = `SOAP Fault [${data.fault.code}]: ${data.fault.message}`;
        } catch (error) {
            FoodHub.toast(error.message, 'danger');
        } finally {
            FoodHub.setLoading(button, false);
        }
    });
})();
</script>
@endpush
