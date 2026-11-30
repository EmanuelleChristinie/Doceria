<?php
require_once 'config.php';

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$lojas = $pdo->query('SELECT * FROM lojas WHERE ativo = 1 ORDER BY id')->fetchAll();
$idsLojas = array_map('intval', array_column($lojas, 'id'));

// Valores iniciais (podem vir de links: ?produto=, ?modalidade=, ?loja=, ?qtd=)
$modPadrao = $_GET['modalidade'] ?? 'levar';
if (!isset(MODALIDADES[$modPadrao])) $modPadrao = 'levar';
$lojaPadrao = (int)($_GET['loja'] ?? ($_SESSION['loja_id'] ?? 0));
if (!in_array($lojaPadrao, $idsLojas)) $lojaPadrao = $idsLojas[0] ?? 0;

$p = [
    'cliente' => '', 'telefone' => '', 'loja_id' => $lojaPadrao,
    'produto_id' => (int)($_GET['produto'] ?? 0),
    'quantidade' => max(1, min(500, (int)($_GET['qtd'] ?? 1))),
    'tipo_entrega' => $modPadrao, 'data_entrega' => '',
    'endereco' => '', 'homenageado' => '', 'mensagem' => '', 'observacao' => '',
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
    if (!in_array((int)$p['loja_id'], $idsLojas)) $p['loja_id'] = $lojaPadrao;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mod = $_POST['modalidade'] ?? 'levar';
    if (!isset(MODALIDADES[$mod])) $mod = 'levar';
    $cfg = MODALIDADES[$mod];

    $p = [
        'cliente' => trim($_POST['cliente'] ?? ''),
        'telefone' => trim($_POST['telefone'] ?? ''),
        'loja_id' => (int)($_POST['loja_id'] ?? 0),
        'produto_id' => (int)($_POST['produto_id'] ?? 0),
        'quantidade' => (int)($_POST['quantidade'] ?? 0),
        'tipo_entrega' => $mod,
        'data_entrega' => trim($_POST['data_entrega'] ?? ''),
        'endereco' => trim($_POST['endereco'] ?? ''),
        'homenageado' => trim($_POST['homenageado'] ?? ''),
        'mensagem' => trim($_POST['mensagem'] ?? ''),
        'observacao' => trim($_POST['observacao'] ?? ''),
    ];

    // ---------- Validação definitiva no servidor ----------
    $erros = [];
    if (mb_strlen($p['cliente']) < 3) $erros[] = 'Informe o nome do cliente.';
    $digitos = preg_replace('/\D/', '', $p['telefone']);
    if (strlen($digitos) < 10 || strlen($digitos) > 11) $erros[] = 'Telefone inválido.';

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
        // Campos que não se aplicam à modalidade são descartados
        if (!$cfg['endereco']) $p['endereco'] = '';
        if (!$cfg['festa']) { $p['homenageado'] = ''; $p['mensagem'] = ''; }

        $c = calcular((float)$prod['preco'], $p['quantidade'], $mod);
        $dados = [$p['cliente'], $p['telefone'], $p['loja_id'], $p['produto_id'], $p['quantidade'], $mod,
                  $p['data_entrega'], $p['endereco'], $p['homenageado'], $p['mensagem'], $p['observacao'],
                  $c['desconto'], $c['frete'], $c['total']];
        if ($id) {
            $dados[] = $id;
            $pdo->prepare('UPDATE pedidos SET cliente=?, telefone=?, loja_id=?, produto_id=?, quantidade=?, tipo_entrega=?, data_entrega=?, endereco=?, homenageado=?, mensagem=?, observacao=?, desconto=?, frete=?, total=? WHERE id=?')->execute($dados);
            flash('Pedido #' . $id . ' atualizado. Total: ' . moeda($c['total']));
        } else {
            $pdo->prepare('INSERT INTO pedidos (cliente, telefone, loja_id, produto_id, quantidade, tipo_entrega, data_entrega, endereco, homenageado, mensagem, observacao, desconto, frete, total) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)')->execute($dados);
            flash('Pedido registrado com sucesso. Total: ' . moeda($c['total']));
        }
        $_SESSION['loja_id'] = $p['loja_id'];
        redirecionar('pedidos.php');
    }
}

// Produtos agrupados por categoria (ativos + o produto já escolhido, se estiver inativo)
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

<form method="post" class="formulario" id="form-pedido" data-novo="<?= $id ? '0' : '1' ?>" novalidate>
  <input type="hidden" name="id" value="<?= (int)$id ?>">

  <div class="layout-pedido">
    <div class="coluna-form">

      <section class="painel">
        <h2>1. Cliente e loja</h2>
        <div class="linha">
          <label>Nome do cliente
            <input type="text" name="cliente" maxlength="80" value="<?= e($p['cliente']) ?>" required>
          </label>
          <label>Telefone
            <input type="text" name="telefone" maxlength="15" placeholder="(61) 99999-9999" value="<?= e($p['telefone']) ?>" required>
          </label>
          <label>Loja
            <select name="loja_id" required>
              <?php foreach ($lojas as $l): ?>
                <option value="<?= (int)$l['id'] ?>" <?= (int)$p['loja_id'] === (int)$l['id'] ? 'selected' : '' ?>><?= e($l['nome']) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
        </div>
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
    </div>

    <aside class="coluna-resumo">
      <div class="painel resumo-pedido">
        <h2>Resumo do pedido</h2>
        <p class="resumo-linha"><span>Loja</span><strong id="r-loja">—</strong></p>
        <p class="resumo-linha"><span>Modalidade</span><strong id="r-modalidade">—</strong></p>
        <table class="resumo-tabela">
          <tr><td>Subtotal</td><td id="r-subtotal">R$ 0,00</td></tr>
          <tr><td>Desconto (10% a partir de 10 unidades)</td><td id="r-desconto">R$ 0,00</td></tr>
          <tr id="linha-taxa"><td id="r-taxa-rotulo">Taxa</td><td id="r-taxa">R$ 0,00</td></tr>
          <tr class="total"><td>Total</td><td id="r-total">R$ 0,00</td></tr>
        </table>
        <p id="dica" class="dica" aria-live="polite"></p>
        <div class="acoes">
          <button class="botao grande" type="submit"><?= $id ? 'Salvar alterações' : 'Registrar pedido' ?></button>
          <a class="botao claro" href="pedidos.php">Cancelar</a>
        </div>
      </div>
    </aside>
  </div>
</form>
<?php require '_footer.php'; ?>
