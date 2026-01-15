#!/bin/bash
# 更新代码并重启服务

# 更新代码
git pull

# 重载 Webman
docker exec siyi sh -c "php /data/www/start.php reload"
