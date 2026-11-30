<?php
require_once 'config.php';

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$lojas = $pdo->query('SELECT * FROM lojas WHERE ativo = 1 ORDER BY id')->fetchAll();
$idsLojas = array_map('intval', array_column($lojas, 'id'));

$formasPagamento = [
    'Pix'               => ['desc' => 'Aprovação imediata via QR Code ou chave'],
    'Cartão de Crédito' => ['desc' => 'Até 3x sem juros na entrega ou retirada'],
    'Cartão de Débito'  => ['desc' => 'Pagamento na maquininha no ato'],
    'Dinheiro'          => ['desc' => 'Pagamento em espécie na entrega/retirada'],
];

// Verifica se há cliente cadastrado na sessão (Regra de Negócio)
$clienteLogado = null;
if (!empty($_SESSION['cliente_id'])) {
    $stCli = $pdo->prepare('SELECT * FROM clientes WHERE id = ?');
    $stCli->execute([(int)$_SESSION['cliente_id']]);
    $clienteLogado = $stCli->fetch() ?: null;
}

// Valores iniciais
$modPadrao = $_GET['modalidade'] ?? 'levar';
if (!isset(MODALIDADES[$modPadrao])) $modPadrao = 'levar';
$lojaPadrao = (int)($_GET['loja'] ?? ($_SESSION['loja_id'] ?? 0));
if (!in_array($lojaPadrao, $idsLojas)) $lojaPadrao = $idsLojas[0] ?? 0;

$p = [
    'cliente_id'      => $clienteLogado['id'] ?? 0,
    'cliente'         => $clienteLogado['nome'] ?? '',
    'telefone'        => $clienteLogado['telefone'] ?? '',
    'loja_id'         => $lojaPadrao,
    'produto_id'      => (int)($_GET['produto'] ?? 0),
    'quantidade'      => max(1, min(500, (int)($_GET['qtd'] ?? 1))),
    'tipo_entrega'    => $modPadrao,
    'forma_pagamento' => 'Pix',
    'data_entrega'    => '',
    'endereco'        => '',
    'homenageado'     => '',
    'mensagem'        => '',
    'observacao'      => '',
];
$original = null;

if ($id) {
    $st = $pdo->prepare('SELECT * FROM pedidos WHERE id = ?');
    $st->execute([$id]);
    $original = $st->fetch();
    if (!$original) {
        flash('Pedido não encontrado.', 'erro');
        redirecionar('pedidos.php');
    }
    $p = array_merge($p, array_map(function ($v) { return $v === null ? '' : $v; }, $original));
    if (!isset(MODALIDADES[$p['tipo_entrega']])) $p['tipo_entrega'] = 'levar';
    if (!isset($formasPagamento[$p['forma_pagamento']])) $p['forma_pagamento'] = 'Pix';
    if (!in_array((int)$p['loja_id'], $idsLojas)) $p['loja_id'] = $lojaPadrao;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mod = $_POST['modalidade'] ?? 'levar';
    if (!isset(MODALIDADES[$mod])) $mod = 'levar';
    $cfg = MODALIDADES[$mod];

    $formaPg = $_POST['forma_pagamento'] ?? 'Pix';
    if (!isset($formasPagamento[$formaPg])) $formaPg = 'Pix';

    // REGRA DE NEGÓCIO: Se não é edição de pedido antigo e o cliente não está cadastrado, redireciona para cadastro.php
    if (!$id && !$clienteLogado) {
        $_SESSION['pedido_pendente'] = $_POST;
        flash('Para finalizar seu pedido, realize seu cadastro com e-mail e CPF primeiro.', 'erro');
        redirecionar('cadastro.php?retorno=' . urlencode('pedido_form.php?retomar=1'));
    }

    $p = [
        'cliente_id'      => $clienteLogado ? (int)$clienteLogado['id'] : (int)($original['cliente_id'] ?? 0),
        'cliente'         => $clienteLogado ? $clienteLogado['nome'] : trim($_POST['cliente'] ?? ''),
        'telefone'        => $clienteLogado ? $clienteLogado['telefone'] : trim($_POST['telefone'] ?? ''),
        'loja_id'         => (int)($_POST['loja_id'] ?? 0),
        'produto_id'      => (int)($_POST['produto_id'] ?? 0),
        'quantidade'      => (int)($_POST['quantidade'] ?? 0),
        'tipo_entrega'    => $mod,
        'forma_pagamento' => $formaPg,
        'data_entrega'    => trim($_POST['data_entrega'] ?? ''),
        'endereco'        => trim($_POST['endereco'] ?? ''),
        'homenageado'     => trim($_POST['homenageado'] ?? ''),
        'mensagem'        => trim($_POST['mensagem'] ?? ''),
        'observacao'      => trim($_POST['observacao'] ?? ''),
    ];

    // ---------- Validação no servidor ----------
    $erros = [];
    if (mb_strlen($p['cliente']) < 3) $erros[] = 'Cliente não identificado. Faça seu cadastro.';
    if (!in_array($p['loja_id'], $idsLojas)) $erros[] = 'Selecione uma loja.';

    $st = $pdo->prepare('SELECT * FROM produtos WHERE id = ?');
    $st->execute([$p['produto_id']]);
    $prod = $st->fetch();
    if (!$prod) {
        $erros[] = 'Selecione um produto.';
    } elseif (!$prod['ativo'] && !($original && (int)$original['produto_id'] === (int)$prod['id'])) {
        $erros[] = 'Este produto está inativo e não pode ser encomendado.';
    }

    if ($p['quantidade'] < 1 || $p['quantidade'] > 500) $erros[] = 'A quantidade deve estar entre 1 e 500.';
    if ($cfg['endereco'] && mb_strlen($p['endereco']) < 8) $erros[] = 'Informe o endereço completo para a entrega.';
    if ($cfg['festa'] && mb_strlen($p['homenageado']) < 2) $erros[] = 'Informe o nome do homenageado.';

    $d = DateTime::createFromFormat('Y-m-d', $p['data_entrega']);
    if (!$d || $d->format('Y-m-d') !== $p['data_entrega']) {
        $erros[] = 'Informe uma data válida.';
    } else {
        $minimo = date('Y-m-d', strtotime('+' . $cfg['dias_min'] . ' day'));
        $mudou = !$original || $original['data_entrega'] !== $p['data_entrega'] || $original['tipo_entrega'] !== $mod;
        if ($mudou && $p['data_entrega'] < $minimo) {
            $erros[] = $cfg['dias_min'] > 0
                ? 'Para ' . mb_strtolower($cfg['rotulo']) . ' a data deve ter pelo menos ' . $cfg['dias_min'] . ' dia de antecedência.'
                : 'A data não pode ser anterior a hoje.';
        }
    }

    if ($erros) {
        flash(implode(' ', $erros), 'erro');
    } else {
        if (!$cfg['endereco']) $p['endereco'] = '';
        if (!$cfg['festa']) { $p['homenageado'] = ''; $p['mensagem'] = ''; }

        $c = calcular((float)$prod['preco'], $p['quantidade'], $mod);
        $dados = [
            $p['cliente_id'] ?: null, $p['cliente'], $p['telefone'], $p['loja_id'], $p['produto_id'],
            $p['quantidade'], $mod, $p['forma_pagamento'], $p['data_entrega'],
            $p['endereco'], $p['homenageado'], $p['mensagem'], $p['observacao'],
            $c['desconto'], $c['frete'], $c['total']
        ];

        if ($id) {
            $dados[] = $id;
            $pdo->prepare('UPDATE pedidos SET cliente_id=?, cliente=?, telefone=?, loja_id=?, produto_id=?, quantidade=?, tipo_entrega=?, forma_pagamento=?, data_entrega=?, endereco=?, homenageado=?, mensagem=?, observacao=?, desconto=?, frete=?, total=? WHERE id=?')->execute($dados);
            flash('Pedido #' . $id . ' atualizado. Pagamento: ' . $p['forma_pagamento'] . '. Total: ' . moeda($c['total']));
        } else {
            $pdo->prepare('INSERT INTO pedidos (cliente_id, cliente, telefone, loja_id, produto_id, quantidade, tipo_entrega, forma_pagamento, data_entrega, endereco, homenageado, mensagem, observacao, desconto, frete, total) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')->execute($dados);
            flash('Pedido registrado com sucesso via ' . $p['forma_pagamento'] . '! Total: ' . moeda($c['total']));
        }
        $_SESSION['loja_id'] = $p['loja_id'];
        redirecionar('pedidos.php');
    }
}

// Restaura dados preenchidos antes do redirecionamento para o cadastro
if (isset($_GET['retomar']) && !empty($_SESSION['pedido_pendente'])) {
    $pend = $_SESSION['pedido_pendente'];
    unset($_SESSION['pedido_pendente']);
    $p['loja_id']         = (int)($pend['loja_id'] ?? $p['loja_id']);
    $p['produto_id']      = (int)($pend['produto_id'] ?? $p['produto_id']);
    $p['quantidade']      = max(1, (int)($pend['quantidade'] ?? $p['quantidade']));
    $p['tipo_entrega']    = isset(MODALIDADES[$pend['modalidade'] ?? '']) ? $pend['modalidade'] : $p['tipo_entrega'];
    $p['forma_pagamento'] = isset($formasPagamento[$pend['forma_pagamento'] ?? '']) ? $pend['forma_pagamento'] : $p['forma_pagamento'];
    $p['data_entrega']    = $pend['data_entrega'] ?? '';
    $p['endereco']        = $pend['endereco'] ?? '';
    $p['homenageado']     = $pend['homenageado'] ?? '';
    $p['mensagem']        = $pend['mensagem'] ?? '';
    $p['observacao']      = $pend['observacao'] ?? '';
}

$st = $pdo->prepare('SELECT * FROM produtos WHERE ativo = 1 OR id = ?');
$st->execute([(int)$p['produto_id']]);
$lista = ordenarProdutos($st->fetchAll());
$agrupados = [];
foreach ($lista as $pr) $agrupados[$pr['categoria']][] = $pr;

$cfgAtual = MODALIDADES[$p['tipo_entrega']];
$titulo = $id ? 'Editar pedido' : 'Novo pedido';
$scriptsExtra = '<script>window.REGRAS = ' . regrasJs() . ';</script>';
require '_header.php';
?>
<div class="pagina-topo">
  <span class="kicker">Encomenda</span>
  <h1><?= $id ? 'Editar pedido #' . (int)$id : 'Novo pedido' ?></h1>
</div>

<?php if (!$id && !$clienteLogado): ?>
  <div class="painel" style="border-left: 5px solid var(--rosa); background: #fff8fa;">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
      <div>
        <strong>🔒 Cadastro obrigatório para finalizar pedidos</strong>
        <p class="suave" style="margin:4px 0 0;">Você pode montar seu pedido abaixo, mas ao clicar em <strong>Finalizar pedido</strong> será solicitado seu cadastro com e-mail e CPF.</p>
      </div>
      <a class="botao pequeno" href="cadastro.php?retorno=<?= urlencode('pedido_form.php?produto=' . (int)$p['produto_id'] . '&modalidade=' . $p['tipo_entrega']) ?>">Cadastrar agora</a>
    </div>
  </div>
<?php endif; ?>

<form method="post" class="formulario" id="form-pedido" data-novo="<?= $id ? '0' : '1' ?>" novalidate>
  <input type="hidden" name="id" value="<?= (int)$id ?>">

  <div class="layout-pedido">
    <div class="coluna-form">

      <section class="painel">
        <h2>1. Cliente e loja</h2>
        <div class="linha">
          <label>Cliente cadastrado
            <input type="text" name="cliente" maxlength="80" value="<?= e($p['cliente']) ?>" placeholder="Faça o cadastro para preencher" readonly>
          </label>
          <label>Telefone
            <input type="text" name="telefone" maxlength="15" value="<?= e($p['telefone']) ?>" placeholder="(61) 99999-9999" readonly>
          </label>
          <label>Loja
            <select name="loja_id" required>
              <?php foreach ($lojas as $l): ?>
                <option value="<?= (int)$l['id'] ?>" <?= (int)$p['loja_id'] === (int)$l['id'] ? 'selected' : '' ?>><?= e($l['nome']) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
        </div>
        <?php if ($clienteLogado): ?>
          <small class="suave">✔ Cadastrado como <strong><?= e($clienteLogado['nome']) ?></strong> (CPF: <?= e($clienteLogado['cpf']) ?>) · <a href="cadastro.php">Alterar cadastro</a></small>
        <?php endif; ?>
      </section>

      <section class="painel">
        <h2>2. Como você quer receber?</h2>
        <div class="opcoes-modalidade" role="radiogroup" aria-label="Modalidade de atendimento">
          <?php foreach (MODALIDADES as $k => $m): ?>
            <label class="opcao-mod <?= $p['tipo_entrega'] === $k ? 'marcada' : '' ?>">
              <input type="radio" name="modalidade" value="<?= e($k) ?>" <?= $p['tipo_entrega'] === $k ? 'checked' : '' ?>>
              <strong><?= e($m['rotulo']) ?></strong>
              <span><?= e($m['descricao']) ?></span>
              <em><?= $m['taxa'] > 0 ? 'Taxa ' . moeda($m['taxa']) . ' · grátis a partir de ' . moeda($m['gratis_acima']) : 'Sem taxa' ?></em>
            </label>
          <?php endforeach; ?>
        </div>

        <div class="colapsavel <?= $cfgAtual['endereco'] ? 'aberto' : '' ?>" id="bloco-endereco">
          <div class="colapsavel-interno">
            <label>Endereço / ponto de referência da entrega
              <input type="text" name="endereco" maxlength="200" placeholder="Rua, número, bairro e referência" value="<?= e($p['endereco']) ?>">
            </label>
          </div>
        </div>

        <div class="colapsavel <?= $cfgAtual['festa'] ? 'aberto' : '' ?>" id="bloco-festa">
          <div class="colapsavel-interno">
            <div class="linha">
              <label>Homenageado (quem faz aniversário)
                <input type="text" name="homenageado" maxlength="80" value="<?= e($p['homenageado']) ?>">
              </label>
              <label>Mensagem do cartão
                <input type="text" name="mensagem" maxlength="150" placeholder="Ex.: Feliz aniversário, Maria!" value="<?= e($p['mensagem']) ?>">
              </label>
            </div>
          </div>
        </div>
      </section>

      <section class="painel">
        <h2>3. Produto e data</h2>
        <div class="linha">
          <label>Produto
            <select name="produto_id" required>
              <option value="">Selecione...</option>
              <?php foreach ($agrupados as $cat => $itens): ?>
                <optgroup label="<?= e($cat) ?>">
                  <?php foreach ($itens as $pr): ?>
                    <option value="<?= (int)$pr['id'] ?>" data-preco="<?= e($pr['preco']) ?>" <?= (int)$p['produto_id'] === (int)$pr['id'] ? 'selected' : '' ?>>
                      <?= e($pr['nome']) ?> — <?= moeda($pr['preco']) ?><?= $pr['ativo'] ? '' : ' (inativo)' ?>
                    </option>
                  <?php endforeach; ?>
                </optgroup>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Quantidade
            <input type="number" name="quantidade" min="1" max="500" value="<?= (int)$p['quantidade'] ?>" required>
          </label>
          <label>Data
            <input type="date" name="data_entrega" value="<?= e($p['data_entrega']) ?>" required>
          </label>
        </div>
        <label>Observações
          <input type="text" name="observacao" maxlength="200" placeholder="Ex.: sem lactose, tema da festa, horário preferido" value="<?= e($p['observacao']) ?>">
        </label>
      </section>

      <section class="painel">
        <h2>4. Forma de pagamento</h2>
        <div class="opcoes-modalidade" id="grupo-pagamento" role="radiogroup" aria-label="Forma de pagamento">
          <?php foreach ($formasPagamento as $fpNome => $fpInfo): ?>
            <label class="opcao-mod <?= $p['forma_pagamento'] === $fpNome ? 'marcada' : '' ?>">
              <input type="radio" name="forma_pagamento" value="<?= e($fpNome) ?>" <?= $p['forma_pagamento'] === $fpNome ? 'checked' : '' ?>>
              <strong><?= e($fpNome) ?></strong>
              <span><?= e($fpInfo['desc']) ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </section>
    </div>

    <aside class="coluna-resumo">
      <div class="painel resumo-pedido">
        <h2>Resumo do pedido</h2>
        <p class="resumo-linha"><span>Cliente</span><strong><?= $p['cliente'] ? e($p['cliente']) : 'Não cadastrado' ?></strong></p>
        <p class="resumo-linha"><span>Loja</span><strong id="r-loja">—</strong></p>
        <p class="resumo-linha"><span>Modalidade</span><strong id="r-modalidade">—</strong></p>
        <p class="resumo-linha"><span>Pagamento</span><strong id="r-pagamento"><?= e($p['forma_pagamento']) ?></strong></p>
        <table class="resumo-tabela">
          <tr><td>Subtotal</td><td id="r-subtotal">R$ 0,00</td></tr>
          <tr><td>Desconto (10% a partir de 10 unidades)</td><td id="r-desconto">R$ 0,00</td></tr>
          <tr id="linha-taxa"><td id="r-taxa-rotulo">Taxa</td><td id="r-taxa">R$ 0,00</td></tr>
          <tr class="total"><td>Total</td><td id="r-total">R$ 0,00</td></tr>
        </table>
        <p id="dica" class="dica" aria-live="polite"></p>
        <div class="acoes">
          <button class="botao grande" type="submit">
            <?= $id ? 'Salvar alterações' : ($clienteLogado ? 'Finalizar pedido' : 'Cadastrar e finalizar pedido') ?>
          </button>
          <a class="botao claro" href="pedidos.php">Cancelar</a>
        </div>
      </div>
    </aside>
  </div>
</form>

<script>
// Atualiza visualmente a seleção e o resumo da forma de pagamento
document.querySelectorAll('#grupo-pagamento input[type="radio"]').forEach(function (radio) {
  radio.addEventListener('change', function () {
    document.querySelectorAll('#grupo-pagamento .opcao-mod').forEach(function (card) {
      card.classList.remove('marcada');
    });
    radio.closest('.opcao-mod').classList.add('marcada');
    const alvo = document.getElementById('r-pagamento');
    if (alvo) alvo.textContent = radio.value;
  });
});
</script>
<?php require '_footer.php'; ?>