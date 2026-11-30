<?php
require_once 'config.php';
$titulo = 'Produtos';

/**
 * Varre os arquivos reais da pasta imagens/ e encontra a foto correspondente
 * sem depender de maiúsculas/minúsculas ou de nomes antigos no banco.
 */
function resolverImagemCatalogo(?string $imagemBanco, string $categoria, int $indiceCategoria): string
{
    $prefixosCategoria = [
        'Bolos'         => ['bolo'],
        'Tortas'        => ['torta'],
        'Mousses'       => ['mousse', 'mouse'],
        'Docinhos'      => ['doce', 'docinho'],
        'Sorvetes'      => ['sorvete'],
        'Picolés'       => ['picole'],
        'Salgados'      => ['salgado'],
        'Sucos'         => ['suco'],
        'Refrigerantes' => ['refrigerante', 'refri'],
    ];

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

    $candidatos = [];

    foreach ($prefixosCategoria[$categoria] ?? [] as $pref) {
        $candidatos[] = strtolower($pref . $indiceCategoria);
        $candidatos[] = strtolower($pref . '-' . $indiceCategoria);
    }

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

// Sumário sem o grupo de Festas (que agora fica exclusivo em festas.php)
$grupos = [
    'Doces'    => ['Bolos', 'Tortas', 'Mousses', 'Docinhos'],
    'Gelados'  => ['Sorvetes', 'Picolés'],
    'Salgados' => ['Salgados'],
    'Bebidas'  => ['Sucos', 'Refrigerantes'],
];
$grupoDe = [];
foreach ($grupos as $g => $cats) {
    foreach ($cats as $c) $grupoDe[$c] = $g;
}

// Exclui os Kits de Festa do catálogo geral de produtos
$produtos = ordenarProdutos(
    $pdo->query("SELECT * FROM produtos WHERE ativo = 1 AND categoria <> 'Kits de Festa'")->fetchAll()
);

$contCat = [];
foreach ($produtos as $p) $contCat[$p['categoria']] = ($contCat[$p['categoria']] ?? 0) + 1;
$contGrupo = [];
foreach ($contCat as $c => $n) {
    $g = $grupoDe[$c] ?? 'Outros';
    $contGrupo[$g] = ($contGrupo[$g] ?? 0) + $n;
}

// Filtro inicial opcional pela URL: produtos.php?cat=Bolos
$catInicial = $_GET['cat'] ?? '';
if (!isset(CATEGORIAS[$catInicial]) || $catInicial === 'Kits de Festa') {
    $catInicial = '';
}

require '_header.php';
?>
<div class="cabecalho-centro">
  <h1 class="page-title">NOSSOS PRODUTOS</h1>
  <p class="page-subtitle">Bolos, mousses, salgados e bebidas feitos todos os dias. Use o sumário para chegar mais rápido ao que você procura.</p>
</div>

<div class="catalogo-layout">
  <!-- SUMÁRIO / FILTRO -->
  <aside class="sumario" aria-label="Sumário de categorias">
    <h2>Sumário</h2>
    <button type="button" class="sumario-item ativo" data-filtro-cat="todos">
      Todos os produtos <span class="contagem"><?= count($produtos) ?></span>
    </button>
    <?php foreach ($grupos as $g => $cats): if (empty($contGrupo[$g])) continue; ?>
      <div class="sumario-grupo">
        <button type="button" class="sumario-titulo" data-filtro-grupo="<?= e($g) ?>">
          <?= e($g) ?> <span class="contagem"><?= (int)$contGrupo[$g] ?></span>
        </button>
        <?php foreach ($cats as $c): if (empty($contCat[$c])) continue; ?>
          <button type="button" class="sumario-item" data-filtro-cat="<?= e($c) ?>">
            <?= e((CATEGORIAS[$c]['emoji'] ?? '') . ' ' . $c) ?> <span class="contagem"><?= (int)$contCat[$c] ?></span>
          </button>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
  </aside>

  <!-- LISTA -->
  <section>
    <div class="catalogo-topo">
      <div class="busca-catalogo">
        <input type="search" id="busca-catalogo" placeholder="Buscar produto (ex.: morango, coxinha, bolo)..." aria-label="Buscar produto">
      </div>
      <span class="contador" id="contador-resultados" aria-live="polite"><?= count($produtos) ?> produtos</span>
    </div>

    <div class="grade" id="grade-catalogo" data-filtravel data-inicial="<?= e($catInicial) ?>">
      <?php
      $indicePorCat = [];
      foreach ($produtos as $p):
          $catAtual = $p['categoria'];
          $indicePorCat[$catAtual] = ($indicePorCat[$catAtual] ?? 0) + 1;
          $img = resolverImagemCatalogo($p['imagem'] ?? '', $catAtual, $indicePorCat[$catAtual]);
      ?>
        <article class="card-produto" data-cat="<?= e($p['categoria']) ?>" data-grupo="<?= e($grupoDe[$p['categoria']] ?? 'Outros') ?>"
                 data-busca="<?= e($p['nome'] . ' ' . $p['categoria'] . ' ' . $p['descricao']) ?>">
          <a class="foto" href="pedido_form.php?produto=<?= (int)$p['id'] ?>" tabindex="-1" aria-hidden="true">
            <img loading="lazy" src="<?= e($img) ?>?v=<?= time() ?>" alt="<?= e($p['nome']) ?>" onerror="this.onerror=null;this.src='imagens/placeholders/padrao.svg'">
          </a>
          <div class="corpo">
            <span class="etiqueta"><?= e($p['categoria']) ?></span>
            <h3><?= e($p['nome']) ?></h3>
            <p><?= e($p['descricao']) ?></p>
            <div class="rodape-card">
              <strong><?= moeda($p['preco']) ?></strong>
              <a class="botao pequeno" href="pedido_form.php?produto=<?= (int)$p['id'] ?>">Encomendar</a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <p id="sem-resultados" class="vazio" hidden>Nenhum produto encontrado. Tente outra busca ou categoria.</p>
    <?php if (!$produtos): ?><p class="vazio">Nenhum produto cadastrado ainda.</p><?php endif; ?>
  </section>
</div>
<?php require '_footer.php'; ?>