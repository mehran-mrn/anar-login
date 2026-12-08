<?php
return array (
  'class' => 'mitto',
  'file' => 'class-wpsms-gateway-mitto.php',
  'name' => 'Mitto',
  'sha256' => 'f4e2f2bb576162b24a8aa1bd3649d29ad21064e164141e23b0f523ae63355522',
  'fields' => 
  array (
    'from' => 
    array (
      'label' => 'Sender Number',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => 'e.g., +1 555 123 4567',
      'help' => 'This is the number or sender ID displayed on recipients’ devices.
It might be a phone number (e.g., +1 555 123 4567) or an alphanumeric ID if supported by your gateway.',
    ),
    'api_key' => 
    array (
      'label' => 'X-Mitto-API-Key',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Your API key. You must include it for every request to send an SMS. Contact Mitto Support to get set up with one.',
    ),
  ),
  'required' => 
  array (
    0 => 'from',
    1 => 'api_key',
  ),
  'phone_format' => 'e164',
  'region' => 'international',
  'soap' => false,
  'legacy_http' => false,
  'template' => false,
);
