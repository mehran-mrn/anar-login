"""Verify shipped adapters and lint the actual WordPress.org payload."""

from pathlib import Path
import importlib.util
import subprocess
import tempfile
import zipfile

ROOT = Path(__file__).resolve().parents[1]
spec = importlib.util.spec_from_file_location('anar_package', ROOT / 'tools/package.py')
package = importlib.util.module_from_spec(spec)
spec.loader.exec_module(package)
release_spec = importlib.util.spec_from_file_location('anar_prepare_release', ROOT / 'tools/prepare-release.py')
release = importlib.util.module_from_spec(release_spec)
release_spec.loader.exec_module(release)
readme_spec = importlib.util.spec_from_file_location('anar_readme', ROOT / 'tools/check_readme.py')
readme_check = importlib.util.module_from_spec(readme_spec)
readme_spec.loader.exec_module(readme_check)
checks = 0

def verify(condition, message):
    global checks
    if not condition:
        raise AssertionError(message)
    checks += 1

verify(readme_check.description_word_count('== Description ==\nShort summary\n== External services ==\nService details') == 7, 'Custom sections contribute to the description length')
verify(readme_check.description_word_count('== Description ==\nShort summary\n== Frequently Asked Questions ==\n' + 'answer ' * 2600) == 3, 'Recognized FAQ content is not counted as description')
try:
    readme_check.validate('== Description ==\n' + 'word ' * 2500)
    verify(False, 'An overlong merged description must fail release checks')
except ValueError:
    verify(True, 'An overlong merged description is rejected')

with tempfile.TemporaryDirectory(prefix='anar-release-qa-') as folder:
    temporary = Path(folder).resolve()
    for profile in ('wordpress', 'development'):
        archive = temporary / (profile + '.zip')
        package.build(archive, profile)
        with zipfile.ZipFile(archive) as bundle:
            names = bundle.namelist()
            verify(all(name.startswith('anar-toolkit/') for name in names), 'Release folder matches proposed slug')
            verify(not any('/vendor/' in name or '/tests/' in name or '/tools/' in name for name in names), 'Development dependencies excluded')
            verify(not any(name.endswith(('.po', '.pot')) for name in names), 'Translation editing sources excluded')
            verify('anar-toolkit/languages/anar-toolkit-fa_IR.mo' in names, 'Persian runtime MO is available without a separate language pack')
            verify('anar-toolkit/languages/anar-toolkit-fa_IR.l10n.php' in names, 'Persian PHP catalog is included for modern WordPress')
            for required in ('src/Auth/GoogleClient.php', 'src/Admin/GoogleSetupTest.php', 'src/Frontend/LoginFeedback.php', 'assets/js/google-test.js'):
                verify('anar-toolkit/' + required in names, 'Google setup-test runtime included: ' + required)
            verify(not any('/languages/anar-login-' in name for name in names), 'Unused legacy text-domain catalogs are excluded')
            for required in ('src/Messaging/Providers/Bale.php', 'src/Commerce/CappedDiscount.php', 'src/Integrations/Elementor.php', 'src/Integrations/ElementorWidget.php', 'src/Admin/InvoicePreview.php', 'assets/js/invoice-preview.js'):
                verify('anar-toolkit/' + required in names, 'Store update runtime included: ' + required)
            verify('= Bale Safir OTP (optional) =' in bundle.read('anar-toolkit/readme.txt').decode('utf-8'), 'Bale external-service processing is disclosed')
            verify('anar-toolkit/src/Messaging/Providers/Melipayamak.php' in names, 'Meli Payamak retained')
            verify('anar-toolkit/src/Messaging/Providers/IPPanel.php' in names, 'IPPanel included in every profile')
            verify('anar-toolkit/src/Messaging/Providers/Panelchi.php' in names, 'Panelchi included in every profile')
            verify('anar-toolkit/src/Messaging/Providers/MaxSms.php' in names, 'MaxSMS included in every profile')
            for required in ('src/Partners/MeliSignup.php', 'src/Api/MeliSignupController.php', 'src/Admin/MeliOffer.php', 'assets/js/meli-signup.js', 'assets/css/meli-signup.css'):
                verify('anar-toolkit/' + required in names, 'Partner signup runtime included: ' + required)
            verify(not any('meli-partner.php' in name for name in names), 'Private affiliate broker is excluded from public distribution')
            for required in ('src/Balance/Gateways.php', 'src/Balance/Accounts.php', 'src/Balance/Monitor.php', 'src/Admin/BalancePage.php', 'assets/js/balance.js', 'assets/css/balance.css'):
                verify('anar-toolkit/' + required in names, 'Balance runtime included: ' + required)
            verify(not any(b'X-Affiliate-Api-Token' in bundle.read(name) for name in names), 'Private affiliate authentication stays outside the distributed payload')
            header = bundle.read('anar-toolkit/anar-login.php').decode('utf-8')
            verify('Text Domain:       anar-toolkit' in header, 'Gettext domain matches release folder')
            title = 'Anar SMS Toolkit – SMS Login, Recovery & Marketing for WooCommerce'
            verify(f'Plugin Name:       {title}\n' in header, 'The package uses the full plugin name')
            sender = bundle.read('anar-toolkit/src/Messaging/NotificationSender.php').decode('utf-8')
            verify('send_template' in sender and 'send_text' in sender and 'https://' not in sender, 'Commerce messages use the provider transports; no endpoint is duplicated')
            for adapter, endpoint in (('IPPanel', 'edge.ippanel.com'), ('Panelchi', 'api.panelchi.com'), ('Melipayamak', 'payamak-panel.com'), ('Kavenegar', 'api.kavenegar.com'), ('SmsIr', 'api.sms.ir'), ('FarazSms', 'ippanel.com/patterns')):
                source = bundle.read('anar-toolkit/src/Messaging/Providers/' + adapter + '.php').decode('utf-8')
                verify(endpoint in source and 'function send_template' in source, adapter + ' owns its single commerce/OTP transport')
            registry = bundle.read('anar-toolkit/src/Messaging/ProviderRegistry.php').decode('utf-8')
            verify('IPPanel::class' in registry and 'Panelchi::class' in registry, 'Registry matches shipped adapters')
            verify('MaxSms::class' in registry, 'MaxSMS registered in the public runtime')
            readme = bundle.read('anar-toolkit/readme.txt').decode('utf-8')
            verify(readme.startswith(f'=== {title} ===\n'), 'The directory title matches the plugin name')
            verify(readme_check.validate(readme) < 2500, 'WordPress description includes custom sections without truncation')
            verify('https://www.melipayamak.com/rules/' in readme, 'Official Meli Payamak terms retained')
            verify('Optional Meli Payamak partner registration' in readme and 'commission' in readme and 'https://mrnwp.ir/privacy/' in readme, 'Optional registration and affiliate data flow are disclosed')
            verify('Optional SMS account balance monitoring' in readme and 'off by default' in readme and 'account/info' in readme, 'Balance opt-in, endpoints and native-unit behavior are disclosed')
            verify('= IPPanel =' in readme and '= Panelchi =' in readme, 'Public documentation matches shipped providers')
            verify('https://docs.panelchi.com/redoc/' in readme, 'Panelchi API documented')
            verify('= MaxSMS =' in readme and 'https://maxsms.co/webservice/' in readme, 'MaxSMS service and shared infrastructure disclosed')
            if profile == 'wordpress':
                bundle.extractall(temporary / 'public')
                try:
                    release.prepare(archive, temporary / 'wrong-tag', '999.999.999')
                    verify(False, 'Mismatched release tag must fail')
                except ValueError:
                    verify(True, 'Mismatched release tag rejected')
                verify(not (temporary / 'wrong-tag').exists(), 'Invalid release cannot produce a deployable directory')
                release.prepare(archive, temporary / 'release')
                verify((temporary / 'release/anar-toolkit/src/Messaging/Providers/Panelchi.php').is_file(), 'Validated runtime includes Panelchi')
    verify((ROOT / 'src/Messaging/Providers/IPPanel.php').is_file(), 'Development source still retains IPPanel')
    for php in (temporary / 'public').rglob('*.php'):
        result = subprocess.run(['php', '-l', str(php)], capture_output=True, text=True)
        verify(result.returncode == 0, 'PHP lint: ' + str(php.relative_to(temporary)))

print(str(checks) + ' release checks passed, including lint of the packaged PHP files.')
