<?php
declare(strict_types=1);

namespace queue\stomp;

use support\Log;
use Webman\Stomp\Consumer;
use Workerman\Stomp\AckResolver;

class MonitorDataConsumer implements Consumer
{

    // 队列名
    public string $queue = 'siyi_ForSever_EQPMonitorDataToDB';
    // 连接名
    public string $connection = 'default';
    /**
     * auto
     * 立即删除: 消息一旦被接收，不管处理成功与否都会立即从队列中删除
     * 无重试机制: 由于消息已被删除，无法进行重试
     * 可能丢失数据: 如果处理失败，消息无法恢复
     * client
     * 需要手动确认消息
     * 通过 AckResolver 的 ack() 方法确认
     * 消息在确认前会一直保留在队列中
     */
    public string $ack = 'client';
    public int $maxAttempts = 5;  //
    public int $retryDelay = 2;

    // 消费
    public function consume($data, AckResolver $ack_resolver = null)
    {
        $maxAttempts = $this->maxAttempts ?? 3; // 从配置获取或默认3次
        $attempt = 0;
        while ($attempt < $maxAttempts) {
            try {
                // 写入文件验证消费
                $dir = 'D:\www\siyi_backend\runtime';
                if (!is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }
                file_put_contents($dir . '/received_message.txt', date('Y-m-d H:i:s') . ": " . $data . "\n", FILE_APPEND);


                $ack_resolver?->ack();
                Log::info("siyi_ForSever_EQPMonitorDataToDB消息消费成功: " . $data . "\n");
                return true;
            } catch (\Exception $e) {
                $attempt++;
                if ($attempt >= $maxAttempts) {
                    $ack_resolver?->ack();
                    Log::info("siyi_ForSever_EQPMonitorDataToDB消息消费失败: " . $data . "，message:" . $e->getMessage());
                    return false;
                }
                sleep($this->retryDelay * pow(2, $attempt - 1));
            }
        }
        return false;
    }


}