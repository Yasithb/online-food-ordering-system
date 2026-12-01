{{--
    SOAP inspector (demonstration aid, enabled with SOAP_DEBUG_PANEL=true).
    Lists every SOAP request/response the SoapClient exchanged with the
    SoapServer while this page was being built. Secrets are masked.
--}}
@php($soapExchanges = config('soap.debug_panel') ? app(\App\Services\Soap\Clients\FoodServiceClient::class)->exchanges() : [])

@if (config('soap.debug_panel'))
    <button class="soap-fab" type="button" data-bs-toggle="offcanvas" data-bs-target="#soap-inspector" aria-controls="soap-inspector">
        <i class="bi bi-braces"></i> SOAP <span class="count">{{ count($soapExchanges) }}</span>
    </button>

    <div class="offcanvas offcanvas-bottom" tabindex="-1" id="soap-inspector" style="height: 75vh">
        <div class="offcanvas-header border-bottom">
            <div>
                <h5 class="offcanvas-title mb-0"><i class="bi bi-braces text-brand me-1"></i> SOAP activity for this page</h5>
                <small class="text-muted">
                    {{ count($soapExchanges) }} call(s) · SoapClient → <code>{{ config('soap.endpoint') }}</code> → SoapServer → MySQL
                </small>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body">
            @forelse ($soapExchanges as $index => $exchange)
                <div class="accordion mb-2" id="soap-exchange-{{ $index }}">
                    <div class="accordion-item border rounded-3 overflow-hidden">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed py-2" type="button" data-bs-toggle="collapse" data-bs-target="#soap-exchange-body-{{ $index }}">
                                <span class="badge {{ $exchange['fault'] ? 'text-bg-danger' : 'text-bg-success' }} me-2">{{ $exchange['fault'] ? 'Fault' : 'OK' }}</span>
                                <strong class="me-2">{{ $exchange['operation'] }}</strong>
                                <small class="text-muted">{{ $exchange['durationMs'] }} ms</small>
                            </button>
                        </h2>
                        <div id="soap-exchange-body-{{ $index }}" class="accordion-collapse collapse" data-bs-parent="#soap-exchange-{{ $index }}">
                            <div class="accordion-body">
                                <div class="row g-3">
                                    <div class="col-lg-6">
                                        <div class="small fw-bold mb-1"><i class="bi bi-arrow-up-right-circle text-brand"></i> SOAP request</div>
                                        <pre class="xml-view" data-highlight>{{ pretty_xml($exchange['request']) }}</pre>
                                    </div>
                                    <div class="col-lg-6">
                                        <div class="small fw-bold mb-1"><i class="bi bi-arrow-down-left-circle text-success"></i> SOAP response</div>
                                        <pre class="xml-view" data-highlight>{{ pretty_xml($exchange['response']) }}</pre>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <p class="text-muted mb-0">No SOAP calls were needed to build this page.</p>
            @endforelse
            <a href="{{ route('soap.console') }}" class="btn btn-sm btn-outline-brand mt-2">Open the SOAP console</a>
        </div>
    </div>
@endif
