<?php
return array (
  'class' => 'textanywhere',
  'file' => 'class-wpsms-gateway-textanywhere.php',
  'name' => 'Textanywhere',
  'sha256' => '9e043bb8cdca27166298885bfd4b129c393a8f55495b178587243cd09d547a01',
  'fields' => 
  array (
    'username' => 
    array (
      'label' => 'Username',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter your account username',
    ),
    'password' => 
    array (
      'label' => 'Password',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter your account password',
    ),
    'apiPassword' => 
    array (
      'label' => 'API Password',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => 'e.g., YourGatewayPassword456',
      'help' => 'Enter your API password get from Account -> API & IPs (If your type of account is new)',
    ),
    'api_key' => 
    array (
      'label' => 'API Key',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Enter the account Token, get from Account -> API & IPs (If your type of account is new)',
    ),
    'from' => 
    array (
      'label' => 'Sender ID type',
      'type' => 'text',
      'options' => 
      array (
      ),
      'placeholder' => '',
      'help' => 'Please select what is your Sender ID type',
    ),
    'accountType' => 
    array (
      'label' => 'Account Type',
      'type' => 'select',
      'options' => 
      array (
        'old' => 'Old',
        'new' => 'New',
      ),
      'placeholder' => '',
      'help' => 'Please select what is your account type.',
    ),
  ),
  'required' => 
  array (
    0 => 'username',
    1 => 'password',
    2 => 'apiPassword',
    3 => 'api_key',
    4 => 'from',
    5 => 'accountType',
  ),
  'phone_format' => 'e164',
  'region' => 'international',
  'soap' => false,
  'legacy_http' => true,
  'template' => false,
);
