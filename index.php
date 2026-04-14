<?php

require_once 'vendor/autoload.php';

class Script
{
    public function __construct(
        private string $host = '127.0.0.1',
        private string $port = '8765',
    ) {
    }

    /**
     * 支持的命令及对应的函数
     *
     * @var array|string[]
     */
    private array $commandFunctionMap = [
        'mul'       => 'mul',
        'incr'      => 'incr',
        'div'       => 'div',
        'conv_tree' => 'convTree',
    ];

    private array $res = [];

    /**
     * 记录元素名称及对应的 idPath
     *
     * @var array
     */
    private array $nameIdPathMap = [];

    public function run()
    {
        $socket = new React\Socket\SocketServer("$this->host:$this->port");

        $socket->on('connection', function (React\Socket\ConnectionInterface $connection) use ($socket) {
            echo '['.$connection->getRemoteAddress().' connected]'.PHP_EOL;

            // whenever a new message comes in
            $connection->on('data', function ($data) use ($connection, $socket) {
                // remove any non-word characters (just for the demo)
                $data = trim(preg_replace('/[^\w\d \.\,\-\!\?]/u', '', $data));

                // ignore empty messages
                if ($data === '') {
                    return;
                }

                $res = $this->processInputData($data);
                // write 方法不能直接输出数组
                $connection->write($res . PHP_EOL);
            });

            $connection->on('close', function () use ($connection) {
                echo '['.$connection->getRemoteAddress().' disconnected]'.PHP_EOL;
            });
        });

        $socket->on('error', function (Exception $e) {
            echo 'Error: '.$e->getMessage().PHP_EOL;
        });

        echo 'Listening on '.$socket->getAddress().PHP_EOL;
    }

    private function processInputData(string $data)
    {
        // echo $data, PHP_EOL;
        $items = explode(' ', $data);
        $command = array_shift($items);
        if (!in_array($command, array_keys($this->commandFunctionMap))) {
            return 'unknown command'.PHP_EOL;
        }

        $function = $this->commandFunctionMap[$command];
        // 1. mul命令：输入 mul x y 输出相乘的结果，例如 mul 3  4 , 得出 12；
        // 2. incr命令：输入 incr x  输出自增的结果， 例如 incr 10 ， 输出 11;
        // 3. div命令： 输入 div x y 输出x/y的结果，例如 div 9 4,   输出 2.25;
        $res = call_user_func_array([$this, $function], $items);
        var_dump($res);
        return $res;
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

    private function convTree()
    {
        $json = '[{"id":200002538,"level":3,"name":"\u7a7a\u5fc3\u83dc\u7c7b","namePath":"\u852c\u83dc\/\u8c46\u5236\u54c1,\u53f6\u83dc\u7c7b,\u7a7a\u5fc3\u83dc\u7c7b"},{"id":200002537,"level":3,"name":"\u9999\u83dc\u7c7b","namePath":"\u852c\u83dc\/\u8c46\u5236\u54c1,\u8471\u59dc\u849c\u6912\/\u8c03\u5473\u83dc,\u9999\u83dc\u7c7b"},{"id":200002536,"level":3,"name":"\u7d2b\u82cf\/\u82cf\u5b50\u53f6","namePath":"\u852c\u83dc\/\u8c46\u5236\u54c1,\u53f6\u83dc\u7c7b,\u7d2b\u82cf\/\u82cf\u5b50\u53f6"},{"id":200002543,"level":3,"name":"\u4e4c\u584c\u83dc\/\u584c\u83dc\/\u4e4c\u83dc","namePath":"\u852c\u83dc\/\u8c46\u5236\u54c1,\u53f6\u83dc\u7c7b,\u4e4c\u584c\u83dc\/\u584c\u83dc\/\u4e4c\u83dc"},{"id":200002542,"level":3,"name":"\u83dc\u5fc3\/\u83dc\u82d4\u7c7b","namePath":"\u852c\u83dc\/\u8c46\u5236\u54c1,\u53f6\u83dc\u7c7b,\u83dc\u5fc3\/\u83dc\u82d4\u7c7b"},{"id":200002540,"level":3,"name":"\u9a6c\u5170\u5934\/\u9a6c\u5170\/\u7ea2\u6897\u83dc","namePath":"\u852c\u83dc\/\u8c46\u5236\u54c1,\u53f6\u83dc\u7c7b,\u9a6c\u5170\u5934\/\u9a6c\u5170\/\u7ea2\u6897\u83dc"},{"id":200002531,"level":3,"name":"\u82cb\u83dc\u7c7b","namePath":"\u852c\u83dc\/\u8c46\u5236\u54c1,\u53f6\u83dc\u7c7b,\u82cb\u83dc\u7c7b"},{"id":200002528,"level":3,"name":"\u5176\u4ed6\u53f6\u83dc\u7c7b","namePath":"\u852c\u83dc\/\u8c46\u5236\u54c1,\u53f6\u83dc\u7c7b,\u5176\u4ed6\u53f6\u83dc\u7c7b"}]';
        $data = json_decode($json, true);

        foreach ($data as $item) {
            $namePath = $item['namePath'];
            $this->createByNamePath($namePath, $item);
        }
        return print_r($this->res, true);
    }

    private function createByNamePath(string $namePathData, array $leafItem): void
    {
        // create array items by namePath
        $names = explode(',', $namePathData);
        $level = 1;
        $parent = [];
        foreach ($names as $name) {
            if (isset($this->nameIdPathMap[$name])) {
                // 记录存在, 说明创建过, 根据关系获取
                $idPath = $this->nameIdPathMap[$name];
                $key = $this->getDottedKeyByIdPath($idPath);
                $parent = $this->get($key);
            } else {
                if ($level == $leafItem['level']) {
                    // 子节点元素的 id 不能随机生成
                    $id = $leafItem['id'];
                } else {
                    $id = $this->generateRandomStr();
                }

                $namePath = isset($parent['name_path']) ? $parent['name_path'] . ',' . $name : $name;
                $idPath = isset($parent['id_path']) ? $parent['id_path'] . ',' . $id : $id;

                // todo: use pinyin as array keys?
                // 记录创建过的节点
                $this->nameIdPathMap[$name] = $idPath;
                $element = [
                    'id'        => $id,
                    'id_path'   => $idPath,
                    'level'     => $level,
                    'name'      => $name,
                    'name_path' => $namePath,
                    'parent_id' => $parent['id'] ?? 0,
                    'is_leaf'   => 1,
                ];
                if ( ! $parent) {
                    // 不存在 parent, 则为未创建的顶级元素
                    $this->res[$id] = $element;
                } else {
                    $key = $this->getDottedKeyByIdPath($idPath);
                    $parentKey = $this->getDottedKeyByIdPath($parent['id_path']);
                    // 更新 parent 下的 is_leaf
                    $this->set($parentKey . '.is_leaf', 2);
                    // 更新到 parent 下
                    $this->set($key, $element);
                }

                $parent = $element;
            }
            // 更新节点的 level
            $level++;
        }
    }

    /**
     * 根据元素的 idPath 字段生成对应的点号分隔的 key
     *
     * @param  string  $idPath
     *
     * @return string
     */
    private function getDottedKeyByIdPath(string $idPath): string
    {
        // 202fbf4f9b,040cfe9360,8b4d1852c0
        $items = explode(',', $idPath);
        return implode('.children.', $items);
    }

    public function set(string $key, mixed $value): void
    {
        $dotKeys = explode('.', $key);
        $temp = &$this->res;
        foreach ($dotKeys as $dotKey) {
            if (!isset($temp[$dotKey])) {
                $temp[$dotKey] = [];
            }
            $temp = &$temp[$dotKey];
        }
        $temp = $value;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $dotKeys = explode('.', $key);
        $return = $this->res;

        foreach ($dotKeys as $dotKey) {
            if (!isset($return[$dotKey])) {
                return $default;
            }
            $return = $return[$dotKey];
        }
        return $return;
    }

    private function generateRandomStr(int $len = 10): string
    {
        // todo: 确保生成的字符串 ID 不重复
        return bin2hex(random_bytes($len / 2));
    }
}

(new Script)->run();