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

require_once __DIR__ . '/class-wpsms-gateway-smsdk.php';

/**
 * Former slug of the SMS.dk gateway (renamed to `smsdk`). Sites that saved `prosmsdk` as their gateway keep working.
 */
class prosmsdk extends smsdk
{
}
