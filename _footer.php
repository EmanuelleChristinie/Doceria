<?php
$lojasRodape = $pdo->query('SELECT nome, bairro, horario FROM lojas WHERE ativo = 1 ORDER BY id')->fetchAll();
?>
</main>
<footer class="rodape">
  <div class="container rodape-grade">
    <div>
      <strong class="rodape-logo">🧁 Sabor de Casa</strong>
      <p>Confeitaria artesanal há 6 anos. Bolos, doces e salgados feitos com carinho para o seu dia a dia e suas festas.</p>
    </div>
    <div>
      <strong>Navegação</strong>
      <a href="index.php">Início</a>
      <a href="lojas.php">Nossas lojas</a>
      <a href="festas.php">Festas &amp; Kits</a>
      <a href="pedido_form.php">Fazer um pedido</a>
    </div>
    <div>
      <strong>Unidades</strong>
      <?php foreach ($lojasRodape as $l): ?>
        <span><?= e($l['nome']) ?><br><small><?= e($l['horario']) ?></small></span>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="rodape-fim">Doce Encomenda · Projeto acadêmico de Desenvolvimento Web</div>
</footer>
<?php if (!empty($scriptsExtra)) echo $scriptsExtra; ?>
<script src="app.js"></script>
</body>
</html>
