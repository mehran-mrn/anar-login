"""Vendor GPL gateway transports without requiring WSMS. No provider is contacted."""
import argparse
import hashlib
import json
import re
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
parser = argparse.ArgumentParser(description=__doc__)
parser.add_argument('source', type=Path)
args = parser.parse_args()
source = args.source
target = ROOT / 'src/Vendor/Wsms'
(target / 'Gateways').mkdir(parents=True, exist_ok=True)
manifest = {}
for path in sorted((source / 'includes/gateways').glob('*.php')):
    text = path.read_text(encoding='utf-8-sig')
    match = re.search(r'class\s+(\w+)\s+extends', text)
    if not match or match[1] in ('Default_Gateway', 'test'):
        continue
    name = match[1]
    slug = path.stem.replace('class-wpsms-gateway-', '').lower()
    text = text.replace('WP_SMS\\', 'Anar\\Login\\Vendor\\Wsms\\')
    text = text.replace("'wp-sms'", "'anar-gateways'")
    text = text.replace('namespace Anar\\Login\\Vendor\\Wsms\\Gateway;', 'namespace Anar\\Login\\Vendor\\Wsms\\Gateway;\n\nrequire_once dirname( __DIR__ ) . "/Runtime.php";')
    text = text.replace("class_exists('nusoap_client')", "class_exists('SoapClient')").replace('new \\nusoap_client(', 'new \\Anar\\Login\\Vendor\\Wsms\\LegacySoap(').replace('new \\SoapClient(', 'new \\Anar\\Login\\Vendor\\Wsms\\SafeSoap(')
    text = text.replace("class_exists('WebsmsClient')", "class_exists('SoapClient')").replace('new \\WebsmsClient(', 'new \\Anar\\Login\\Vendor\\Wsms\\WebsmsClient(')
    text = text.replace("<?php\n", "<?php\n" + '/**\n * Adapted for Anar Toolkit on 2026-12-08 from WSMS 7.2.15.\n * Upstream: VeronaLabs and contributors, GPL-2.0-or-later.\n * Changes: isolated namespace/hooks, safe HTTP/SOAP compatibility and dependency removal.\n * Original source hashes and license: ../manifest.json and ../LICENSE.txt.\n */\n', 1)
    # Prefix third-party hooks to avoid interacting with an installed WP SMS.
    text = re.sub(r"(['\"])wp_sms_", r'\1anar_vendor_sms_', text)
    if slug == 'instantalerts':
        text = text.replace("$result = file_get_contents($this->wsdl_link . 'web/send/?apikey=' . $this->has_key . '&sender=' . $this->from . '&to=' . $to . '&message=' . $msg . '&format=json');", "$result = json_decode(file_get_contents($this->wsdl_link . 'web/send/?apikey=' . $this->has_key . '&sender=' . $this->from . '&to=' . $to . '&message=' . $msg . '&format=json'), true);")
    if slug == '_textplode':
        # PHP 7.4 has no throw expressions; zero is a valid account balance.
        original = "return $response->data[0]->credits ?? throw new Exception(esc_html__('Unable to retrieve balance.', 'anar-gateways'));"
        replacement = "$credits = $response->data[0]->credits ?? null;\n            if ($credits === null) {\n                throw new Exception(esc_html__('Unable to retrieve balance.', 'anar-gateways'));\n            }\n            return $credits;"
        if original not in text:
            raise ValueError('Review the upstream Textplode credit implementation before importing.')
        text = text.replace(original, replacement)
    if slug == 'uwaziimobile':
        text = text.replace("if (false === ($token = get_transient('wpsms_uwazii_token'))) {", "$cache = 'anar_uwazii_' . hash_hmac('sha256', $this->username . '|' . $this->password, wp_salt('auth'));\n        $token = \\Anar\\Login\\Infrastructure\\Secrets::open(get_transient($cache), $cache);\n        if (false === $token) {")
        text = text.replace("set_transient('wpsms_uwazii_token', $token, HOUR_IN_SECONDS * 4);", 'if (\\Anar\\Login\\Auth\\CredentialService::available()) {\n                    set_transient($cache, \\Anar\\Login\\Infrastructure\\Secrets::seal($token, $cache), HOUR_IN_SECONDS * 4);\n                }')
    # WordPress safe HTTP wrapper is in the gateway namespace.
    (target / 'Gateways' / path.name).write_text(text, encoding='utf-8', newline='\n')
    manifest[slug] = {'class': name, 'file': path.name, 'name': slug.replace('_', ' ').title(), 'sha256': hashlib.sha256(path.read_bytes()).hexdigest()}
(target / 'LICENSE.txt').write_bytes((source / 'LICENSE').read_bytes())
(target / 'manifest.json').write_text(json.dumps({'source': 'https://wordpress.org/plugins/wp-sms/', 'version': '7.2.15', 'license': 'GPL-2.0-or-later', 'gateways': manifest}, ensure_ascii=False, indent=2), encoding='utf-8')
exception = (source / 'src/Exceptions/SmsGatewayException.php').read_text(encoding='utf-8-sig').replace('WP_SMS\\', 'Anar\\Login\\Vendor\\Wsms\\').replace("'wp-sms'", "'anar-gateways'")
(target / 'Exceptions').mkdir(exist_ok=True)
(target / 'Exceptions/SmsGatewayException.php').write_text(exception, encoding='utf-8')
print(f'{len(manifest)} gateway transports imported with source hashes and GPL license.')

for name in ['wp-sms-fa_IR.mo', 'wp-sms-fa_IR.l10n.php']:
    (target / name).write_bytes((source / 'languages' / name).read_bytes())
