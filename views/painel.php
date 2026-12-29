<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- CSS embutido: carrega mesmo que o servidor use outra pasta raiz. -->
    <style><?php readfile(dirname(__DIR__) . '/public/style.css'); ?></style>
    <title>Análise Bitcoin</title>
</head>

<body>
    <main>
        <form method="get" id="form">
            <header class="topo">
                <h1><span class="moeda-btc" aria-hidden="true">₿</span> Análise Bitcoin</h1>
                <div class="chave">
                    <span>BRL</span>
                    <input type="checkbox" name="currency" value="USD" id="currency-toggle" aria-label="Exibir em USD" <?= $moeda === 'USD' ? 'checked' : '' ?>>
                    <span>USD</span>
                </div>
            </header>
            <div class="filtros">
                <nav class="atalhos" aria-label="Períodos rápidos">
                    <?php foreach ([7 => '7 dias', 30 => '30 dias', 90 => '90 dias', 365 => '1 ano'] as $n => $rotulo): ?>
                        <a class="<?= $dias === $n && $dataFinal == $ontem ? 'ativo' : '' ?>" href="?<?= http_build_query(['currency' => $moeda, 'inicio' => $ontem->modify('-' . ($n - 1) . ' days')->format('Y-m-d'), 'fim' => $ontem->format('Y-m-d')]) ?>"><?= $rotulo ?></a>
                    <?php endforeach; ?>
                </nav>
                <label>De <input type="date" name="inicio" value="<?= $dataInicial->format('Y-m-d') ?>"></label>
                <label>Até <input type="date" name="fim" value="<?= $dataFinal->format('Y-m-d') ?>" max="<?= $ontem->format('Y-m-d') ?>"></label>
                <button type="submit">Aplicar</button>
            </div>
        </form>

        <?php foreach ($erros as $erro): ?>
            <p class="aviso" role="alert"><?= htmlspecialchars($erro) ?></p>
        <?php endforeach; ?>

        <section class="destaque">
            <div class="preco">
                <div>
                    <span>Preço atual</span>
                    <strong><?= $precoAtual === null ? 'Indisponível' : $dinheiro($precoAtual) ?></strong>
                    <?php if ($atual !== null): ?>
                        <small>Bitstamp, <?= date('d/m/Y H:i', $atual['timestamp']) ?> (Brasília)</small>
                    <?php endif; ?>
                </div>
                <?php if ($estatisticas !== null && $estatisticas['variacao'] !== null): ?>
                    <div class="variacao <?= $estatisticas['variacao'] >= 0 ? 'alta' : 'baixa' ?>">
                        <b><?= ($estatisticas['variacao'] >= 0 ? '▲ ' : '▼ ') . number_format(abs($estatisticas['variacao']), 2, ',', '.') ?>%</b>
                        <small>no período</small>
                    </div>
                <?php endif; ?>
            </div>
            <?php if ($grafico !== ''): ?>
                <?= $grafico ?>
                <p class="legenda"><span class="preco-l">Fechamento</span> <span class="media50">Média de 50 dias</span> <span class="media200">Média de 200 dias</span></p>
                <p class="eixo">
                    <?php foreach ($marcas as $marca): ?><span><?= $marca ?></span><?php endforeach; ?>
                </p>
                <p class="eixo-nota">Fechamento diário em <?= $moeda ?>, de <?= $dataInicial->format('d/m/Y') ?> a <?= $dataFinal->format('d/m/Y') ?>. Passe o mouse no gráfico para ver cada dia.</p>
            <?php endif; ?>
        </section>

        <?php require __DIR__ . '/tendencia.php'; ?>

        <?php if ($estatisticas !== null): ?>
            <dl class="resumo">
                <div><dt>Máxima</dt><dd><?= $dinheiro($estatisticas['maxima']) ?></dd></div>
                <div><dt>Mínima</dt><dd><?= $dinheiro($estatisticas['minima']) ?></dd></div>
                <div><dt>Fechamento médio</dt><dd><?= $dinheiro($estatisticas['mediaFechamento']) ?></dd></div>
                <div><dt>Volume total</dt><dd><?= number_format($estatisticas['volume'], 2, ',', '.') ?> BTC</dd></div>
            </dl>
        <?php endif; ?>

        <?php if ($linhas === []): ?>
            <p>Sem dados para exibir neste período.</p>
        <?php else: ?>
            <h2>Histórico diário</h2>
            <p class="exportar"><a href="?<?= http_build_query(['currency' => $moeda, 'inicio' => $dataInicial->format('Y-m-d'), 'fim' => $dataFinal->format('Y-m-d'), 'exportar' => 'csv']) ?>">Baixar CSV</a></p>
            <div class="tabela">
                <table>
                    <thead>
                        <tr>
                            <th>Data (UTC)</th>
                            <th>Abertura</th>
                            <th>Máxima</th>
                            <th>Mínima</th>
                            <th>Fechamento</th>
                            <th>Volume (BTC)</th>
                            <?php if ($moeda === 'BRL'): ?><th>PTAX usada</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($linhas as $linha): ?>
                            <tr>
                                <td><?= gmdate('d/m/Y', (int) $linha['timestamp']) ?></td>
                                <td><?= $dinheiro($linha['open']) ?></td>
                                <td><?= $dinheiro($linha['high']) ?></td>
                                <td><?= $dinheiro($linha['low']) ?></td>
                                <td class="<?= $linha['close'] >= $linha['open'] ? 'alta' : 'baixa' ?>"><?= $dinheiro($linha['close']) ?></td>
                                <td><?= number_format((float) $linha['volume'], 8, ',', '.') ?></td>
                                <?php if ($moeda === 'BRL'): ?><td><?= number_format($linha['taxa'], 4, ',', '.') ?></td><?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <footer>
            <h2>Fontes e limitações</h2>
            <p><strong>Dados recebidos:</strong> preços e volume do par BTC/USD na Bitstamp (frequência diária); PTAX de venda do Banco Central.
                <?php if ($dataPtaxAtual !== null): ?>
                    Última PTAX: R$ <?= number_format($ptaxAtual, 4, ',', '.') ?> (<?= $dataPtaxAtual->format('d/m/Y H:i') ?>).
                <?php endif; ?>
            </p>
            <p><strong>Cálculos derivados:</strong> conversão para BRL, variação, máxima, mínima, média e soma do volume. Não há interpretação nem previsão.</p>
            <p><strong>Limitações:</strong> os valores refletem só a Bitstamp; o volume não é o do mercado todo. Sem PTAX no dia, usa-se a anterior.
                A conversão pela PTAX não corresponde ao preço praticado em corretoras brasileiras.</p>
            <p>Página gerada em <?= date('d/m/Y H:i') ?> (Brasília).</p>
        </footer>
    </main>
    <script><?php readfile(dirname(__DIR__) . '/public/app.js'); ?></script>
</body>

</html>
