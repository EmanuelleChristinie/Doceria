<?php
/**
 * config.php
 * Conexão com o banco, regras de negócio e funções comuns.
 * Todas as páginas incluem este arquivo (direta ou indiretamente).
 */
session_start();
date_default_timezone_set('America/Sao_Paulo');

// ---------------- REGRAS DE NEGÓCIO (também enviadas ao JavaScript) ----------------
const QTD_DESCONTO = 10;      // a partir de 10 unidades...
const PCT_DESCONTO = 0.10;    // ...10% de desconto
const STATUS = ['Pendente', 'Em produção', 'Entregue', 'Cancelado'];

// Modalidades de atendimento.
// taxa = valor cobrado; gratis_acima = valor do pedido (já com desconto) que isenta a taxa;
// endereco = exige endereço; festa = exige homenageado; dias_min = antecedência mínima (dias).
const MODALIDADES = [
    'local' => [
        'rotulo' => 'Comer aqui', 'descricao' => 'Consumo no salão da loja escolhida',
        'rotulo_taxa' => '', 'taxa' => 0, 'gratis_acima' => 0,
        'endereco' => false, 'festa' => false, 'dias_min' => 0,
    ],
    'levar' => [
        'rotulo' => 'Levar', 'descricao' => 'Retirada no balcão da loja escolhida',
        'rotulo_taxa' => '', 'taxa' => 0, 'gratis_acima' => 0,
        'endereco' => false, 'festa' => false, 'dias_min' => 0,
    ],
    'entrega' => [
        'rotulo' => 'Entrega', 'descricao' => 'Levamos até o endereço informado',
        'rotulo_taxa' => 'Taxa de entrega', 'taxa' => 12.00, 'gratis_acima' => 100.00,
        'endereco' => true, 'festa' => false, 'dias_min' => 1,
    ],
    'aniversario' => [
        'rotulo' => 'Entrega de aniversário', 'descricao' => 'Embalagem de presente, cartão e entrega com carinho',
        'rotulo_taxa' => 'Taxa de entrega de aniversário', 'taxa' => 20.00, 'gratis_acima' => 200.00,
        'endereco' => true, 'festa' => true, 'dias_min' => 1,
    ],
];

// Categorias do catálogo (ordem de exibição) e imagem padrão de cada uma.
const CATEGORIAS = [
    'Bolos'         => ['slug' => 'bolos',         'emoji' => '🎂'],
    'Tortas'        => ['slug' => 'tortas',        'emoji' => '🥧'],
    'Mousses'       => ['slug' => 'mousses',       'emoji' => '🍮'],
    'Sorvetes'      => ['slug' => 'sorvetes',      'emoji' => '🍨'],
    'Picolés'       => ['slug' => 'picoles',       'emoji' => '🍭'],
    'Docinhos'      => ['slug' => 'docinhos',      'emoji' => '🍬'],
    'Salgados'      => ['slug' => 'salgados',      'emoji' => '🥟'],
    'Sucos'         => ['slug' => 'sucos',         'emoji' => '🍊'],
    'Refrigerantes' => ['slug' => 'refrigerantes', 'emoji' => '🥤'],
    'Kits de Festa' => ['slug' => 'festas',        'emoji' => '🎉'],
];

// ---------------- CONEXÃO (PDO) ----------------
try {
    $pdo = new PDO('mysql:host=localhost;dbname=doceria;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $ex) {
    die('Erro ao conectar ao banco. Verifique se o MySQL está ligado e se o banco.sql foi importado.');
}

// ---------------- FUNÇÕES AUXILIARES ----------------
function e($texto) {
    return htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8');
}

function moeda($valor) {
    return 'R$ ' . number_format((float)$valor, 2, ',', '.');
}

function flash($mensagem, $tipo = 'ok') {
    $_SESSION['flash'] = [$mensagem, $tipo];
}

function redirecionar($url) {
    header('Location: ' . $url);
    exit;
}

function navClasse($arquivo, $pagina) {
    return $arquivo === $pagina ? 'ativo' : '';
}

/** Cálculo oficial do pedido (o app.js repete a mesma conta para mostrar em tempo real). */
function calcular($preco, $qtd, $modalidade) {
    $cfg = MODALIDADES[$modalidade] ?? MODALIDADES['levar'];
    $subtotal = $preco * $qtd;
    $desconto = $qtd >= QTD_DESCONTO ? $subtotal * PCT_DESCONTO : 0;
    $base = $subtotal - $desconto;
    $taxa = ($cfg['taxa'] > 0 && $base < $cfg['gratis_acima']) ? $cfg['taxa'] : 0;
    return [
        'subtotal' => round($subtotal, 2),
        'desconto' => round($desconto, 2),
        'frete'    => round($taxa, 2),
        'total'    => round($base + $taxa, 2),
    ];
}

/** Regras em JSON para o JavaScript (fonte única de verdade). */
function regrasJs() {
    return json_encode([
        'qtdDesconto' => QTD_DESCONTO,
        'pctDesconto' => PCT_DESCONTO,
        'modalidades' => MODALIDADES,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

/** Caminho da foto do produto; se não houver (ou o arquivo sumiu), usa a imagem da categoria. */
function imagemProduto($imagem, $categoria) {
    if ($imagem && (preg_match('#^https?://#', $imagem) || is_file(__DIR__ . '/' . $imagem))) {
        return $imagem;
    }
    $slug = CATEGORIAS[$categoria]['slug'] ?? 'padrao';
    return 'imagens/placeholders/' . $slug . '.svg';
}

/** Loja de referência escolhida pelo cliente (guardada na sessão). */
function lojaSelecionada(PDO $pdo) {
    static $loja = false;
    if ($loja !== false) return $loja;
    $st = $pdo->prepare('SELECT * FROM lojas WHERE id = ? AND ativo = 1');
    $st->execute([(int)($_SESSION['loja_id'] ?? 0)]);
    $loja = $st->fetch() ?: null;
    return $loja;
}

function lojaAberta($loja) {
    $agora = date('H:i:s');
    return $agora >= $loja['abre'] && $agora < $loja['fecha'];
}

/** Ordena os produtos pela ordem das categorias e depois pelo nome. */
function ordenarProdutos(array $lista) {
    $ordem = array_keys(CATEGORIAS);
    usort($lista, function ($a, $b) use ($ordem) {
        $ia = array_search($a['categoria'], $ordem); if ($ia === false) $ia = 99;
        $ib = array_search($b['categoria'], $ordem); if ($ib === false) $ib = 99;
        return [$ia, $a['nome']] <=> [$ib, $b['nome']];
    });
    return $lista;
}
