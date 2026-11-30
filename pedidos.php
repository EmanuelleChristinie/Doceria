<?php
require_once 'config.php';
$titulo = 'Pedidos';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    if ($acao === 'excluir') {
        $pdo->prepare('DELETE FROM pedidos WHERE id = ?')->execute([$id]);
        flash('Pedido excluído com sucesso.');
    } elseif ($acao === 'status' && in_array($_POST['status'] ?? '', STATUS)) {
        $pdo->prepare('UPDATE pedidos SET status = ? WHERE id = ?')->execute([$_POST['status'], $id]);
        flash('Status do pedido #' . $id . ' atualizado.');
    }
    $qs = str_replace(["\r", "\n"], '', $_POST['qs'] ?? '');
    redirecionar('pedidos.php' . ($qs !== '' ? '?' . $qs : ''));
}

$fStatus = $_GET['status'] ?? '';
$fMod = $_GET['modalidade'] ?? '';
$fLoja = (int)($_GET['loja'] ?? 0);

$sql = 'SELECT p.*, pr.nome AS produto, l.nome AS loja
        FROM pedidos p
        JOIN produtos pr ON pr.id = p.produto_id
        LEFT JOIN lojas l ON l.id = p.loja_id
        WHERE 1=1';
$par = [];
if (in_array($fStatus, STATUS)) { $sql .= ' AND p.status = ?'; $par[] = $fStatus; }
if (isset(MODALIDADES[$fMod])) { $sql .= ' AND p.tipo_entrega = ?'; $par[] = $fMod; }
if ($fLoja > 0) { $sql .= ' AND p.loja_id = ?'; $par[] = $fLoja; }
$sql .= ' ORDER BY p.data_entrega ASC, p.id DESC';
$st = $pdo->prepare($sql);
$st->execute($par);
$pedidos = $st->fetchAll();

$lojas = $pdo->query('SELECT id, nome FROM lojas ORDER BY id')->fetchAll();
$qsAtual = $_SERVER['QUERY_STRING'] ?? '';

require '_header.php';
?>
<div class="pagina-topo">
  <span class="kicker">Gestão</span>
  <h1>Pedidos</h1>
</div>

<div class="painel barra-filtros">
  <input type="search" data-busca-tabela="tabela-pedidos" placeholder="Buscar por cliente, produto ou telefone..." aria-label="Buscar pedido">
  <form method="get" class="filtros-selects">
    <select name="status" class="auto-submit" aria-label="Filtrar por status">
      <option value="">Todos os status</option>
      <?php foreach (STATUS as $s): ?><option <?= $fStatus === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
    </select>
    <select name="modalidade" class="auto-submit" aria-label="Filtrar por modalidade">
      <option value="">Todas as modalidades</option>
      <?php foreach (MODALIDADES as $k => $m): ?><option value="<?= e($k) ?>" <?= $fMod === $k ? 'selected' : '' ?>><?= e($m['rotulo']) ?></option><?php endforeach; ?>
    </select>
    <select name="loja" class="auto-submit" aria-label="Filtrar por loja">
      <option value="0">Todas as lojas</option>
      <?php foreach ($lojas as $l): ?><option value="<?= (int)$l['id'] ?>" <?= $fLoja === (int)$l['id'] ? 'selected' : '' ?>><?= e($l['nome']) ?></option><?php endforeach; ?>
    </select>
  </form>
  <a class="botao" href="pedido_form.php">+ Novo pedido</a>
</div>

<div class="painel tabela-wrap">
  <table id="tabela-pedidos">
    <thead><tr><th>#</th><th>Cliente</th><th>Produto</th><th>Qtd</th><th>Loja / Modalidade</th><th>Data</th><th>Total</th><th>Status</th><th>Ações</th></tr></thead>
    <tbody>
    <?php foreach ($pedidos as $p): $m = MODALIDADES[$p['tipo_entrega']]['rotulo'] ?? $p['tipo_entrega']; ?>
      <tr>
        <td><?= (int)$p['id'] ?></td>
        <td><?= e($p['cliente']) ?><br><small><?= e($p['telefone']) ?></small></td>
        <td><?= e($p['produto']) ?></td>
        <td><?= (int)$p['quantidade'] ?></td>
        <td>
          <?= e($p['loja'] ?? 'Sem loja') ?><br>
          <span class="selo rosa"><?= e($m) ?></span>
          <span class="selo cinza">💳 <?= e($p['forma_pagamento'] ?? 'Pix') ?></span>
          <?php if ($p['homenageado']): ?><br><small>🎂 Para: <?= e($p['homenageado']) ?></small><?php endif; ?>
          <?php if ($p['endereco']): ?><br><small>📍 <?= e($p['endereco']) ?></small><?php endif; ?>
          <?php if ($p['mensagem']): ?><br><small>💌 <?= e($p['mensagem']) ?></small><?php endif; ?>
        </td>
        <td><?= date('d/m/Y', strtotime($p['data_entrega'])) ?></td>
        <td><?= moeda($p['total']) ?></td>
        <td>
          <form method="post">
            <input type="hidden" name="acao" value="status">
            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
            <input type="hidden" name="qs" value="<?= e($qsAtual) ?>">
            <select name="status" class="auto-submit" aria-label="Alterar status">
              <?php foreach (STATUS as $s): ?><option <?= $p['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
            </select>
          </form>
        </td>
        <td class="acoes">
          <a class="botao pequeno claro" href="pedido_form.php?id=<?= (int)$p['id'] ?>">Editar</a>
          <form method="post" class="confirmar" data-msg="Excluir o pedido #<?= (int)$p['id'] ?>?">
            <input type="hidden" name="acao" value="excluir">
            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
            <input type="hidden" name="qs" value="<?= e($qsAtual) ?>">
            <button class="botao pequeno perigo" type="submit">Excluir</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$pedidos): ?><tr><td colspan="9">Nenhum pedido encontrado.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php require '_footer.php'; ?>