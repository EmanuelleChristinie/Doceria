<?php
require_once 'config.php';
$titulo = 'Festas & Kits';

/**
 * Localiza as imagens reais dos kits na pasta imagens/ (ou imagens/produtos/)
 * usando a mesma lógica do catálogo para exibir as fotos corretamente.
 */
function resolverImagemKit(?string $imagemBanco, int $indiceKit): string
{
    $arquivosDisponiveis = [];
    foreach (['imagens', 'imagens/produtos'] as $dir) {
        $caminhoDir = __DIR__ . '/' . $dir;
        if (is_dir($caminhoDir)) {
            foreach (scandir($caminhoDir) as $arq) {
                if ($arq === '.' || $arq === '..' || is_dir($caminhoDir . '/' . $arq)) {
                    continue;
                }
                $nomeSemExt = strtolower(pathinfo($arq, PATHINFO_FILENAME));
                $arquivosDisponiveis[$nomeSemExt] = $dir . '/' . $arq;
            }
        }
    }

    $candidatos = [
        'kit' . $indiceKit,
        'kit-' . $indiceKit,
        'festa' . $indiceKit,
        'festa-' . $indiceKit,
    ];

    if (!empty($imagemBanco)) {
        $semExt = strtolower(pathinfo(basename($imagemBanco), PATHINFO_FILENAME));
        $candidatos[] = $semExt;
        $candidatos[] = str_replace('-', '', $semExt);
    }

    foreach (array_unique($candidatos) as $chave) {
        if (isset($arquivosDisponiveis[$chave])) {
            return $arquivosDisponiveis[$chave];
        }
    }

    return 'imagens/placeholders/padrao.svg';
}

// Ordena igual ao catálogo para manter a correspondência exata das fotos (kit1, kit2...)
$kits = ordenarProdutos($pdo->query("SELECT * FROM produtos WHERE ativo = 1 AND categoria = 'Kits de Festa'")->fetchAll());

// Preço médio e um produto de cada categoria (usados pela calculadora de quantidades)
$catalogo = [];
$rs = $pdo->query('SELECT categoria, AVG(preco) AS media, MIN(id) AS primeiro FROM produtos WHERE ativo = 1 GROUP BY categoria');
foreach ($rs as $r) {
    $catalogo[$r['categoria']] = ['media' => round((float)$r['media'], 2), 'id' => (int)$r['primeiro']];
}

$scriptsExtra = '<script>window.REGRAS = ' . regrasJs() . ';window.CATALOGO_FESTA = '
              . json_encode($catalogo, JSON_UNESCAPED_UNICODE) . ';</script>';
require '_header.php';
?>
<div class="pagina-topo">
  <span class="kicker">Encomendas especiais</span>
  <h1>Festas &amp; Kits</h1>
  <p>Aniversário, chá de bebê ou confraternização: escolha um kit pronto ou calcule quanto precisa para seus convidados.</p>
</div>

<section class="faixa-festa">
  <div>
    <h2>Entrega de aniversário</h2>
    <p>Embalagem de presente, cartão com o nome do homenageado e entrega no endereço da festa. Taxa de <?= moeda(MODALIDADES['aniversario']['taxa']) ?>, grátis em pedidos a partir de <?= moeda(MODALIDADES['aniversario']['gratis_acima']) ?>.</p>
  </div>
  <a class="botao grande" href="pedido_form.php?modalidade=aniversario">🎁 Montar pedido de aniversário</a>
</section>

<section class="secao">
  <h2>Kits prontos</h2>
  <div class="grade">
    <?php
    $indiceKit = 0;
    foreach ($kits as $k):
        $indiceKit++;
        $img = resolverImagemKit($k['imagem'] ?? '', $indiceKit);
    ?>
      <article class="card-produto">
        <a class="foto" href="pedido_form.php?produto=<?= (int)$k['id'] ?>&amp;modalidade=aniversario" tabindex="-1" aria-hidden="true">
          <img loading="lazy" src="<?= e($img) ?>?v=<?= time() ?>" alt="<?= e($k['nome']) ?>" onerror="this.onerror=null;this.src='imagens/placeholders/padrao.svg'">
        </a>
        <div class="corpo">
          <span class="etiqueta">Kit de festa</span>
          <h3><?= e($k['nome']) ?></h3>
          <p><?= e($k['descricao']) ?></p>
          <div class="rodape-card">
            <strong><?= moeda($k['preco']) ?></strong>
            <a class="botao pequeno" href="pedido_form.php?produto=<?= (int)$k['id'] ?>&amp;modalidade=aniversario">Pedir kit</a>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
    <?php if (!$kits): ?><p class="vazio">Nenhum kit disponível no momento.</p><?php endif; ?>
  </div>
</section>

<section class="secao calc-festa painel">
  <div>
    <h2>Calculadora de quantidades</h2>
    <p class="suave">Informe os convidados e a duração da festa. Calculamos uma estimativa do que encomendar.</p>
    <form id="form-calc" class="formulario" onsubmit="return false;">
      <div class="linha">
        <label>Número de convidados
          <input type="number" name="convidados" min="1" max="300" value="30">
        </label>
        <label>Duração da festa
          <select name="duracao">
            <option value="2">Até 2 horas</option>
            <option value="3" selected>3 horas</option>
            <option value="4">4 horas ou mais</option>
          </select>
        </label>
      </div>
    </form>
    <ul class="dicas-festa">
      <li>Cada bolo serve cerca de 10 pessoas.</li>
      <li>Informe o homenageado e a mensagem do cartão no pedido de aniversário.</li>
      <li>Encomendas de festa devem ser feitas com pelo menos 1 dia de antecedência.</li>
    </ul>
  </div>
  <div class="tabela-wrap">
    <table id="tabela-calc">
      <thead><tr><th>Item</th><th>Quantidade</th><th>Estimativa</th><th></th></tr></thead>
      <tbody id="calc-corpo"></tbody>
      <tfoot><tr><td colspan="2"><strong>Total estimado</strong></td><td colspan="2" id="calc-total"><strong>R$ 0,00</strong></td></tr></tfoot>
    </table>
    <p class="suave pequeno-texto">Valores aproximados, calculados pelo preço médio de cada categoria.</p>
  </div>
</section>
<?php require '_footer.php'; ?>