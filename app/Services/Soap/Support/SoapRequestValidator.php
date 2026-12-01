<?php

namespace App\Services\Soap\Support;

use App\Services\Soap\Contract\ServiceContract;
use DOMDocument;
use DOMElement;

/**
 * Checks an incoming SOAP message against the service contract before it is
 * handed to PHP's SoapServer, so that a malformed request is answered with a
 * clear "Client" SOAP Fault (instead of SoapServer's generic "Internal Error").
 *
 * It verifies: well-formed XML without a DTD, a SOAP 1.1 envelope, a known
 * operation in the service namespace, the presence of every parameter and
 * the lexical form of int / boolean / decimal values.
 */
class SoapRequestValidator
{
    private const SOAP_ENVELOPE = 'http://schemas.xmlsoap.org/soap/envelope/';

    private const XSI = 'http://www.w3.org/2001/XMLSchema-instance';

    /** @throws InvalidSoapRequest */
    public function validate(string $xml): void
    {
        if (trim($xml) === '') {
            throw new InvalidSoapRequest('The request body is empty. Send a SOAP 1.1 envelope using HTTP POST.');
        }
        if (stripos($xml, '<!DOCTYPE') !== false) {
            throw new InvalidSoapRequest('Document type declarations (DTD) are not allowed in SOAP messages.');
        }

        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $loaded = $document->loadXML($xml, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $loaded) {
            throw new InvalidSoapRequest('The request is not well-formed XML.');
        }

        $envelope = $document->documentElement;
        if ($envelope->localName !== 'Envelope' || $envelope->namespaceURI !== self::SOAP_ENVELOPE) {
            throw new InvalidSoapRequest('Only SOAP 1.1 envelopes are supported by this service.', 'VersionMismatch');
        }

        $body = $this->child($envelope, 'Body', self::SOAP_ENVELOPE);
        $call = $body ? $this->firstElement($body) : null;
        if (! $call) {
            throw new InvalidSoapRequest('The SOAP Body does not contain an operation.');
        }

        $operation = ServiceContract::operations()[$call->localName] ?? null;
        if (! $operation || $call->namespaceURI !== config('soap.namespace')) {
            throw new InvalidSoapRequest(
                "Unknown operation \"{$call->localName}\". See the WSDL for the operations of this service (namespace ".config('soap.namespace').').'
            );
        }

        foreach ($operation['input'] as $parameter => $type) {
            $element = $this->child($call, $parameter);
            if (! $element) {
                throw new InvalidSoapRequest("Missing parameter \"{$parameter}\" for operation {$call->localName}.");
            }
            $this->validateValue($element, $type, $parameter);
        }

        $header = $this->child($envelope, 'Header', self::SOAP_ENVELOPE);
        $auth = $header ? $this->child($header, 'AuthHeader') : null;
        if ($auth) {
            $this->validateValue($auth, 'AuthHeader', 'AuthHeader');
        }
    }

    private function validateValue(DOMElement $element, string $type, string $label): void
    {
        if (in_array($element->getAttributeNS(self::XSI, 'nil'), ['true', '1'], true)) {
            return;
        }

        $type = rtrim($type, '?');
        $value = trim($element->textContent);

        $problem = match ($type) {
            'int' => preg_match('/^[+-]?\d{1,9}$/', $value) ? null : 'a whole number',
            'boolean' => in_array($value, ['true', 'false', '1', '0'], true) ? null : 'true or false',
            'decimal' => preg_match('/^[+-]?(\d+(\.\d*)?|\.\d+)$/', $value) ? null : 'a decimal number',
            default => null,
        };

        if ($problem) {
            throw new InvalidSoapRequest("The value of \"{$label}\" must be {$problem}.");
        }

        foreach (ServiceContract::types()[$type] ?? [] as $field => $fieldType) {
            $child = $this->child($element, $field);

            if ($child) {
                $this->validateValue($child, $fieldType, "{$label}.{$field}");
            } elseif (! str_ends_with($fieldType, '?')) {
                throw new InvalidSoapRequest("Missing element \"{$field}\" in \"{$label}\".");
            }
        }
    }

    private function child(DOMElement $parent, string $localName, ?string $namespace = null): ?DOMElement
    {
        foreach ($parent->childNodes as $node) {
            if ($node instanceof DOMElement && $node->localName === $localName
                && ($namespace === null || $node->namespaceURI === $namespace)) {
                return $node;
            }
        }

        return null;
    }

    private function firstElement(DOMElement $parent): ?DOMElement
    {
        foreach ($parent->childNodes as $node) {
            if ($node instanceof DOMElement) {
                return $node;
            }
        }

        return null;
    }
}
