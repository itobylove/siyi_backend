<?php
declare(strict_types=1);

namespace app\service;

use exception\BusinessException;
use helper\Api;
use helper\Helper;

class WxWork extends Service
{
    const API_NAME = [
        '0000000' => '默认应用',
        '1000011' => '龙腾数据推送',
        '1000034' => '爱在龙腾',
        '1000035' => '龙腾待办提醒',
        'jqrLogs' => '日志机器人',
        'jqrIt' => 'IT机器人',
        'jqrWsjk' => '尾数监控机器人',
        'jqrEcn' => 'ECN监控机器人',
        'jqrReturnGoods' => '退货监控机器人',
        'jqrZhscgl' => '珠海生产管理机器人',
        'jqrHbscgl' => '湖北生产管理机器人',
        'jqrJgzx' => '经管中心机器人',
        'jqrCostCalc' => '成本计算机器人',
        'jqrMarket' => '市场机器人',
        'jqrDdddl' => '电镀打电流机器人',
        'jqrPd' => '盘点机器人',
        'jqrDev' => '开发组机器人',
        'jqrTest' => '测试机器人',
        'jqrPzrbTest' => '测试机器人--品质报表临时',
        'jqrMRBpzyc' => 'MRB品质异常通报机器人',
        'jqrGmk' => '光模块产品日报机器人',
        'jqrZhPzrbTest' => '测试机器人--珠海品质报表临时',
        'jqrCpckcdypgz' => '成品仓库存多溢品跟踪',
        'jqrWstc' => '尾数提仓机器人',
        'jqrDjsz' => 'B镀金手指机器人',
        'jqrCNJ' => 'B沉镍金机器人',
        'jqrJobFile' => '工程文件',
        'jqrErpSyncEms' => '百能订单接口机器人',
        'jrqT0005' => '数据推送',
    ];
    const BASE_URL = 'https://qyapi.weixin.qq.com/cgi-bin/';
    const API_URL = [
        //身份认证获取用户信息
        'oauth2GetUserInfo' => 'auth/getuserinfo?access_token=ACCESS_TOKEN&code=CODE',
        //获取用户敏感信息
        'getuserdetail' => 'auth/getuserdetail?access_token=ACCESS_TOKEN',
        //发送信息
        'appSend' => 'message/send?access_token=ACCESS_TOKEN',
        //应用上传文件
        'appUpload' => 'media/upload?access_token=ACCESS_TOKEN&type=file',
        //机器人配置
        'jqrSend' => 'webhook/send?key=KEY',
        //机器人上传文件
        'jqrUpload' => 'webhook/upload_media?key=KEY&type=file',

        //全量覆盖部门接口
        'replaceparty' => 'batch/replaceparty?access_token=ACCESS_TOKEN',
        //部门列表
        'department-list' => 'department/list?access_token=ACCESS_TOKEN&id=ID',
        //全量覆盖人员接口
        'replaceuser' => 'batch/syncuser?access_token=ACCESS_TOKEN',
        //获取成员
        'getUsers' => 'user/list_id?access_token=ACCESS_TOKEN',
        //用户详情
        'user' => 'user/get?access_token=ACCESS_TOKEN&userid=USERID',
        //删除成员
        'deleteUser' => 'user/delete?access_token=ACCESS_TOKEN&userid=USERID',
    ];
    /**
     * 职务代理人
     */
    const AGENT_USER = [
        'LT0889' => [
            'H21030214' => '陈思瑜',
        ]
    ];
    /**
     * 抄送人
     */
    const CC_USER = [
        'H21040801' => '向建成',
        'H24042601' => '余涛',
        'ZH02541' => '张小迪',
    ];
    /**
     * 微信用户 -> 人事资料
     */
    const USER_MAP = [
        'LT0951' => 'H22071801',    //兰奇奇
        'LT0171' => 'H21120108',    //田海雄
        'H22050502' => 'Z22050502', //邓海清
        'H21082301' => 'Z21082301', //刘威
        'H22051701' => 'Z22051701', //曾金榜
        'H222111101' => 'H22111101', //刘渊
    ];
    /**
     * 微信无效用户
     */
    const INVALID_USER = [
        'qms' => '龙腾体系',
        'gupeizhong' => '顾培忠',
        'edward.liu' => '刘洋',
    ];
    /**
     * 错误代码
     */
    const errcode = [
        45009 => '接口调用超过限制',
        60020 => '不安全的访问IP',
    ];
    /**
     * 通信token
     * @var string
     */
    protected string $token = '';
    /**
     * 应用id
     * @var string
     */
    private string $agentid = '';
    /**
     * 企业id
     * @var string
     */
    private string $corpid;
    /**
     * 配置信息
     * @var array
     */
    private array $config;
    /**
     * 应用密钥
     * @var string
     */
    private string $secret;

    /**
     * 初始化
     * @param string $agentid
     */
    public function __construct(string $agentid = '1000011')
    {
        $this->agentid = $agentid;
        $this->config = config('wxwork');
        $this->corpid = $this->config['corpId'];
        $this->secret = $this->config[$agentid];
    }

    static function init(string $agentid = '1000011'): WxWork
    {
        return new self($agentid);
    }

    /**
     * 地址转换
     * @param string $url
     * @param array $rep
     * @return string
     */
    function url(string $url = '', array $rep = []): string
    {
        $url = self::API_URL[$url] ?? $url;
        $url = str_starts_with($url, 'http') ? $url : self::BASE_URL . $url;
        if (str_contains($url, 'ACCESS_TOKEN')) {
            $rep['ACCESS_TOKEN'] = $this->getToken();
        }
        return str_replace(array_keys($rep), array_values($rep), $url);
    }

    /**
     * 获取token
     * @param bool $new 是否强制获取新token
     * @return string|null
     */
    private function getToken(bool $new = false): ?string
    {
        $key = "wxwork_token_{$this->agentid}";
        if ($new) {
            Cache::delete($key);
        }
        return Cache::getOrSet(
            $key,
            fn() => $this->send(
                self::BASE_URL . 'gettoken',
                ['corpid' => $this->corpid, 'corpsecret' => $this->secret],
                'get',
                'access_token'
            ),
            7200
        );
    }

    /**
     * 获取用户信息
     * @param string $userid
     * @return mixed
     */
    function getUser(string $userid): mixed
    {
        return $this->send($this->url('user', ['USERID' => $userid]));
    }


    /**
     * 发送数据
     *
     * @param string $url
     * @param array $data
     * @param string $type
     * @param string|null $field
     * @param bool $sendError 是否发送错误
     * @param int $retry 重试次数
     * @return mixed
     */
    function send(
        string $url,
        array  $data = [],
        string $type = 'post',
        string $field = null,
        bool   $sendError = true,
        int    $retry = 0
    ): mixed
    {
        $result = $type === 'post' ? Http::post($url, $data) : Http::get($url, $data);
        $errcode = $result['errcode'] ?? 0;
        $errmsg = $result['errmsg'] ?? '';
        //自动重试 状态码=>等待时长(秒)  40014:不合法的access_token    45009:接口调用超过限制
        $errorWaitList = [40014 => 3, 45009 => 30];
        if (array_key_exists($errcode, $errorWaitList) && $retry < 3) {
            sleep(($retry + 1) * $errorWaitList[$errcode]);
            return $this->send($url, $data, $type, $field, $sendError, $retry + 1);
        }
        if ($errcode > 0 && $sendError) {
            $info = ['url' => $url, 'post' => $data, 'res' => $result, 'env' => BusinessException::getEnvData(), 'trace' => BusinessException::getTraceData()];
            self::jqrSendQueue(['content' => Helper::json_encode($info)]);
        }
        if ($errcode > 0) {
            throw BusinessException::error(BusinessException::WW_API_ERROR, $errmsg, $result);
        }
        return $field && $result ? $result[$field] ?? null : $result;
    }

    function getJsApiTicket(bool $getNew = null)
    {
        $key = 'jsapi_ticket:' . $this->agentid;
        $ticket = Cache::get($key);
        if (empty($ticket) or $getNew) {
            $url = "https://qyapi.weixin.qq.com/cgi-bin/get_jsapi_ticket?debug=1&access_token=" . $this->getToken();
            $ticket = $this->send($url, type: 'get', field: 'ticket');
            Cache::set($key, $ticket, 7000);
        }
        return $ticket;
    }

    function getAgentTicket(bool $getNew = null)
    {
        $key = 'agent_ticket:' . $this->agentid;
        $ticket = Cache::get($key);
        if (empty($ticket) or $getNew) {
            $url = "https://qyapi.weixin.qq.com/cgi-bin/ticket/get?&type=agent_config&debug=1&access_token=" . $this->getToken();
            $ticket = $this->send($url, type: 'get', field: 'ticket');
            Cache::set($key, $ticket, 7000);
        }
        return $ticket;
    }

    static function makeSignature($ticket, $nonceStr, $timestamp, $url): string
    {
        $string = "jsapi_ticket=$ticket&noncestr=$nonceStr&timestamp=$timestamp&url=$url";
        return sha1($string);
    }

    function getJSConfig($url, $isAgent = false): array
    {
        $timestamp = time();
        $nonceStr = uniqid();
        return [
            'agentId' => $this->agentid, 'corpId' => $this->config['corpId'], 'timestamp' => $timestamp,
            'nonceStr' => $nonceStr, 'url' => $url,
            'signature' => self::makeSignature($isAgent ? $this->getAgentTicket() : $this->getJsApiTicket(), $nonceStr, $timestamp, $url),
        ];
    }


    /**
     * 机器人发送数据
     *
     * @see https://work.weixin.qq.com/api/doc/90000/90136/91770
     *
     * @param array $data
     * @param string $type
     * @param string $jqr
     * @return mixed
     */
    public function jqrSend(
        array  $data = [],
        string $type = 'text',
        string $jqr = 'jqrLogs'
    ): mixed
    {
        return $this->send($this->url('jqrSend', ['KEY' => $this->config[$jqr]]), ['msgtype' => $type, $type => $data]
        );
    }

    /**
     * 发送群消息-队列
     *
     * @param array|string $data 消息内容
     * @param string $type 消息类型
     * @param string $jqr 机器人名称
     * @param int $level 优先级 （数字小优先）
     * @return string|null
     */
    static function jqrSendQueue(array|string $data = [], string $type = 'text', string $jqr = 'jqrLogs', int $level = 100): ?string
    {
        $data = is_string($data) ? ['content' => $data] : $data;
        // @todo 队列
        return null;
    }

    /**
     * 发送群消息 (支持自动上传文件)
     *
     * @param array|string $data 消息内容
     * @param string $type 消息类型
     * @param string $jqr 机器人名称
     * @return bool
     */
    static function jqrSendMsg(array|string $data = [], string $type = 'text', string $jqr = 'jqrLogs'): bool
    {
        $data = is_string($data) ? ['content' => $data] : $data;
        $weChat = new self();
        if ($file = $data['file'] ?? '') {
            $data['media_id'] = $weChat->uploadFile($file['path'] ?? $file, $file['filename'] ?? '', $jqr);
            unset($data['file']);
        }
        $result = $weChat->jqrSend($data, $type, $jqr);
        return isset($result['errcode']) && $result['errcode'] === 0;
    }


    /**
     * 应用发送数据
     * @see https://developer.work.weixin.qq.com/document/path/90236
     * @param array $data 消息内容
     * @param array $touser 接收人
     * @param array $totag 接收人分组
     * @param array $toparty 接收部门
     * @param string $type 消息类型
     * @param bool $agentUser 是否使用代理人
     * @param bool $cc 是否抄送
     * @return mixed
     */
    public function appSend(
        array  $data = [],
        array  $touser = [],
        array  $totag = [],
        array  $toparty = [],
        string $type = 'textcard',
        bool   $agentUser = true,
        bool   $cc = true
    ): mixed
    {
        /*   $type :
        [
            'text' => '文本消息',
            'voice' => '语音消息',
            'video' => '视频消息',
            'file' => '文件消息',
            'textcard' => '文本卡片消息',
            'news' => '图文消息',
            'mpnews' => '图文消息（mpnews）',
            'markdown' => 'markdown消息',
            'miniprogram_notice' => '小程序通知消息',
            'template_card' => '模板卡片消息',
        ];
     */
        //处理按用户发送
        if (!empty($touser)) {
            if (array_is_list($touser)) {
                // 如果是列表，则转为二维数组
                $touser = array_combine($touser, $touser);
            }
            if ($cc) {
                $touser = array_merge($touser, static::CC_USER);
            }
            if ($agentUser) {
                foreach ($touser as $user => $name) {
                    $touser = array_merge($touser, static::AGENT_USER[$user] ?? []);
                }
            }
        }

        //处理按标签发送
        if ((!empty($totag) || !empty($toparty)) && $cc && empty($touser)) {
            $touser = static::CC_USER;
        }

        if ($type == 'textcard') {
            $data['url'] = $data['url'] ?? $this->url();
        }
        if ($type == 'news') {
            foreach ($data['articles'] as &$article) {
                $article['url'] = $article['url'] ?? $this->url();
            }
        }
        return $this->send($this->url('appSend'), [
            'agentid' => $this->agentid,
            'touser' => join('|', self::transUserId(array_keys($touser))),
            'toparty' => join('|', array_keys($toparty)),
            'totag' => join('|', array_keys($totag)),
            'msgtype' => $type,
            $type => $data
        ]);
    }

    /**
     * 发送应用消息-队列
     * @see appSend()
     */
    static function appSendQueue(
        array $data = [], array $touser = [], array $totag = [], array $toparty = [], string $type = 'textcard',
        bool  $agentUser = true, bool $cc = true, string $agentid = '1000011', int $level = 100
    ): ?string
    {
        // @todo 队列
        return null;
    }

    /**
     * 发送应用消息 (支持自动上传文件)
     * @see appSend()
     */
    static function appSendMsg(
        array $data = [], array $touser = [], array $totag = [], array $toparty = [], string $type = 'textcard',
        bool  $agentUser = true, bool $cc = true, string $agentid = '1000011'
    ): ?string
    {
        $weChat = new self($agentid);
        if ($file = $data['file'] ?? '') {
            $data['media_id'] = $weChat->uploadFile($file['path'] ?? $file, $file['filename'] ?? '');
            unset($data['file']);
        }
        $result = $weChat->appSend($data, $touser, $totag, $toparty, $type, $agentUser, $cc);
        return isset($result['errcode']) && $result['errcode'] === 0;
    }

    /**
     * 人事ID和微信ID 互转
     *
     * @param array|string $userid 用户ID
     * @param bool $reverse 是否反转 true:人事ID转微信ID false:微信ID转人事ID
     * @return string|array
     */
    static function transUserId(array|string $userid, bool $reverse = true): string|array
    {
        $idList = is_array($userid) ? $userid : [$userid];
        $userMap = $reverse ? array_flip(self::USER_MAP) : self::USER_MAP;
        $idList = array_map(fn($id) => $userMap[$id] ?? $id, $idList);
        return is_array($userid) ? $idList : ($idList[0] ?? '');
    }


    /**
     * 上传文件
     * @param string $path
     * @param string $filename
     * @param string $jqr
     * @return string
     */
    public function uploadFile(string $path, string $filename = '', string $jqr = '', $options = ['timeout' => 10]): string
    {
        $filename or $filename = basename($path);
        $url = $this->url($jqr ? 'jqrUpload' : 'appUpload', $jqr ? ['KEY' => $this->config[$jqr]] : []);
        $res = Api::upload($url, [$filename => $path], $options);
        $result = json_decode($res, true);
        if (empty($result['media_id'])) {
            $err = static::errcode[$result['errcode']] ?? '未知';
            $str = "错误代码：{$result['errcode']}\n";
            $str .= "错误描述：{$err}\n";
            $str .= "执行方法：" . __METHOD__ . "\n";
            $str .= "需求字段：media_id\n";
            $str .= "通信类型：post\n";
            $str .= "通信地址：$url\n";
            $str .= "发送数据：" . json_encode(['path' => $path, 'filename' => $filename]) . "\n";
            $str .= "返回数据：$res\n";
            $str .= '相关人员需及时处理以上错误信息，以免影响数据业务';
            self::jqrSendQueue(['content' => $str], jqr: 'jqrDev');
            return '';
        }
        MediaModel::addFile($path, $result['media_id'], $jqr ?: $this->agentid);
        return $result['media_id'];
    }

    /**
     * 获取微信用户
     * 与人事做一个映射，因为有的微信工号与人事工号不一致，人事直接改了工号导致
     * @return array
     */
    public function getUsers(): array
    {
        $wxUsers = $this->send($this->url('getUsers'), field: 'dept_user');
        foreach ($wxUsers as $index => &$user) {
            $user['hruserid'] = self::transUserId($user['userid'], false);
            if (isset(static::INVALID_USER[$user['userid']])) unset($wxUsers[$index]);
        }
        return $wxUsers;
    }


    /**
     * 获取部门列表
     * @return mixed
     */
    public function getDeptList(): mixed
    {
        return $this->send($this->url('department-list'), field: 'department');
    }

    /**
     * 认证
     * @param $code
     * @return mixed
     */
    public function oauth2GetUserInfo($code): mixed
    {
        $user = $this->send($this->url('oauth2GetUserInfo', ['CODE' => $code]), type: 'get');
        return empty($user['user_ticket']) ? $user : $this->send($this->url('getuserdetail'), ['user_ticket' => $user['user_ticket']]);
    }
}
