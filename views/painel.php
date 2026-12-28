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
        <h1>Análise Bitcoin</h1>

        <form method="get" id="form" class="filtros">
            <div class="chave">
                <span class="currency">BRL</span>
                <input type="checkbox" name="currency" value="USD" id="currency-toggle" aria-label="Exibir em USD" <?= $moeda === 'USD' ? 'checked' : '' ?>>
                <span class="currency">USD</span>
            </div>
            <label>De <input type="date" name="inicio" value="<?= $dataInicial->format('Y-m-d') ?>"></label>
            <label>Até <input type="date" name="fim" value="<?= $dataFinal->format('Y-m-d') ?>" max="<?= $ontem->format('Y-m-d') ?>"></label>
            <button type="submit">Aplicar</button>
        </form>

        <?php foreach ($erros as $erro): ?>
            <p class="aviso" role="alert"><?= htmlspecialchars($erro) ?></p>
        <?php endforeach; ?>

        <section class="cartoes">
            <div class="cartao">
                <span>Preço atual</span>
                <strong><?= $precoAtual === null ? 'Indisponível' : $dinheiro($precoAtual) ?></strong>
                <?php if ($atual !== null): ?>
                    <small>Bitstamp, <?= date('d/m/Y H:i', $atual['timestamp']) ?> (Brasília)</small>
                <?php endif; ?>
            </div>
            <?php if ($estatisticas !== null): ?>
                <div class="cartao">
                    <span>Variação no período</span>
                    <strong><?= $estatisticas['variacao'] === null ? 'Indisponível' : number_format($estatisticas['variacao'], 2, ',', '.') . '%' ?></strong>
                    <small>Fechamento final sobre abertura inicial</small>
                </div>
                <div class="cartao"><span>Máxima</span><strong><?= $dinheiro($estatisticas['maxima']) ?></strong></div>
                <div class="cartao"><span>Mínima</span><strong><?= $dinheiro($estatisticas['minima']) ?></strong></div>
                <div class="cartao"><span>Fechamento médio</span><strong><?= $dinheiro($estatisticas['mediaFechamento']) ?></strong></div>
                <div class="cartao"><span>Volume total</span><strong><?= number_format($estatisticas['volume'], 2, ',', '.') ?> BTC</strong></div>
            <?php endif; ?>
        </section>

        <?php if ($grafico !== ''): ?>
            <h2>Fechamento diário (<?= $moeda ?>)</h2>
            <?= $grafico ?>
            <p class="eixo">
                <span><?= gmdate('d/m/Y', (int) $linhas[0]['timestamp']) ?></span>
                <span><?= gmdate('d/m/Y', (int) $linhas[count($linhas) - 1]['timestamp']) ?></span>
            </p>
        <?php endif; ?>

        <?php if ($linhas === []): ?>
            <p>Sem dados para exibir neste período.</p>
        <?php else: ?>
            <h2>Histórico diário</h2>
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
                                <td><?= $dinheiro($linha['close']) ?></td>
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
