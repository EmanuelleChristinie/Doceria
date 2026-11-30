<?php
require_once 'config.php';
$titulo = 'Início';
$semContainer = true; // o slider ocupa a tela toda (o cabeçalho não abre o <main>)

/**
 * Procura a foto recortada (sem fundo) do slide na pasta imagens/
 * sem diferenciar maiúsculas de minúsculas (ex.: RedVelvet.png, ninhoMorango.png).
 */
function fotoDoce(string $base): string
{
    $alvo = strtolower(pathinfo($base, PATHINFO_FILENAME));
    $pastas = ['imagens', 'imagens/produtos'];

    foreach ($pastas as $dir) {
        $caminhoDir = __DIR__ . '/' . $dir;
        if (!is_dir($caminhoDir)) {
            continue;
        }
        foreach (scandir($caminhoDir) as $arq) {
            if ($arq === '.' || $arq === '..' || is_dir($caminhoDir . '/' . $arq)) {
                continue;
            }
            if (strtolower(pathinfo($arq, PATHINFO_FILENAME)) === $alvo) {
                return $dir . '/' . $arq;
            }
        }
    }

    return 'imagens/placeholders/padrao.svg';
}

// Os 7 destaques do slider apontando para as imagens recortadas exclusivas da Home
$slides = [
    [
        'foto' => 'RedVelvet',
        'produto' => 'Bolo Red Velvet',
        'titulo' => 'Bolo Red Velvet',
        'tag' => 'Mais pedido da casa',
        'detalhe' => 'Serve até 12 fatias · Massa artesanal fofinha',
        'texto' => 'Massa aveludada em tom vermelho intenso, recheada com camadas generosas de cream cheese cremoso e toque de baunilha. Um clássico irresistível para celebrar momentos especiais.',
    ],
    [
        'foto' => 'ninhoMorango',
        'produto' => 'Bolo de Ninho com Morango',
        'titulo' => 'Ninho com Morango',
        'tag' => 'Queridinho dos clientes',
        'detalhe' => 'Morangos frescos selecionados · Recheio cremoso',
        'texto' => 'Pão de ló úmido e macio, recheado com creme de leite Ninho verdadeiro e morangos frescos picados na hora. Doce na medida certa e perfeito para compartilhar.',
    ],
    [
        'foto' => 'mousseMaracuja',
        'produto' => 'Mousse de Maracujá (copo)',
        'titulo' => 'Mousse de Maracujá',
        'tag' => 'Leve e refrescante',
        'detalhe' => 'Polpa natural da fruta · Textura aerada',
        'texto' => 'Sobremesa individual ultra cremosa e aerada, preparada com polpa natural de maracujá e calda brilhante com sementes. O equilíbrio perfeito entre o doce e o cítrico.',
    ],
    [
        'foto' => 'brigadeirobelga',
        'produto' => 'Brigadeiro Belga (unidade)',
        'titulo' => 'Brigadeiro Belga',
        'tag' => 'Feito à mão todos os dias',
        'detalhe' => 'Chocolate 54% cacau · Ponto cremoso por dentro',
        'texto' => 'Receita tradicional preparada com chocolate belga nobre, enrolada à mão e finalizada com granulados crocantes. O docinho indispensável em qualquer caixa ou festa.',
    ],
    [
        'foto' => 'tortalimao',
        'produto' => 'Torta de Limão',
        'titulo' => 'Torta de Limão',
        'tag' => 'Clássica da confeitaria',
        'detalhe' => 'Massa sablée crocante · Merengue maçaricado',
        'texto' => 'Base amanteigada super crocante, recheio intenso de creme cítrico de limão tahiti e cobertura alta de merengue suíço levemente dourado.',
    ],
    [
        'foto' => 'sorvetepist',
        'produto' => 'Sorvete de Pistache (pote 500 ml)',
        'titulo' => 'Sorvete de Pistache',
        'tag' => 'Gelado artesanal',
        'detalhe' => 'Pote 500 ml · Feito com pistache torrado',
        'texto' => 'Sorvete artesanal de pistache selecionado, de sabor marcante, textura extremamente cremosa e pedacinhos crocantes em cada colherada.',
    ],
    [
        'foto' => 'florestanegra',
        'produto' => 'Bolo Floresta Negra',
        'titulo' => 'Floresta Negra',
        'tag' => 'Para ocasiões especiais',
        'detalhe' => 'Chocolate 70% · Cerejas ao marasquino',
        'texto' => 'Camadas intensas de bolo de chocolate, chantilly fresco batido na hora, cerejas selecionadas e raspas generosas de chocolate meio amargo.',
    ],
];

// Completa cada slide com id e preço vindos do banco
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
            <img src="<?= e($s['foto']) ?>?v=<?= time() ?>" alt="<?= e($s['titulo']) ?>" onerror="this.onerror=null;this.src='imagens/placeholders/padrao.svg'">
          </div>
        </div>
        <div class="content">
          <p class="tag-doce"><?= e($s['tag']) ?></p>
          <h2><?= e($s['titulo']) ?></h2>
          <p class="description"><?= e($s['texto']) ?></p>
          <?php if (!empty($s['detalhe'])): ?>
            <p class="detalhe-doce"><?= e($s['detalhe']) ?></p>
          <?php endif; ?>
          <?php if ($s['preco'] !== null): ?>
            <p class="preco-destaque"><?= moeda($s['preco']) ?></p>
          <?php endif; ?>
          <div class="acoes-slide">
            <a class="information" href="<?= $s['id'] ? 'pedido_form.php?produto=' . (int)$s['id'] : 'produtos.php' ?>">Peça já</a>
            <a class="information claro" href="produtos.php">Ver cardápio</a>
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
  <p class="unidades-subtitulo">Escolha a confeitaria mais próxima de você para retirar no balcão ou pedir entrega rápida.</p>
  <div class="unidades-grade">
    <?php foreach ($lojas as $l): $aberta = lojaAberta($l); ?>
      <div class="unidade-card">
        <span class="status <?= $aberta ? 'aberto' : 'fechado' ?>"><?= $aberta ? 'Aberta agora' : 'Fechada agora' ?></span>
        <strong><?= e($l['nome']) ?></strong>
        <span class="unidade-end">📍 <?= e($l['endereco']) ?></span>
        <small>🕒 <?= e($l['horario']) ?></small>
        <p class="unidade-desc">Atendimento no salão, retirada expressa e delivery com bolos e doces fresquinhos todos os dias.</p>
        <a class="botao pequeno" href="pedido_form.php?loja=<?= (int)$l['id'] ?>">Peça já</a>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<?php require '_footer.php'; ?>