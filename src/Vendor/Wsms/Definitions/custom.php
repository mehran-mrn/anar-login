<?php
return array (
  'class' => 'custom',
  'file' => 'class-wpsms-gateway-custom.php',
  'name' => 'Custom',
  'sha256' => 'f6291ba9cd16c969e7c91858dfcdc01672d2aca08fd49d0fc8255f241a665775',
  'fields' => 
  array (
    'api_url' => 
    array (
      'label' => 'Send SMS API URL',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter the Send SMS URL for the SMS gateway API where the SMS requests will be sent. This URL is provided by the SMS gateway service.',
    ),
    'http_headers' => 
    array (
      'label' => 'HTTP Headers',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'One Header-Name: value per line. Example: Content-Type: application/json, Authorization: Bearer YOUR_TOKEN.',
    ),
    'body_format' => 
    array (
      'label' => 'Body Format',
      'type' => 'select',
      'options' => 
      array (
        'key_value' => 'Key-Value',
        'raw_json' => 'Raw JSON',
      ),
      'placeholder' => '',
      'help' => 'Choose how the request body is built. Use Key-Value for simple flat APIs, or Raw JSON for Postman-style payloads with nested objects or arrays.',
    ),
    'http_parameters' => 
    array (
      'label' => 'HTTP Parameters',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'One key:value per line. Placeholders: {from}, {to}, {message}. Wrap a value in square brackets to send it as a JSON array. Example: to:{to}, message:{message}, recipients:[{to}]',
    ),
    'raw_payload' => 
    array (
      'label' => 'Request Body (JSON)',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Paste the full JSON payload, just like in Postman. Placeholders {from}, {to}, {message}, {recipients} are replaced at send time. Any other keys are sent as-is, so you can add provider-specific fields (sender, route, callback URL, etc.). Example:{
  "body": "{message}",
  "originator": "{from}",
  "recipients": [{recipients}],
  "route": "business",
  "reference": "wsms-order-42"
}',
    ),
    'is_post_body' => 
    array (
      'label' => 'Send As POST',
      'type' => 'select',
      'options' => 
      array (
        'no' => 'No',
        'yes' => 'Yes',
      ),
      'placeholder' => '',
      'help' => 'Send HTTP Parameters as a POST body using the selected encoding, or as URL query parameters.',
    ),
    'post_body_format' => 
    array (
      'label' => 'POST Body Encoding',
      'type' => 'select',
      'options' => 
      array (
        'json' => 'application/json',
        'form_urlencoded' => 'application/x-www-form-urlencoded',
      ),
      'placeholder' => '',
      'help' => 'Choose how Key-Value parameters are encoded when Send As POST is enabled.',
    ),
    'encode_message' => 
    array (
      'label' => 'Encode Message',
      'type' => 'select',
      'options' => 
      array (
        'no' => 'No',
        'yes' => 'Yes',
      ),
      'placeholder' => '',
      'help' => 'Select \'Yes\' to encode the SMS message content to ensure compatibility with the gateway. Encoding may be necessary for special characters or binary data',
    ),
    'from' => 
    array (
      'label' => 'Sender Name',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Sender Name',
    ),
  ),
  'required' => 
  array (
    0 => 'api_url',
    1 => 'http_headers',
    2 => 'body_format',
    3 => 'http_parameters',
    4 => 'raw_payload',
    5 => 'is_post_body',
    6 => 'post_body_format',
    7 => 'encode_message',
    8 => 'from',
  ),
  'phone_format' => 'e164',
  'region' => 'international',
  'soap' => false,
  'legacy_http' => false,
  'template' => false,
);
