<?php

require_once 'vendor/autoload.php';

class Script
{
    public function __construct(
        private string $host = '127.0.0.1',
        private string $port = '8765',
    )
    {
    }

    private array $commandFunctionMap = [
        'mul'  => 'mul',
        'incr' => 'incr',
        'div'  => 'div',
    ];

    public function run()
    {
        $socket = new React\Socket\SocketServer("$this->host:$this->port");

        $socket->on('connection', function (React\Socket\ConnectionInterface $connection) use ($socket) {
            echo '[' . $connection->getRemoteAddress() . ' connected]' . PHP_EOL;

            // whenever a new message comes in
            $connection->on('data', function ($data) use ($connection, $socket) {
                // remove any non-word characters (just for the demo)
                $data = trim(preg_replace('/[^\w\d \.\,\-\!\?]/u', '', $data));

                // ignore empty messages
                if ($data === '') {
                    return;
                }

                $res = $this->processInputData($data);
                $connection->write($res);
                echo $res . PHP_EOL;
            });

            $connection->on('close', function () use ($connection) {
                echo '[' . $connection->getRemoteAddress() . ' disconnected]' . PHP_EOL;
            });
        });

        $socket->on('error', function (Exception $e) {
            echo 'Error: ' . $e->getMessage() . PHP_EOL;
        });

        echo 'Listening on ' . $socket->getAddress() . PHP_EOL;
    }

    private function processInputData(string $data)
    {
        // echo $data, PHP_EOL;
        $items = explode(' ', $data);
        $command = array_shift($items);
        if ( ! in_array($command, array_keys($this->commandFunctionMap))) {
            return 'invalid command' . PHP_EOL;
        }

        $function = $this->commandFunctionMap[$command];
        // 1. mul命令：输入 mul x y 输出相乘的结果，例如 mul 3  4 , 得出 12；
        // 2. incr命令：输入 incr x  输出自增的结果， 例如 incr 10 ， 输出 11;
        // 3. div命令： 输入 div x y 输出x/y的结果，例如 div 9 4,   输出 2.25;
        $res = call_user_func_array([$this, $function], $items);
        return $res . PHP_EOL;
    }

    private function mul($num1, $num2)
    {
        return $num1 * $num2;
    }

    private function incr($num1)
    {
        return ++$num1;
    }

    private function div($num1, $num2)
    {
        return bcdiv($num1, $num2, 10);
    }
}


(new Script)->run();