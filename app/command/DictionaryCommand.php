<?php
declare(strict_types=1);

namespace app\command;

use helper\Sql;
use helper\Str;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand('helper:dictionary', '显示表字典')]
class DictionaryCommand extends Command
{
    function __invoke(OutputInterface $output, #[Argument('表名')] string $tableName = '', #[Argument('目录')] string $dirName = ''): int
    {
        if (!$tableName) {
            $output->writeln('没有输入表名。');
            return self::FAILURE;
        }
        $rows = Sql::getTableStructure($tableName, 'app\\model\\' . ($dirName ? $dirName . '\\' : '') . Str::underscoreToCamelCase($tableName));
        $table = new Table($output);
        $table->setHeaders(['序号', '表名', '说明', '字段', '标题', '类型', '长度', '为空', '自增', '默认', '索引', '外键', '模型', '类型', '选项', '备注']);
        $table->setRows($rows);
        $table->setVertical();
        $table->render();
        $text = <<<Text
        create table $tableName (
            id int primary key identity(1,1) not null,
            created_uid int not null,
            created_time datetime not null default getdate(),
            updated_uid int default null,
            updated_time datetime default null,
            status tinyint not null default 1,
            version int not null default 0,
            sort int not null default 0,
            sys tinyint not null default 0,
            remark varchar(1000) default null 
        );
        alter table $tableName add constraint FK_{$tableName}_created_uid foreign key (created_uid) references siyi_user(id);
        alter table $tableName add constraint FK_{$tableName}_updated_uid foreign key (updated_uid) references siyi_user(id);
        create index IX_{$tableName}_created_uid on $tableName(created_uid);
        create index IX_{$tableName}_updated_uid on $tableName(updated_uid);
        
        添加新字段：alter table 表名 add 列名 varchar(500) null
        添加默认值：alter table 表名 add constraint   约束名一般DF开头  default 默认值 for 列名;
        添加外键约束：alter table 表名 add constraint 约束名一般FK开头  foreign key (列名) references 外键表名(外键表列名); 
            on delete { no action | cascade | set null | set default }
            on update { no action | cascade | set null | set default };
            no action：默认值，阻止删除/更新,
            cascade：级联删除/更新子表记录,
            set null：将子表外键设为null,
            set default：将子表外键设为默认值
        添加检查约束：alter table 表名 add constraint 约束名一般CHK开头 check (列名>0);
        添加唯一约束：create unique index 索引名一般UIX开头 on 表名(字段);
        添加索引：create index 索引名一般IX开头 on 表名(列名);
        修改类型和长度：alter table 表名 alter column 列名 varchar(100);
        重命名字段：exec sp_rename '表名.列名','新列名', 'column';
        删除约束：alter table 表名 drop constraint 约束名;
        修改数据类型时，新旧类型必须兼容，可能需要先转换或清理数据，或者先删除约束
        Text;
        $output->writeln($text);
        return self::SUCCESS;
    }
}
