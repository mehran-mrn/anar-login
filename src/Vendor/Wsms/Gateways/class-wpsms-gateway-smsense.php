<?php
/**
 * Adapted for Anar Toolkit on 2026-12-08 from WSMS 7.2.15.
 * Upstream: VeronaLabs and contributors, GPL-2.0-or-later.
 * Changes: isolated namespace/hooks, safe HTTP/SOAP compatibility and dependency removal.
 * Original source hashes and license: ../manifest.json and ../LICENSE.txt.
 */

namespace Anar\Login\Vendor\Wsms\Gateway;

require_once dirname( __DIR__ ) . "/Runtime.php";

if (!defined('ABSPATH')) exit; // Exit if accessed directly

require_once __DIR__ . '/class-wpsms-gateway-globalvoice.php';

/**
 * SMSense (smsense.com) by Global Voice. It uses the same REST API as Global Voice,
 * served from the SMSense retail host.
 */
class smsense extends globalvoice
{
    protected $wsdl_link = "https://retail.smsense.com/rest/";
    public $tariff = "https://smsense.com/";

    public function __construct()
    {
        parent::__construct();
        $this->help = 'Enter the API Token from your SMSense account.';
    }
}
