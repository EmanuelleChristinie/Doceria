<?php
require_once 'config.php';
$titulo = 'Lojas';

// Escolher a loja de referência (fica salva na sessão e já vem marcada no pedido)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'escolher') {
    $st = $pdo->prepare('SELECT nome FROM lojas WHERE id = ? AND ativo = 1');
    $st->execute([(int)($_POST['id'] ?? 0)]);
    $loja = $st->fetch();
    if ($loja) {
        $_SESSION['loja_id'] = (int)$_POST['id'];
        flash('Loja de referência definida: ' . $loja['nome'] . '.');
    } else {
        flash('Loja não encontrada.', 'erro');
    }
    redirecionar('lojas.php');
}

$lojas = $pdo->query('SELECT * FROM lojas WHERE ativo = 1 ORDER BY id')->fetchAll();
$selecionada = lojaSelecionada($pdo);

require '_header.php';
?>
<div class="pagina-topo">
  <span class="kicker">Onde estamos</span>
  <h1>Nossas lojas</h1>
  <p>Escolha a unidade mais próxima. Ela será usada como referência nos seus pedidos (comer aqui, levar ou entrega).</p>
</div>

<div class="grade-lojas">
  <?php foreach ($lojas as $l):
      $aberta = lojaAberta($l);
      $ativa = $selecionada && (int)$selecionada['id'] === (int)$l['id'];
  ?>
    <article class="card-loja <?= $ativa ? 'selecionada' : '' ?>">
      <div class="loja-topo">
        <span class="etiqueta"><?= e($l['destaque']) ?></span>
        <span class="status <?= $aberta ? 'aberto' : 'fechado' ?>"><?= $aberta ? 'Aberta agora' : 'Fechada agora' ?></span>
      </div>
      <h2><?= e($l['nome']) ?></h2>
      <ul class="info-loja">
        <li><span>📍</span><span><?= e($l['endereco']) ?></span></li>
        <li><span>🕒</span><span><?= e($l['horario']) ?></span></li>
        <li><span>📞</span><span><?= e($l['telefone']) ?></span></li>
      </ul>
      <div class="acoes">
        <?php if ($ativa): ?>
          <span class="selo verde">✓ Loja selecionada</span>
        <?php else: ?>
          <form method="post">
            <input type="hidden" name="acao" value="escolher">
            <input type="hidden" name="id" value="<?= (int)$l['id'] ?>">
            <button class="botao pequeno" type="submit">Escolher esta loja</button>
          </form>
        <?php endif; ?>
        <a class="botao pequeno claro" href="pedido_form.php?loja=<?= (int)$l['id'] ?>">Fazer pedido aqui</a>
      </div>
    </article>
  <?php endforeach; ?>
</div>
<?php require '_footer.php'; ?>