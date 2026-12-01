<?php

namespace App\Services\Soap\Contract;

use DOMDocument;
use RuntimeException;

/**
 * Builds the WSDL 1.1 document (SOAP 1.1, rpc/literal binding) that describes
 * the service defined in ServiceContract.
 */
class WsdlGenerator
{
    private const XSD_TYPES = ['int', 'string', 'decimal', 'boolean', 'dateTime', 'date'];

    public function generate(?string $endpoint = null): string
    {
        $namespace = config('soap.namespace');
        $service = config('soap.service_name');
        $endpoint = htmlspecialchars($endpoint ?? config('soap.endpoint'), ENT_XML1 | ENT_QUOTES);

        $types = ServiceContract::types();
        $operations = ServiceContract::operations();

        $schema = '';
        foreach ($types as $name => $fields) {
            $schema .= $this->complexType($name, $fields);
        }
        foreach ($this->arrayTypes($types, $operations) as $itemType) {
            $schema .= sprintf(
                '<xsd:complexType name="%1$sArray"><xsd:sequence>'.
                '<xsd:element name="item" type="tns:%1$s" minOccurs="0" maxOccurs="unbounded"/>'.
                '</xsd:sequence></xsd:complexType>',
                $itemType
            );
        }
        $schema .= '<xsd:element name="AuthHeader" type="tns:AuthHeader"/>';

        $messages = '<message name="AuthHeader"><part name="AuthHeader" element="tns:AuthHeader"/></message>';
        $portType = '';
        $binding = '';

        foreach ($operations as $name => $operation) {
            $parts = '';
            foreach ($operation['input'] as $parameter => $type) {
                $parts .= sprintf('<part name="%s" type="%s"/>', $parameter, $this->typeReference($type));
            }

            $messages .= sprintf('<message name="%sRequest">%s</message>', $name, $parts);
            $messages .= sprintf(
                '<message name="%sResponse"><part name="return" type="%s"/></message>',
                $name, $this->typeReference($operation['output'])
            );

            $portType .= sprintf(
                '<operation name="%1$s"><documentation>%2$s (Access: %3$s)</documentation>'.
                '<input message="tns:%1$sRequest"/><output message="tns:%1$sResponse"/></operation>',
                $name, htmlspecialchars($operation['doc'], ENT_XML1), $operation['access']
            );

            $binding .= sprintf(
                '<operation name="%1$s"><soap:operation soapAction="%2$s#%1$s" style="rpc"/>'.
                '<input><soap:body use="literal" namespace="%2$s"/>'.
                '<soap:header message="tns:AuthHeader" part="AuthHeader" use="literal"/></input>'.
                '<output><soap:body use="literal" namespace="%2$s"/></output></operation>',
                $name, $namespace
            );
        }

        $xml = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<definitions name="{$service}"
    targetNamespace="{$namespace}"
    xmlns="http://schemas.xmlsoap.org/wsdl/"
    xmlns:tns="{$namespace}"
    xmlns:soap="http://schemas.xmlsoap.org/wsdl/soap/"
    xmlns:xsd="http://www.w3.org/2001/XMLSchema">
  <documentation>Online Food Ordering System - SOAP 1.1 web service (rpc/literal). Generated from App\\Services\\Soap\\Contract\\ServiceContract; do not edit by hand.</documentation>
  <types><xsd:schema targetNamespace="{$namespace}">{$schema}</xsd:schema></types>
  {$messages}
  <portType name="FoodOrderingPortType">{$portType}</portType>
  <binding name="FoodOrderingBinding" type="tns:FoodOrderingPortType">
    <soap:binding style="rpc" transport="http://schemas.xmlsoap.org/soap/http"/>{$binding}
  </binding>
  <service name="{$service}">
    <documentation>Food catalogue, customer, cart, order and administration operations.</documentation>
    <port name="FoodOrderingPort" binding="tns:FoodOrderingBinding"><soap:address location="{$endpoint}"/></port>
  </service>
</definitions>
XML;

        $document = new DOMDocument('1.0', 'UTF-8');
        $document->preserveWhiteSpace = false;
        $document->formatOutput = true;

        if (! $document->loadXML($xml)) {
            throw new RuntimeException('The generated WSDL is not well-formed XML.');
        }

        return $document->saveXML();
    }

    private function complexType(string $name, array $fields): string
    {
        $elements = '';
        foreach ($fields as $field => $type) {
            $optional = str_ends_with($type, '?');
            $elements .= sprintf(
                '<xsd:element name="%s" type="%s"%s/>',
                $field,
                $this->typeReference(rtrim($type, '?')),
                $optional ? ' minOccurs="0" nillable="true"' : ''
            );
        }

        return sprintf('<xsd:complexType name="%s"><xsd:sequence>%s</xsd:sequence></xsd:complexType>', $name, $elements);
    }

    private function typeReference(string $type): string
    {
        $type = rtrim($type, '?');

        if (str_ends_with($type, '[]')) {
            return 'tns:'.substr($type, 0, -2).'Array';
        }

        return (in_array($type, self::XSD_TYPES, true) ? 'xsd:' : 'tns:').$type;
    }

    /** Every item type that is used as a list ("Name[]") anywhere in the contract. */
    private function arrayTypes(array $types, array $operations): array
    {
        $used = [];
        $collect = function (string $type) use (&$used) {
            $type = rtrim($type, '?');
            if (str_ends_with($type, '[]')) {
                $used[substr($type, 0, -2)] = true;
            }
        };

        foreach ($types as $fields) {
            array_map($collect, $fields);
        }
        foreach ($operations as $operation) {
            array_map($collect, $operation['input']);
            $collect($operation['output']);
        }

        return array_keys($used);
    }
}
