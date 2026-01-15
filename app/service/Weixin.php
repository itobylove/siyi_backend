<?php
declare(strict_types=1);

namespace app\service;

use exception\BusinessException;
use support\Cache;

class Weixin extends Service
{
    private string $appid;
    private string $access_token;
    private array $config = [
        'appid' => '', // APPID
        'secret' => '',
        'token' => '', // 公众号TOKEN
        'aesType' => 0,//0:明文模式 1:兼容模式 2:安全模式
        'aesKey' => '',//加解密密钥
        'redirect_uri' => '', // 授权登录回调地址
    ];
    private array $receivedMessage;
    const BASE_API_URL = 'https://api.weixin.qq.com/';
    private function __construct(string $appid, $config = [])
    {
        $this->appid = $appid;
        $this->config = array_merge($this->config, $config);
        $this->access_token = $this->getAccessToken();
    }
    /**
     * @throws BusinessException
     */
    static function init($appid = null): self
    {
        $config = config('weixin');
        $appid = $appid ?: ($config['mp_appid'] ?? '');
        $account = $config['account'][$appid] ?? [];
        if (empty($appid) || empty($account['secret'])) {
            throw BusinessException::error(BusinessException::WX_INVALID_CONFIG, 'appid不存在: 请检查配置文件！');
        }
        return new self($appid, $account);
    }
    /**
     * 获取appid
     * @return string
     */
    function getAppid(): string
    {
        return $this->appid;
    }
    /**
     * 获取微信授权链接
     * @param string $redirect_uri 回调URL
     * @param string $scope 授权作用域 (snsapi_base/snsapi_userinfo)
     * @param string|null $state 状态参数
     * @param string|null $server 授权服务器
     * @return string
     */
    function getOauthUrl(string $redirect_uri, string $scope = 'snsapi_userinfo', string $state = null, string $server = null): string
    {
        $redirect_uri = urlencode($redirect_uri ?: $this->config['redirect_uri']);
        $state || $state = $this->appid;
        $server = $server ?: ($this->config['redirect_server'] ?: 'https://open.weixin.qq.com/connect/oauth2/authorize');
        return $server . "?appid={$this->appid}&redirect_uri={$redirect_uri}&response_type=code&scope={$scope}&state={$state}#wechat_redirect";
    }
    /**
     * 授权CODE换取openID和token
     * @param      $code
     * @param bool $getUserInfo
     * @return array
     */
    function getOauthInfoByCode($code, bool $getUserInfo = false): array
    {
        $url = self::BASE_API_URL . "sns/oauth2/access_token?appid={$this->appid}&secret={$this->config['secret']}&code={$code}&grant_type=authorization_code";
        $res = $this->httpRequest($url);
        if (!empty($res['scope']) && $res['scope'] == 'snsapi_userinfo' && $getUserInfo) {
            return $this->getUserByOauthToken($res['openid'], $res['access_token']);
        }
        return $res;
    }
    /**
     * 获取用户信息 - 通过token
     * @param $openid
     * @param $access_token
     * @return array
     */
    function getUserByOauthToken($openid, $access_token): array
    {
        $url = self::BASE_API_URL . "sns/userinfo?access_token={$access_token}&openid={$openid}&lang=zh_CN";
        return $this->httpRequest($url);
    }
    /**
     * 获取粉丝信息 - 通过openid
     * @param $openid
     * @return array
     */
    function getFansByOpenid($openid): array
    {
        $url = self::BASE_API_URL . "cgi-bin/user/info?access_token={$this->access_token}&openid={$openid}&lang=LANG";
        return $this->httpRequest($url);
    }
    function createQrcode(string|int $scene, int $expire = 3600): array
    {
        if (empty($expire)) {
            // 永久二维码
            $params = [
                'action_name' => is_int($scene) ? 'QR_SCENE' : 'QR_STR_SCENE',
                'action_info' => ['scene' => ['scene_id' => is_int($scene) ? $scene : null, 'scene_str' => (string)$scene]],
            ];
        } else {
            // 临时二维码
            $params = [
                'expire_seconds' => $expire,
                'action_name' => is_int($scene) ? 'QR_LIMIT_SCENE' : 'QR_LIMIT_STR_SCENE',
                'action_info' => ['scene' => ['scene_id' => is_int($scene) ? $scene : null, 'scene_str' => (string)$scene]],
            ];
        }
        $url = self::BASE_API_URL . "cgi-bin/qrcode/create?access_token={$this->access_token}";
        $data = $this->httpRequest($url, $params);
        if (!empty($data['ticket'])) {
            $data['src'] = "https://mp.weixin.qq.com/cgi-bin/showqrcode?ticket={$data['ticket']}";
        }
        return $data;
    }
    function createMenu(array $menu): array
    {
        $url = self::BASE_API_URL . "cgi-bin/menu/create?access_token={$this->access_token}";
        return $this->httpRequest($url, $menu);
    }
    function getMenu(): array
    {
        $url = self::BASE_API_URL . "cgi-bin/menu/get?access_token={$this->access_token}";
        return $this->httpRequest($url);
    }
    /**
     * 校验微信服务器请求
     */
    public function checkSignature(array $get = null): bool
    {
        $aesType = $this->config['aesType'] ?? 0;
        if ($aesType === 0 || ($aesType === 1 && empty($this->config['token'])) || ($aesType === 2 && empty($this->encodingAesKey))) {
            return true;
        }
        $get = $get ?? $_GET;
        $signature = $get["signature"] ?? '';
        $timestamp = $get["timestamp"] ?? '';
        $nonce = $get["nonce"] ?? '';
        $tmpArr = [$this->config['token'], $timestamp, $nonce];
        sort($tmpArr, SORT_STRING);
        $tmpStr = sha1(implode($tmpArr));
        return $tmpStr === $signature;
    }
    /**
     * 接收并解析消息为数组
     */
    public function getReceivedMessage()
    {
        $postStr = file_get_contents("php://input");
        $data = null;
        if (!empty($postStr)) {
            // 尝试 JSON 解析
            $jsonData = json_decode($postStr, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($jsonData)) {
                $data = $jsonData;
            } else {
                // 尝试 XML 解析，禁用外部实体，防止 XXE
                $xmlObj = simplexml_load_string($postStr, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NONET);
                if ($xmlObj) {
                    $data = json_decode(json_encode($xmlObj), true);
                }
            }
        }
        $this->receivedMessage = $data ?: [];
        return $this->receivedMessage;
    }
    public function replyText($content, $toUser = null, $fromUser = null): string
    {
        $time = time();
        $tpl = <<<XML
<xml>
  <ToUserName><![CDATA[%s]]></ToUserName>
  <FromUserName><![CDATA[%s]]></FromUserName>
  <CreateTime>%d</CreateTime>
  <MsgType><![CDATA[text]]></MsgType>
  <Content><![CDATA[%s]]></Content>
</xml>
XML;
        $toUser or $toUser = $this->receivedMessage['FromUserName'];
        $fromUser or $fromUser = $this->receivedMessage['ToUserName'];
        return trim(sprintf($tpl, $toUser, $fromUser, $time, $content));
    }
    /**
     * XML 转数组
     */
    private function xmlToArray($xmlObj)
    {
        return json_decode(json_encode($xmlObj), true);
    }
    /*protected function cache($key, $value = null, $expire = 7200) {
        $file = sys_get_temp_dir() . '/wechat_'.$this->appid.'_' . md5($key) . '.json';
        if(is_null($value)) {
            $cache = file_exists($file) ? json_decode(file_get_contents($file), true) : [];
            if(isset($cache['value']) && isset($cache['created_at']) && $cache['created_at'] > (time() - $expire)) {
                return $cache['value'];
            }
            return null;
        }
        $cache = ['key' => $key, 'data' => $value, 'created_at' => time(), 'expire' => $expire];
        return file_put_contents($file, json_encode($cache));
    }*/
    protected function cache($key, $value = null, $expire = 7200)
    {
        $key = 'weixin_' . $this->appid . '_' . md5($key);
        return is_null($value) ? Cache::get($key) : Cache::set($key, $value, $expire);
    }
    protected function getAccessToken(): string
    {
        if ($access_token = $this->cache('access_token')) {
            return $access_token;
        }
        $url = "https://api.weixin.qq.com/cgi-bin/token?grant_type=client_credential&appid={$this->appid}&secret={$this->config['secret']}";
        $res = $this->httpRequest($url);
        if (!empty($res['access_token'])) {
            $this->cache('access_token', $res['access_token']);
        }
        return $res['access_token'];
    }
    protected function httpRequest(string $url, array|string $post = null): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => isset($post),
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_POSTFIELDS => is_array($post) ? json_encode($post, JSON_UNESCAPED_UNICODE) : $post
        ]);
        $res = curl_exec($ch);
        curl_close($ch);
        $data = json_decode($res, true);
        if (isset($data['errcode']) && $data['errcode'] === 40001) {
//			throw ApiException::error(ApiException::WX_INVALID_TOKEN); // 无效的 access_token
        }
        if (empty($data) || !empty($data['errcode'])) {
            //$this->setError($data['errmsg']??Helper::json_encode($res),$data['errcode']??1);
//			throw ApiException::error(ApiException::WX_API_ERROR, $this->errMsg);
        }
        return $data;
    }
}
