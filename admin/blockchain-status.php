<?php
$pageTitle = 'Blockchain Status';
require_once __DIR__ . '/includes/admin-header.php';
require_once __DIR__ . '/../includes/blockchain-chain.php';
require_once __DIR__ . '/../includes/verifier-client.php';

$s = chainStatus();
$v = verifierStatus();

/** One row of the status table. $ok: true = good, false = problem, null = just information. */
function bcStatusRow(string $label, ?bool $ok, string $value): void
{
  $badge = '';
  if ($ok === true) {
    $badge = '<span style="font-size:.68rem;font-weight:700;text-transform:uppercase;padding:.15rem .55rem;border-radius:999px;background:#d1fae5;color:#059669">OK</span>';
  } elseif ($ok === false) {
    $badge = '<span style="font-size:.68rem;font-weight:700;text-transform:uppercase;padding:.15rem .55rem;border-radius:999px;background:#fee2e2;color:#DC2626">Problem</span>';
  }
  echo '<tr>'
    . '<td style="font-weight:600;white-space:nowrap">' . h($label) . '</td>'
    . '<td style="font-family:monospace;font-size:.82rem;word-break:break-all">' . h($value) . '</td>'
    . '<td style="text-align:right">' . $badge . '</td>'
    . '</tr>';
}

$allGood = $s['enabled'] && $s['reachable'] && $s['chain_id_ok'] && $s['contract_ok'];
?>

<div style="max-width:820px">

  <div
    style="padding:1rem 1.25rem;border-radius:var(--radius-md);margin-bottom:1.25rem;background:<?= $allGood ? '#d1fae5' : '#fef3c7' ?>;color:<?= $allGood ? '#065f46' : '#92400e' ?>;font-weight:600">
    <?php if (!$s['enabled']): ?>
      Blockchain checks are switched off in includes/blockchain-config.php.
    <?php elseif ($allGood): ?>
      Everything looks good: the node is reachable, it is on the right network, and the contract is deployed.
    <?php else: ?>
      Something needs attention — see the problems below.
    <?php endif; ?>
  </div>

  <div style="background:var(--white);border-radius:var(--radius-md);border:1px solid var(--gray-200)">
    <div class="table-wrap" style="border:none;border-radius:0">
      <table>
        <tbody>
          <?php
          bcStatusRow('Blockchain checks on the site', null, $s['enabled'] ? 'Switched on' : 'Switched off');
          bcStatusRow('Network', null, $s['network_name']);
          bcStatusRow('Node address (RPC)', null, $s['rpc_url']);
          bcStatusRow('Node reachable', $s['reachable'], $s['reachable'] ? 'Yes' : 'No');
          if ($s['reachable']) {
            bcStatusRow('Chain ID', $s['chain_id_ok'], 'Found ' . $s['chain_id'] . ', expected ' . $s['expected_chain_id']);
          }
          bcStatusRow('Contract address', null, $s['contract_address']);
          if ($s['reachable']) {
            bcStatusRow('Contract deployed there', $s['contract_ok'], $s['contract_ok'] ? 'Yes' : 'No');
          }
          if ($s['owner']) {
            bcStatusRow('Contract owner wallet', null, $s['owner']);
          }
          // Which engine answers on the verify page, and (unless it is PHP-only) is the Python service up?
          $engineText = ['auto' => 'Auto: Python service, with the built-in PHP check as backup',
                         'python' => 'Python service only',
                         'php' => 'Built-in PHP check only'][$v['mode']];
          bcStatusRow('Verification engine', null, $engineText);
          if ($v['mode'] !== 'php') {
            bcStatusRow('Python service (' . $v['url'] . ')', $v['reachable'] ? true : ($v['mode'] === 'python' ? false : null),
              $v['reachable'] ? 'Running, version ' . $v['version'] : 'Not running' . ($v['mode'] === 'auto' ? ' (the PHP check is being used instead)' : ''));
          }
          ?>
        </tbody>
      </table>
    </div>
  </div>

  <?php if ($s['errors']): ?>
    <div
      style="margin-top:1.25rem;background:var(--white);border-radius:var(--radius-md);border:1px solid #fecaca;padding:1rem 1.25rem">
      <h3 style="font-size:.95rem;color:#991b1b;margin-bottom:.5rem">Problems</h3>
      <ul style="margin:0;padding-left:1.1rem;font-size:.85rem;color:var(--gray-700);line-height:1.7">
        <?php foreach ($s['errors'] as $err): ?>
          <li><?= h($err) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <p style="font-size:.75rem;color:var(--gray-400);margin-top:1rem">
    This page only reads from the blockchain. It changes nothing.
  </p>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
