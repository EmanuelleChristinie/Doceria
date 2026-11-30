<?php
require_once 'config.php';
$pagina = basename($_SERVER['SCRIPT_NAME']);
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$lojaAtual = lojaSelecionada($pdo);
$menu = [
    'index.php'    => 'Início',
    'produtos.php' => 'Produtos',
    'lojas.php'    => 'Lojas',
    'festas.php'   => 'Festas & Kits',
    'pedidos.php'  => 'Pedidos',
    'cadastro.php' => 'Cadastro',
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titulo ?? 'Doce Encomenda') ?> | Sabor de Casa</title>
  <link rel="stylesheet" href="style.css?v=<?= time() ?>">
  <script>document.documentElement.classList.add('js');</script>
</head>
<body>
<header class="topo">
  <div class="container barra">
    <a class="logo" href="index.php"><span class="logo-icone">🧁</span> <span class="logo-texto">Doce Encomenda</span></a>
    <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="menu" aria-label="Abrir menu">☰</button>
    <nav id="menu">
      <?php foreach ($menu as $arq => $rotulo): ?>
        <a href="<?= e($arq) ?>" class="<?= navClasse($arq, $pagina) ?>"><?= e($rotulo) ?></a>
      <?php endforeach; ?>
      <a href="pedido_form.php" class="botao-nav <?= navClasse('pedido_form.php', $pagina) ?>">+ Novo pedido</a>
    </nav>
  </div>
  <div class="faixa-loja">
    <div class="container">
      <a href="lojas.php">📍 <?= $lojaAtual ? 'Loja de referência: <strong>' . e($lojaAtual['nome']) . '</strong>' : 'Escolha sua loja de referência' ?></a>
    </div>
  </div>
</header>

<?php if (empty($semContainer)): ?>
<main class="container page-container">
  <?php if ($flash): ?>
    <div class="aviso-flash <?= $flash[1] === 'erro' ? 'erro' : 'ok' ?>" role="status"><?= e($flash[0]) ?></div>
  <?php endif; ?>
<?php else: ?>
  <?php if ($flash): ?>
    <div class="container" style="padding-top: 120px;">
      <div class="aviso-flash <?= $flash[1] === 'erro' ? 'erro' : 'ok' ?>" role="status"><?= e($flash[0]) ?></div>
    </div>
  <?php endif; ?>
<?php endif; ?>