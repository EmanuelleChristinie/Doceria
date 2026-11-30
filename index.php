<?php
require_once 'config.php';
$titulo = 'Início';
$semContainer = true; // o slider ocupa a tela toda (o cabeçalho não abre o <main>)

/**
 * Procura a foto do slide em imagens/produtos/ (aceita nomes com ou sem hífen,
 * como "doce-1.png" ou "doce1.jpg") e cai no placeholder se não encontrar.
 */
function fotoDoce(string $base): string
{
    $candidatosNomes = array_unique([
        $base,
        str_replace('-', '', $base),
        preg_replace('/^doce(\d+)$/', 'doce-$1', $base),
    ]);
    $extensoes = ['jpg', 'jpeg', 'png', 'webp'];

    foreach ($candidatosNomes as $nomeBase) {
        foreach ($extensoes as $ext) {
            $caminho = 'imagens/produtos/' . $nomeBase . '.' . $ext;
            if (is_file(__DIR__ . '/' . $caminho)) {
                return $caminho;
            }
        }
    }

    return 'imagens/placeholders/padrao.svg';
}

// Os 7 doces do slider. 'produto' deve ser igual ao nome no banco (para o botão Encomendar e o preço).
$slides = [
    [
        'foto' => 'doce-1',
        'produto' => 'Bolo Red Velvet',
        'titulo' => 'Bolo Red Velvet',
        'tag' => 'Mais pedido',
        'texto' => 'Massa aveludada em tom vermelho intenso, recheada com cream cheese cremoso. Um clássico elegante para aniversários e datas especiais.',
    ],
    [
        'foto' => 'doce-2',
        'produto' => 'Bolo de Ninho com Morango',
        'titulo' => 'Ninho com Morango',
        'tag' => 'Queridinho da casa',
        'texto' => 'Massa fofinha, recheio de leite ninho e morangos frescos. Doce na medida e perfeito para compartilhar.',
    ],
    [
        'foto' => 'doce-3',
        'produto' => 'Mousse de Maracujá (copo)',
        'titulo' => 'Mousse de Maracujá',
        'tag' => 'Leve e refrescante',
        'texto' => 'Copo individual cremoso e aerado, com o azedinho equilibrado do maracujá. Ótimo para fechar a refeição.',
    ],
    [
        'foto' => 'doce-4',
        'produto' => 'Brigadeiro Belga (unidade)',
        'titulo' => 'Brigadeiro Belga',
        'tag' => 'Feito à mão',
        'texto' => 'Chocolate belga enrolado à mão com cobertura crocante. O docinho que não pode faltar em nenhuma festa.',
    ],
    [
        'foto' => 'doce-5',
        'produto' => 'Torta de Limão',
        'titulo' => 'Torta de Limão',
        'tag' => 'Clássica',
        'texto' => 'Base crocante, creme cítrico de limão e merengue dourado. O equilíbrio perfeito entre doce e azedinho.',
    ],
    [
        'foto' => 'doce-6',
        'produto' => 'Sorvete de Pistache (pote 500 ml)',
        'titulo' => 'Sorvete de Pistache',
        'tag' => 'Gelado artesanal',
        'texto' => 'Sorvete artesanal de pistache, de sabor marcante e textura cremosa, em pote de 500 ml.',
    ],
    [
        'foto' => 'doce-7',
        'produto' => 'Bolo Floresta Negra',
        'titulo' => 'Floresta Negra',
        'tag' => 'Para ocasiões especiais',
        'texto' => 'Camadas de chocolate, cerejas e chantilly leve. Sofisticado e irresistível.',
    ],
];

// Completa cada slide com id e preço vindos do banco (sem alterar nenhuma tabela)
$st = $pdo->prepare('SELECT id, preco FROM produtos WHERE nome = ? AND ativo = 1');
foreach ($slides as &$s) {
    $st->execute([$s['produto']]);
    $achado = $st->fetch();
    $s['id'] = $achado['id'] ?? null;
    $s['preco'] = $achado['preco'] ?? null;
    $s['foto'] = fotoDoce($s['foto']);
}
unset($s);

$lojas = $pdo->query('SELECT * FROM lojas WHERE ativo = 1 ORDER BY id')->fetchAll();

require '_header.php';
?>
<section class="slider" aria-label="Destaques da confeitaria">
  <div class="list">
    <?php foreach ($slides as $i => $s): ?>
      <div class="item <?= $i === 0 ? 'active' : '' ?>">
        <div class="doce-img">
          <div class="doce-prato">
            <img src="<?= e($s['foto']) ?>" alt="<?= e($s['titulo']) ?>" onerror="this.onerror=null;this.src='imagens/placeholders/padrao.svg'">
          </div>
        </div>
        <div class="content">
          <p class="tag-doce"><?= e($s['tag']) ?></p>
          <h2><?= e($s['titulo']) ?></h2>
          <p class="description"><?= e($s['texto']) ?></p>
          <?php if ($s['preco'] !== null): ?><p class="preco-destaque"><?= moeda($s['preco']) ?></p><?php endif; ?>
          <div class="acoes-slide">
            <a class="information" href="<?= $s['id'] ? 'pedido_form.php?produto=' . (int)$s['id'] : 'produtos.php' ?>">Encomendar</a>
            <a class="information claro" href="produtos.php">Ver produtos</a>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="arrows">
    <button type="button" id="prev" aria-label="Doce anterior">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>
    </button>
    <div class="line"></div>
    <button type="button" id="next" aria-label="Próximo doce">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg>
    </button>
  </div>

  <div class="indicators">
    <div class="number">01</div>
    <ul>
      <?php foreach ($slides as $i => $s): ?>
        <li class="<?= $i === 0 ? 'active' : '' ?>" aria-label="Ir para o doce <?= $i + 1 ?>"></li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>

<section class="unidades-faixa">
  <span class="unidades-titulo">NOSSAS UNIDADES</span>
  <div class="unidades-grade">
    <?php foreach ($lojas as $l): $aberta = lojaAberta($l); ?>
      <a class="unidade-card" href="lojas.php">
        <strong><?= e($l['nome']) ?></strong>
        <span><?= e($l['endereco']) ?></span>
        <small><?= e($l['horario']) ?></small>
        <span class="status <?= $aberta ? 'aberto' : 'fechado' ?>"><?= $aberta ? 'Aberta agora' : 'Fechada agora' ?></span>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<?php require '_footer.php'; ?>