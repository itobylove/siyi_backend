<?php
declare(strict_types=1);

namespace helper;

use Exception;
use Symfony\Component\Console\Helper\TableSeparator;

class Sql
{
    /**
     * 获取建表SQL
     * @param string $table
     * @param array $field
     * @return string
     */
    static function getSql(string $table, array $field): string
    {
        $index = '';
        $sql = "create table {$table}(\n";
        foreach ($field as $row) {
            $sql .= "   {$row['field_name']} {$row['sql']},--{$row['field_title']},{$row['remark']}\n";
            if ($row['index']) {
                $index .= "create index index_{$table}_{$row['field_name']} on {$table}({$row['field_name']});\n";
            }
        }
        $sql .= ");\n{$index}\n";
        return $sql;
    }

    /**
     * 批量处理SQL表名，自动加库前缀
     *
     * @param string $sql SQL
     * @param string $prefix 库前缀
     * @param string $rule 匹配规则
     * @return string 处理后的SQL
     */
    static function rewriteTableNames(string $sql, string $prefix = 'cimforce.dbo.', string $rule = '/^siyi_/i'): string
    {
        // 捕获 from/join 等后方的表名 + 可选别名
        $pattern = '/\b(from|join|update|into|delete\s+from)\s+([`"\[])?([a-zA-Z0-9_.]+)([`"\]])?(\s+(as\s+)?[a-zA-Z0-9_]+)?/i';
        return preg_replace_callback($pattern, function ($m) use ($prefix, $rule) {
            $keyword = $m[1];
            // 引号与表名实体
            $leftQuote = $m[2] ?? '';
            $cleanTable = $m[3];
            $rightQuote = $m[4] ?? '';
            // 别名（原样）
            $alias = $m[5] ?? '';
            // 如果匹配到引用符，保持引用包裹原样
            $wrappedTable = $leftQuote . $cleanTable . $rightQuote;
            // 已符合规则（如 siyi_ 开头）→ 不处理
            if (preg_match($rule, $cleanTable)) {
                return "$keyword $wrappedTable$alias";
            }
            // 已带库名（例如 db.table）→ 不处理
            // 注意：只检查一个点且点前后都是表段
            if (substr_count($cleanTable, '.') === 1) {
                return "$keyword $wrappedTable$alias";
            }
            // 需要加前缀
            $newTable = $prefix . $cleanTable;
            // 保留引用符格式
            $newWrapped = $leftQuote . $newTable . $rightQuote;
            return "$keyword $newWrapped$alias";
        }, $sql);
    }

    /**
     * 获取指定模型的表结构
     * @param string $tableName
     * @param string $className
     * @return array
     */
    static function getTableStructure(string $tableName, string $className): array
    {
        $sql = <<<SQL
            select t.name table_name, c.name field_name, ty.name data_type,
            case
            when ty.name in ('varchar', 'nvarchar', 'char', 'nchar')  then convert(varchar(10), c.max_length)
            when ty.name in ('decimal', 'numeric')  then convert(varchar(10), c.precision) + ',' + convert(varchar(10), c.scale)
            else cast(c.precision as varchar(10))
            end [length],
            case when c.is_nullable = 1 then '允许' else '不允许' end [isnull],
            case when c.is_identity = 1 then '是' else '否' end [identity],
            isnull(object_definition(c.default_object_id), '') [default],
            stuff(
                (select
                '\n名称：'+i.name+
                '\n类型：'+i.type_desc+
                '\n主键：'+case is_primary_key when 1 then '是' else '否' end+
                '\n降序：'+case ic.is_descending_key when 1 then '是' else '否' end+
                '\n唯一：'+case i.is_unique when 1 then '是' else '否' end+
                '\n状态：'+case i.is_disabled when 1 then '禁用' else '启用' end
                from sys.index_columns ic
                join sys.indexes i on ic.object_id = i.object_id and i.index_id = ic.index_id
                where ic.object_id = t.object_id and ic.column_id = c.column_id
                order by ic.key_ordinal
                for xml path(''))
            ,1,1,'') [index],
            stuff(
                (select
                '\n表名：'+object_name(fk.referenced_object_id)+'.'+rc.name+
                '\n名称：'+fk.name+
                '\n类型：'+fk.type+
                '\n描述：'+fk.type_desc+
                '\n创建时间：'+convert(varchar(20),fk.create_date,20)+
                '\n修改时间：'+convert(varchar(20),fk.modify_date,20)+
                '\n创建方式：'+case fk.is_ms_shipped when 1 then '系统创建' else '用户创建' end+
                '\n状态：'+case fk.is_disabled when 1 then '禁用' else '启用' end+
                '\nDELETE：'+fk.delete_referential_action_desc+
                '\nUPDATE：'+fk.update_referential_action_desc
                from sys.foreign_key_columns fkc--外键主表
                join sys.foreign_keys fk on fk.object_id = fkc.constraint_object_id--外键明细表
                join sys.columns rc on rc.object_id = fkc.referenced_object_id and rc.column_id = fkc.referenced_column_id--外键表的列
                where fkc.parent_object_id = t.object_id and fkc.parent_column_id = c.column_id
                for xml path (''))
            ,1,1,'') foreign_key
            from sys.tables t
            join sys.columns c on c.object_id = t.object_id
            join sys.types ty on ty.user_type_id = c.user_type_id
            where t.name=:table_name
            order by t.name, c.column_id
        SQL;
        $tableData = select($sql, ['table_name' => $tableName]);
        $fields = [];
        $table_name = '';
        if (class_exists($className) && method_exists($className, 'getFields')) {
            $fields = $className::getFields();
            $table_name = $className::TABLE_TITLE ?? '';
        }
        $data = [];
        foreach ($tableData as $index => $row) {
            $option = '';
            foreach ($fields[$row['field_name']]['options'] ?? [] as $key => $value) {
                $option .= "\n{$key}:{$value}";
            }
            $data[] = [
                "id" => $index + 1,
                "table_name" => $row['table_name'],
                "table_title" => $table_name,
                "field_name" => $row['field_name'],
                "field_title" => $fields[$row['field_name']]['title'] ?? '',
                "data_type" => $row['data_type'],
                "length" => $row['length'],
                "isnull" => $row['isnull'],
                "identity" => $row['identity'],
                "default" => $row['default'],
                "index" => $row['index'],
                "foreign_key" => $row['foreign_key'],
                "model" => $className,
                "type" => $fields[$row['field_name']]['type'] ?? '',
                "option" => $option,
                "remark" => $fields[$row['field_name']]['remark'] ?? '',
            ];
            $data[] = new TableSeparator();
        }
        array_pop($data);
        return $data;
    }


    /**
     * 获取指定命名空间下的所有类
     * @param string $namespacePrefix
     * @param string $directory
     * @return array
     */
    static function getClassInNamespace(
        string $namespacePrefix = 'app\\model\\',
        string $directory = BASE_PATH . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'model'
    ): array
    {
        $classList = [];
        //RecursiveDirectoryIterator 会递归访问目录结构中的每个条目
        //RecursiveIteratorIterator 将这个递归结构扁平化，使得可以用简单的 foreach 循环遍历所有文件
        //这样就能获取目录下所有层级的 .php 文件
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory));
        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                //构造相对路径并把前面斜杠去掉
                $relativePath = ltrim(str_replace($directory, '', $file->getPathname()), DIRECTORY_SEPARATOR);
                //去掉.php后缀
                $relativePath = substr($relativePath, 0, -4);
                //把斜杠替换成\,拼出类名
                $className = $namespacePrefix . str_replace(DIRECTORY_SEPARATOR, '\\', $relativePath);
                if (class_exists($className)) {
                    $classList[] = $className;
                }
            }
        }
        return $classList;
    }


    public static function buildTable(array $cfg): string
    {
        $table = $cfg['table'];
        $fieldsCfg = $cfg['fields'] ?? [];
        $primary = $cfg['primary'] ?? [];
        $unique = $cfg['unique'] ?? [];
        $foreign = $cfg['foreign'] ?? [];

        $lines = [];

        // 字段定义
        foreach ($fieldsCfg as $name => $fieldCfg) {
            $lines[] = "    [{$name}] " . self::fieldSql($fieldCfg);
        }

        // 主键
        if ($primary) {
            $pk = implode('], [', $primary);
            $lines[] = "    CONSTRAINT [PK_{$table}] PRIMARY KEY ([{$pk}])";
        }

        // 唯一键
        foreach ($unique as $ukName => $ukFields) {
            $ukStr = implode('], [', $ukFields);
            $lines[] = "    CONSTRAINT [UQ_{$table}_{$ukName}] UNIQUE ([{$ukStr}])";
        }

        // 外键
        foreach ($foreign as $fkName => $fk) {
            $local = implode('], [', $fk['local']);
            $ref = implode('], [', $fk['ref']);
            $refTable = $fk['table'];

            $lines[] =
                "    CONSTRAINT [FK_{$table}_{$fkName}] FOREIGN KEY ([{$local}]) REFERENCES [{$refTable}] ([{$ref}])";
        }

        return "CREATE TABLE [{$table}] (\n" .
            implode(",\n", $lines) .
            "\n);";
    }

    // 字段 SQL

    /**
     * @throws Exception
     */
    public static function fieldSql(array $cfg): string
    {
        $def = [
            'type' => 'int', // 数据类型
            'length' => null,  // 长度
            'scale' => null, // 小数精度
            'nullable' => true, // 是否允许为 NULL
            'default' => null, // 默认值
            'identity' => false, // 是否自增
            'collate' => null, // 排序规则
            'check' => null, // 检查条件
            'other' => '', // 其他属性
        ];
        $cfg = array_merge($def, $cfg);

        $type = strtolower($cfg['type']);
        $sql = '';

        // 类型处理
        switch ($type) {
            case 'int':
            case 'bigint':
            case 'smallint':
            case 'tinyint':
            case 'datetime':
            case 'datetime2':
            case 'date':
            case 'bit':
                $sql .= $type;
                break;

            case 'varchar':
            case 'nvarchar':
            case 'char':
            case 'nchar':
                $len = $cfg['length'] ?: 255;
                $sql .= "{$type}({$len})";
                break;

            case 'decimal':
                $p = $cfg['length'] ?: 10;
                $s = $cfg['scale'] ?: 2;
                $sql .= "decimal({$p},{$s})";
                break;
            case 'array':
            case 'object':
                $sql .= 'varchar(max)'; // 数组类型
                break;
            default:
                throw new Exception("Unsupported type: {$type}");
        }

        if ($cfg['identity']) {
            $sql .= " IDENTITY(1,1)";
        }

        if ($cfg['collate']) {
            $sql .= " COLLATE {$cfg['collate']}";
        }

        $sql .= $cfg['nullable'] ? " NULL" : " NOT NULL";

        if (!is_null($cfg['default'])) {
            if (is_string($cfg['default']) && strtoupper($cfg['default']) !== 'NULL') {
                $d = "'" . addslashes($cfg['default']) . "'";
            } else {
                $d = $cfg['default'];
            }
            $sql .= " DEFAULT {$d}";
        }

        if ($cfg['check']) {
            $sql .= " CHECK ({$cfg['check']})";
        }

        if ($cfg['other']) {
            $sql .= " " . trim($cfg['other']);
        }

        return trim($sql);
    }
}

