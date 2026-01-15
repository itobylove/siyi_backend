## webman特别注意事项
#### 1、静态变量是常驻内存，会话结束不会自动销毁，所以在下一次请求时会存在上一次请的值，不要使用静态变量，使用requset上下文，会话中有效，会话结束回收。
#### 2、因为是常驻内存，所以要关心内存泄漏的问题（https://www.workerman.net/doc/webman/others/memory-leak.html）



### 以后可能会用到的库
```json
    "php": ">=8.2",
    "workerman/webman-framework": "v2.1.2",
    "workerman/crontab": "v1.0.7",
    "webman/database": "v2.1.6",
    "webman/redis": "v2.1.3",
    "webman/cache": "v2.1.2",
    "webman/redis-queue": "v2.1.0",
    "webman/rate-limiter": "v1.1.3",//流量
    "webman/event": "v1.0.5",//事件
    "webman/push": "v1.1.1",//推送
    "webman/console": "v2.1.9",//控制台
    "symfony/var-dumper": "v6.4.26",//错误信息
    "symfony/translation": "v6.4.26",//多语言
    "symfony/panther": "v2.2.0",//测试
    "phpoffice/phpspreadsheet": "5.1.0",//导出office
    "guzzlehttp/guzzle": "7.10.0",// http
    "swiftmailer/swiftmailer": "v6.3.0",//邮件
    "monolog/monolog": "3.9.0",//日志
    "illuminate/events": "v10.49.0",// 事件
    "vlucas/phpdotenv": "v5.6.2",//环境变量
    "overtrue/wechat": "6.18.0",//微信
    "yansongda/pay": "v3.7.18",// 支付
    "teamones/casbin": "2.0.1",//权限
    "tecnickcom/tcpdf": "6.10.0"// pdf
```
### PHP配置
```ini
    extension=apcu.so;
    extension=pdo_sqlsrv.so
    extension=redis.so
    extension=xlswriter.so
    ;[xdebug]
    ;zend_extension=xdebug.so
    ;xdebug.mode=debug
    ;xdebug.start_with_request=yes
    ;xdebug.client_host=127.0.0.1
    ;xdebug.client_port=9003
    ;xdebug.idekey=PHPSTORM
    ;xdebug.discover_client_host=On
    ;xdebug.break_on_start=yes
    ;JIT配置
    ; 先得开 OpCache，这是前提
    opcache.enable=1
    opcache.enable_cli=1
    ; 然后开 JIT
    opcache.jit_buffer_size=100M
    opcache.jit=1255
    ;// 1255 这四位数字分别代表：
    ;// 第一位（C）：CPU 优化，1 = 开启
    ;// 第二位（R）：寄存器分配，2 = 开启
    ;// 第三位（T）：触发方式，5 = 追踪模式
    ;// 第四位（O）：优化级别，5 = 最高
    ;opcache.jit=1255 - 性能最好（生产环境用这个）
    ;opcache.jit=1235 - 性能和编译时间折中
    ;opcache.jit=1205 - 比较保守的设置
    ; 其他一些参数
    opcache.jit_max_exit_counters=8192
    opcache.jit_hot_loop=64
    opcache.jit_hot_func=127
    opcache.jit_hot_return=8
    opcache.jit_hot_side_exit=64
```
### NGINX配置
```conf
    #user Allen;
    worker_processes  10;
    events {
    worker_connections  1024;
    }
    http {
    include       mime.types;
    default_type  application/octet-stream;
    sendfile      on;
    keepalive_timeout  65;
    log_format main '$remote_addr || $remote_user || $time_local || $request || $status || $body_bytes_sent || $http_referer || $http_user_agent || $http_x_forwarded_for';
    charset utf-8;
    client_max_body_size 128M;
    
        fastcgi_send_timeout 1200s;
        fastcgi_read_timeout 1200s;
        fastcgi_connect_timeout 1200s;
        fastcgi_buffers 2 256k;
        fastcgi_buffer_size 128k;
        fastcgi_busy_buffers_size 256k;
        fastcgi_temp_file_write_size 256k;
    
        proxy_connect_timeout 1200s;
        proxy_read_timeout 1200s;
        proxy_send_timeout 1200s;
        proxy_buffers 2 256k;
        proxy_buffer_size 128k;
        proxy_busy_buffers_size 256k;
        proxy_temp_file_write_size 256k;
    
        gzip  on;
        gzip_min_length  1k;
        gzip_buffers     4 16k;
        gzip_http_version 1.1;
        gzip_comp_level 9;
        gzip_types       text/plain application/x-javascript text/css application/xml text/javascript application/x-httpd-php application/javascript application/json;
        gzip_disable "MSIE [1-6]\.";
        gzip_vary on;
    
        index      index.html index.php;
    
        server {
                listen      8080;
                server_name api.com;
                root        /Users/allen/www/backend/api/web;
                access_log  /Users/allen/www/backend/api/runtime/httpAccess.log;
                error_log   /Users/allen/www/backend/api/runtime/httpError.log;
                location / {
                       try_files $uri $uri/ /index.php$is_args$args;
                }
                location ~ \.php$ {
                    include fastcgi_params;
                    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
                    fastcgi_pass 127.0.0.1:8200;
                    fastcgi_param HTTPS on;
                    try_files $uri = 404;
                    #fastcgi_param HTTP_ACCESS_CONTROL_REQUEST_METHOD '*';
                    #fastcgi_param HTTP_ACCESS_CONTROL_REQUEST_HEADERS '*';
                    #fastcgi_param HTTP_ACCESS_CONTROL_ALLOW_CREDENTIALS '*';
                    #fastcgi_param HTTP_ACCESS_CONTROL_MAX_AGE '*';
                    #fastcgi_param HTTP_ACCESS_CONTROL_EXPOSE_HEADERS '*';
                    #fastcgi_pass unix:/var/run/php5-fpm.sock;
                }
                #location ~ ^/assets/.*\.php$ {
                #    deny all;
                #}
                location ~* /\. {
                    deny all;
                }
            }
        #upstream按照轮询（默认）方式进行负载，每个请求按时间顺序逐一分配到不同的后端服务器，如果后端服务器down掉，能自动剔除。虽然这种方式简便、成本低廉。但缺点是：可靠性低和负载分配不均衡。
        #down：表示单前的server暂时不参与负载.
        #weight：默认为1.weight越大，负载的权重就越大。
        #max_fails：允许请求失败的次数默认为1.当超过最大次数时，返回proxy_next_upstream 模块定义的错误.
        #fail_timeout : max_fails次失败后，暂停的时间。
        #backup： 其它所有的非backup机器down或者忙的时候，请求backup机器。所以这台机器压力会最轻。
    
        #ip_hash（访问ip）
        #每个请求按访问ip的hash结果分配，这样每个访客固定访问一个后端服务器，可以解决session的问题。
        #配置只需要在upstream中加入ip_hash;即可。
        #upstream tomcats {
        #      ip_hash;
        #      server 127.0.0.1:9001;
        #      server 127.0.0.1:9002;
        #}
        #fair（第三方）
        #按后端服务器的响应时间来分配请求，响应时间短的优先分配。与weight分配策略类似。
        #upstream tomcats {
        #      server 127.0.0.1:9001;
        #      server 127.0.0.1:9002;
        #      fair;
        #}
        #upstream server_group {                         #服务器群组
              #server 127.0.0.1:9001 down;
              #server 127.0.0.1:9002 backup;
              #server 127.0.0.1:9003 weight=2; # 20% 请求
              #server 127.0.0.1:9004 max_fails=2 fail_timeout=60s;
        #}
        #    代理就可以配置：proxy_pass http://server_group;
    }
```

```bash
# git 提交流程

# 1. 建分支并提交
git switch -c test                 # 从 master 创建并切换到 test
git add README.md
git commit -m "test"
git push -u origin test            # 推送并绑定 upstream（origin/test）

# 2. 更新代码
git switch test                        # 切到 test 分支
git stash                              # 暂存未提交修改，避免被 rebase 打断
git fetch origin --prune               # 获取远端最新状态并清理失效分支
git rebase origin/test                 # 先接别人已经推送到 test 的提交（同步远端 test）
git rebase origin/master               # 再把 test 的提交挪到最新 master 后面（对齐 master）
git stash pop                          # 恢复本地未提交修改
# 最后提交并推送代码

# 3. 合并分支
git switch master                  # 切回正式分支
git pull --ff-only                 # 仅允许快进，防止误合并
git merge --no-ff origin/test      # 输入备注，合并分支到 master
git push origin master             # 推送正式分支

# 4. 清理分支
git branch --contains $(git rev-parse test)         # 列出包含 test 分支最新提交的分支 (若结果中包含 master，则表示 test 已合并到 master)
git branch -D test                 # 删除本地分支 (清理之前请确保已经合并成功)
git push origin --delete test      # 删除远程分支

# 5. 如果不小心在master分支push时被阻止，可以使用如下命令
git switch -c test # 创建分支
git push -u origin test

# 6. 如果远程上已经不存在，本地分支还存在
git branch -vv | grep ': gone]' # 查看哪些分支被删除
#git branch -d branch_name
#git branch -d $(git branch -vv | grep ': gone]' | awk '{print $0}')

# 通知管理员合并，合并完成后
git switch master # 切回到master
git reset --soft HEAD~1 # 撤销提交
# git reset --hard HEAD~1 # 或撤销提交并还原更改

git pull  # 拉取最新代码
# 然后按需执行步骤4：删除分支

```
