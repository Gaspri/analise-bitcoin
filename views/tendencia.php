<section class="tendencia">
    <h2>Indicadores de tendência</h2>
    <?php if ($tendencia === null): ?>
        <p class="aviso">Sem veredito: não foi possível obter os 200 dias de dados necessários.</p>
    <?php else: ?>
        <p class="aviso"><strong>Atenção: isto não prevê o preço.</strong> No teste com dados de 2020 a 23/05/2026 (Coin Metrics),
            o preço subiu em 30 dias em 52% das vezes após sinal para cima, 61% após sinal para baixo e 55% em um dia qualquer.
            Em 90 dias: 57%, 47% e 58%.</p>
        <p class="veredito">
            <?= [
                'alta' => 'Neste momento, os indicadores apontam para cima',
                'queda' => 'Neste momento, os indicadores apontam para baixo',
                'indefinida' => 'Neste momento, os indicadores não mostram direção definida',
            ][$tendencia['direcao']] ?>
            (soma <?= sprintf('%+d', $tendencia['soma']) ?>, de −3 a +3)
        </p>
        <ul>
            <?php foreach ($tendencia['criterios'] as $c): ?>
                <li><b><?= $c['pontos'] > 0 ? '+1' : ($c['pontos'] < 0 ? '−1' : '0') ?></b> <?= $c['nome'] ?>: <?= $c['detalhe'] ?></li>
            <?php endforeach; ?>
        </ul>
        <p>Base: fechamentos da Bitstamp até <?= $ontem->format('d/m/Y') ?> (UTC). O preço está
            <?= number_format(abs($tendencia['distanciaMaxima']), 2, ',', '.') ?>% abaixo do maior fechamento desses 200 dias.</p>
    <?php endif; ?>

    <h3>Contexto (não pontua)</h3>
    <ul>
        <li>Halvings (corte pela metade da emissão nova): 28/11/2012, 09/07/2016, 11/05/2020 e 20/04/2024 (blocos 210.000, 420.000, 630.000 e 840.000).
            Desde o último: <?= (new DateTimeImmutable('2024-04-20', $utc))->diff($ontem)->days ?> dias.</li>
        <li>10/01/2024: a SEC, dos EUA, aprovou ETFs de Bitcoin à vista.</li>
    </ul>
    <p><small>É uma tese baseada no passado, não uma previsão nem recomendação de compra ou venda. Os critérios são parecidos entre si,
        reagem com atraso e não se mostraram confiáveis no teste com o histórico. Notícias, juros e regulação não entram na soma.</small></p>
</section>
