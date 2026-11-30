<?php
require_once 'config.php';
$titulo = 'Cadastro de Cliente';

// Guarda parâmetros do pedido caso o usuário tenha sido redirecionado de pedido_form.php
$retorno = $_GET['retorno'] ?? $_POST['retorno'] ?? '';

// Ação: sair da sessão do cliente atual
if (isset($_GET['sair'])) {
    unset($_SESSION['cliente_id']);
    flash('Sessão do cliente encerrada.');
    redirecionar('cadastro.php');
}

// Ação: excluir cliente cadastrado (CRUD)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'excluir') {
    $idExc = (int)($_POST['id'] ?? 0);
    $pdo->prepare('DELETE FROM clientes WHERE id = ?')->execute([$idExc]);
    if ((int)($_SESSION['cliente_id'] ?? 0) === $idExc) {
        unset($_SESSION['cliente_id']);
    }
    flash('Cadastro excluído com sucesso.');
    redirecionar('cadastro.php');
}

// Ação: identificar cliente já cadastrado pelo CPF
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'entrar') {
    $cpfBusca = preg_replace('/\D/', '', $_POST['cpf_login'] ?? '');
    $st = $pdo->query('SELECT * FROM clientes');
    $encontrado = null;
    foreach ($st as $row) {
        if (preg_replace('/\D/', '', $row['cpf']) === $cpfBusca && $cpfBusca !== '') {
            $encontrado = $row;
            break;
        }
    }
    if ($encontrado) {
        $_SESSION['cliente_id'] = (int)$encontrado['id'];
        flash('Bem-vindo(a) de volta, ' . $encontrado['nome'] . '!');
        redirecionar($retorno !== '' ? $retorno : 'pedido_form.php');
    } else {
        flash('CPF não encontrado. Preencha o formulário abaixo para se cadastrar.', 'erro');
    }
}

// Ação: cadastrar novo cliente
$form = ['nome' => '', 'email' => '', 'cpf' => '', 'telefone' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'cadastrar') {
    $form = [
        'nome'     => trim($_POST['nome'] ?? ''),
        'email'    => trim($_POST['email'] ?? ''),
        'cpf'      => trim($_POST['cpf'] ?? ''),
        'telefone' => trim($_POST['telefone'] ?? ''),
    ];

    $erros = [];
    if (mb_strlen($form['nome']) < 3) $erros[] = 'Informe o nome completo.';
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) $erros[] = 'Informe um e-mail válido.';

    $cpfDigitos = preg_replace('/\D/', '', $form['cpf']);
    if (strlen($cpfDigitos) !== 11 || preg_match('/^(\d)\1{10}$/', $cpfDigitos)) {
        $erros[] = 'CPF inválido (deve conter 11 dígitos).';
    } else {
        // Formata CPF no padrão 000.000.000-00
        $form['cpf'] = substr($cpfDigitos, 0, 3) . '.' . substr($cpfDigitos, 3, 3) . '.' . substr($cpfDigitos, 6, 3) . '-' . substr($cpfDigitos, 9, 2);
    }

    $telDigitos = preg_replace('/\D/', '', $form['telefone']);
    if (strlen($telDigitos) < 10 || strlen($telDigitos) > 11) {
        $erros[] = 'Informe um telefone válido com DDD.';
    }

    if (!$erros) {
        $st = $pdo->prepare('SELECT id FROM clientes WHERE cpf = ? OR email = ?');
        $st->execute([$form['cpf'], $form['email']]);
        if ($st->fetch()) {
            $erros[] = 'Já existe um cliente cadastrado com este CPF ou e-mail.';
        }
    }

    if ($erros) {
        flash(implode(' ', $erros), 'erro');
    } else {
        $st = $pdo->prepare('INSERT INTO clientes (nome, email, cpf, telefone) VALUES (?, ?, ?, ?)');
        $st->execute([$form['nome'], $form['email'], $form['cpf'], $form['telefone']]);
        $_SESSION['cliente_id'] = (int)$pdo->lastInsertId();

        flash('Cadastro realizado com sucesso! Agora você já pode finalizar seu pedido.');
        redirecionar($retorno !== '' ? $retorno : 'pedido_form.php');
    }
}

$clienteLogado = null;
if (!empty($_SESSION['cliente_id'])) {
    $st = $pdo->prepare('SELECT * FROM clientes WHERE id = ?');
    $st->execute([(int)$_SESSION['cliente_id']]);
    $clienteLogado = $st->fetch();
}

$clientes = $pdo->query('SELECT * FROM clientes ORDER BY id DESC')->fetchAll();

require '_header.php';
?>
<div class="pagina-topo">
  <span class="kicker">Identificação obrigatória</span>
  <h1>Cadastro de Cliente</h1>
  <p>Para realizar encomendas na Doce Encomenda, é necessário ter um cadastro ativo com e-mail e CPF.</p>
</div>

<?php if ($clienteLogado): ?>
  <div class="painel" style="border-left: 5px solid var(--verde);">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
      <div>
        <strong>✅ Cliente identificado: <?= e($clienteLogado['nome']) ?></strong>
        <p class="suave" style="margin:4px 0 0;">CPF: <?= e($clienteLogado['cpf']) ?> · E-mail: <?= e($clienteLogado['email']) ?> · Tel: <?= e($clienteLogado['telefone']) ?></p>
      </div>
      <div class="acoes">
        <a class="botao" href="<?= $retorno !== '' ? e($retorno) : 'pedido_form.php' ?>">Continuar para o pedido →</a>
        <a class="botao claro" href="cadastro.php?sair=1">Trocar cliente</a>
      </div>
    </div>
  </div>
<?php endif; ?>

<div class="linha" style="align-items: start; gap: 24px;">
  <!-- FORMULÁRIO DE NOVO CADASTRO -->
  <section class="painel">
    <h2>Novo cadastro</h2>
    <p class="suave">Preencha seus dados para liberar os pedidos e escolher a forma de pagamento.</p>
    <form method="post" class="formulario">
      <input type="hidden" name="acao" value="cadastrar">
      <input type="hidden" name="retorno" value="<?= e($retorno) ?>">

      <label>Nome completo
        <input type="text" name="nome" maxlength="80" placeholder="Ex.: Maria Silva" value="<?= e($form['nome']) ?>" required>
      </label>

      <label>E-mail
        <input type="text" name="email" maxlength="120" placeholder="maria@email.com" value="<?= e($form['email']) ?>" required>
      </label>

      <div class="linha">
        <label>CPF
          <input type="text" name="cpf" id="campo-cpf" maxlength="14" placeholder="000.000.000-00" value="<?= e($form['cpf']) ?>" required>
        </label>
        <label>Telefone / WhatsApp
          <input type="text" name="telefone" maxlength="15" placeholder="(61) 99999-9999" value="<?= e($form['telefone']) ?>" required>
        </label>
      </div>

      <div class="acoes" style="margin-top: 12px;">
        <button class="botao grande" type="submit">Salvar cadastro e continuar</button>
      </div>
    </form>
  </section>

  <!-- JÁ TENHO CADASTRO -->
  <section class="painel">
    <h2>Já sou cadastrado</h2>
    <p class="suave">Informe seu CPF para carregar seus dados automaticamente no pedido.</p>
    <form method="post" class="formulario">
      <input type="hidden" name="acao" value="entrar">
      <input type="hidden" name="retorno" value="<?= e($retorno) ?>">
      <label>CPF cadastrado
        <input type="text" name="cpf_login" id="campo-cpf-login" maxlength="14" placeholder="000.000.000-00" required>
      </label>
      <button class="botao claro" type="submit">Entrar com CPF</button>
    </form>
  </section>
</div>

<!-- LISTA DE CLIENTES CADASTRADOS (CRUD) -->
<section class="painel">
  <h2>Clientes cadastrados (<?= count($clientes) ?>)</h2>
  <div class="tabela-wrap">
    <table>
      <thead>
        <tr><th>#</th><th>Nome</th><th>E-mail</th><th>CPF</th><th>Telefone</th><th>Ações</th></tr>
      </thead>
      <tbody>
        <?php foreach ($clientes as $c): ?>
          <tr>
            <td><?= (int)$c['id'] ?></td>
            <td><?= e($c['nome']) ?></td>
            <td><?= e($c['email']) ?></td>
            <td><?= e($c['cpf']) ?></td>
            <td><?= e($c['telefone']) ?></td>
            <td class="acoes">
              <form method="post" class="confirmar" data-msg="Excluir o cadastro de <?= e($c['nome']) ?>?">
                <input type="hidden" name="acao" value="excluir">
                <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                <button class="botao pequeno perigo" type="submit">Excluir</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$clientes): ?>
          <tr><td colspan="6">Nenhum cliente cadastrado ainda.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<script>
// Máscara automática de CPF (000.000.000-00)
['campo-cpf', 'campo-cpf-login'].forEach(function (id) {
  const el = document.getElementById(id);
  if (!el) return;
  el.addEventListener('input', function () {
    let v = el.value.replace(/\D/g, '').slice(0, 11);
    v = v.replace(/(\d{3})(\d)/, '$1.$2');
    v = v.replace(/(\d{3})(\d)/, '$1.$2');
    v = v.replace(/(\d{3})(\d{1,2})$/, '$1-$2');
    el.value = v;
  });
});
</script>
<?php require '_footer.php'; ?>