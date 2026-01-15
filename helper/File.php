<?php
declare(strict_types=1);

namespace helper;

use exception\BusinessException;
use RecursiveIteratorIterator;
use RecursiveDirectoryIterator;
class File
{
    /**
     *  获取类的常量的值和注释
     * @param string $className
     * @return array
     */
    static function getClassConstantsWithComments(string $className): array
    {
        try {
            $ref = new \ReflectionClass($className);
        } catch (\ReflectionException $e) {
            throw BusinessException::error('没有找到类：' . $e->getMessage());
        }
        $data = [];

        foreach ($ref->getReflectionConstants() as $const) {
            $value = $const->getValue();
            $name = $const->getName();

            // 提取注释内容（去掉 /** */ 和 *）
            $comment = $const->getDocComment();
            $msg = '';
            if ($comment) {
                $msg = trim(preg_replace(['/^\/\*\*/', '/\*\/$/', '/^\s*\*\s?/m'], '', $comment));
            }

            $data[$value] = [
                'action' => $name,
                'msg' => $msg,
            ];
        }

        return $data;
    }

    /**
     * 获取制定目录下所有文件
     * @param string $dir
     * @return array
     */
    static function getFiles(string $dir): array
    {
        $data = [];
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir),  RecursiveIteratorIterator::CHILD_FIRST );
        foreach ($files as $file) {
            if ($file->isDir() != "." && $file->isDir() != ".."){
                $data[] = $file -> getPathName();
            }
        }
        return $data;
    }
}
