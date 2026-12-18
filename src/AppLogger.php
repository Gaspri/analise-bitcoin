<?php

namespace Elionai\AnaliseBitcoin;

use Monolog\Level;
use Monolog\Logger;
use Monolog\Handler\StreamHandler;




class AppLogger
{
    public function criarLogger()
    {
        $logger = new Logger('analise-bitcoin');
        $logger->pushHandler(new StreamHandler(dirname(__DIR__) . '/logs/app.log', Level::Error));
        return $logger;
    }
}
