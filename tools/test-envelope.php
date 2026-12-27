<?php
/**
 * Self-check for Envelope, run against IndusInd's own recorded payloads.
 *
 * The point is not that the class compiles: it is that the paths the journey depends on
 * really exist in the insurer's real JSON, and that carrying the envelope forward loses
 * nothing. Run:  php tools/test-envelope.php
 */
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

use OneClick\Insurer\Envelope;
use OneClick\Insurer\GatewayException;

$mockDir = ONECLICK_ROOT . '/storage/mock/pa2957';
if (!is_dir($mockDir)) {
    fwrite(STDERR, "Missing {$mockDir}. Run: php tools/extract-kit-mocks.php\n");
    exit(1);
}

$failures = 0;
function check(string $label, bool $ok, string $detail = ''): void
{
    global $failures;
    if ($ok) {
        echo "  PASS  {$label}\n";
    } else {
        $failures++;
        echo "  FAIL  {$label}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    }
}

// json_decode with the BOM stripped: the kit's files are UTF-8 with BOM.
function loadMock(string $path): Envelope
{
    $raw = file_get_contents($path);
    $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);
    return Envelope::fromJson($raw);
}

echo "Envelope self-check (IndusInd PA 2957, real kit payloads)\n\n";

$premium  = loadMock("{$mockDir}/premium-response.json");
$proposal = loadMock("{$mockDir}/proposal-response.json");

echo "Reading paths the journey depends on:\n";
check('Premium.FinalPremium', $premium->get('Premium.FinalPremium') === '398162.00',
      'got ' . var_export($premium->get('Premium.FinalPremium'), true));
check('Premium.NetPremium', $premium->get('Premium.NetPremium') === '337425.0');
check('GST line amount', $premium->get('Premium.LstTaxComponentDetails.0.Amount') === '60736.5');
check('GST line name is IGST', $premium->get('Premium.LstTaxComponentDetails.0.TaxName') === 'IGST');
check('Policy.ProductCode', $premium->get('Policy.ProductCode') === '2957');
check('list index path (insured 0 name)', $premium->get('InsuredDetailsList.0.FirstName') === 'Sachin');
check('list index path (insured 2 exists)', $premium->get('InsuredDetailsList.2') !== null);
check('deep address path',
      $premium->get('ClientDetails.ClientAddress.CommunicationAddress.Pincode') === '110001');

echo "\nProposal creation output:\n";
check('Policy.ProposalNo', $proposal->get('Policy.ProposalNo') === 'R24012500038',
      'got ' . var_export($proposal->get('Policy.ProposalNo'), true));
check('Policy.QuoteNo', $proposal->get('Policy.QuoteNo') === '9202225Q29570006837');
check('referral is detected', str_contains((string) $proposal->referralMessage(), 'reffered to approver'),
      'got ' . var_export($proposal->referralMessage(), true));
check('no hard error reported', $proposal->errorMessage() === null,
      'got ' . var_export($proposal->errorMessage(), true));

echo "\nMissing paths behave:\n";
check('absent path returns default', $premium->get('Nope.Nothing', 'fallback') === 'fallback');
check('has() false for absent', $premium->has('Nope.Nothing') === false);
check('has() true for present', $premium->has('Premium.FinalPremium') === true);
$threw = false;
try { $premium->require('Policy.PolicyNumberThatDoesNotExist'); } catch (GatewayException) { $threw = true; }
check('require() throws on missing', $threw);

echo "\nImmutability and deep writes:\n";
$withNominee = $premium->with('NomineeDetails.NomineeName', 'Priya Tawar');
check('with() sets a deep path', $withNominee->get('NomineeDetails.NomineeName') === 'Priya Tawar');
check('original envelope unchanged', $premium->get('NomineeDetails.NomineeName') === null);
$nested = $premium->with('A.B.C.D', 42);
check('with() creates missing nodes', $nested->get('A.B.C.D') === 42);
$multi = $premium->withAll(['UserID' => 'OC123', 'AuthToken' => 'tok']);
check('withAll() applies several', $multi->get('UserID') === 'OC123' && $multi->get('AuthToken') === 'tok');

echo "\nThe carry-forward guarantee (nothing silently dropped):\n";
$before = $premium->toArray();
$after  = Envelope::fromJson($premium->toJson())->toArray();
check('round-trip preserves top-level key count',
      count($before) === count($after), count($before) . ' vs ' . count($after));
check('round-trip is byte-identical in structure', $before == $after);
$enriched = $premium->with('NomineeDetails.NomineeName', 'Priya')->toArray();
check('enriching keeps every original top-level key',
      count(array_diff(array_keys($before), array_keys($enriched))) === 0);
check('premium response really is the proposal request shape',
      count(array_diff(array_keys($before), array_keys($proposal->toArray()))) === 0,
      'this is the assumption the whole design rests on');

echo "\n" . ($failures === 0
    ? "All checks passed.\n"
    : "{$failures} check(s) FAILED.\n");

exit($failures === 0 ? 0 : 1);
