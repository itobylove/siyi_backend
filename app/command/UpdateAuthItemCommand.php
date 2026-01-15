<?php
declare(strict_types=1);

namespace app\command;

use app\model\sys\AuthItem;
use helper\Sql;
use helper\Str;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand('helper:updateAuthItem', '更新权限信息')]
class UpdateAuthItemCommand extends Command
{
    function __invoke(OutputInterface $output): int
    {
        $namespacePrefix = 'app\\api\\controller\\';
        $directory = BASE_PATH . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'api' . DIRECTORY_SEPARATOR . 'controller';
        $classList = Sql::getClassInNamespace($namespacePrefix, $directory);
        foreach ($classList as $className) {
            try {
                $status = false;
                $class = new \ReflectionClass($className);
                $baseRoute = strtolower('api/' . str_replace('Controller', '', str_replace($namespacePrefix, '', $className)) . '/');
                foreach ($class->getMethods() as $method) {
                    $route = strtolower($baseRoute . $method->getName());
                    $methodDocComment = $method->getDocComment();
                    if (str_contains($methodDocComment, 'disableAuthItem')) {
                        $output->writeln($route . '(不记录为权限)');
                        continue;
                    }
                    $status = true;
                    $output->writeln($this->updateAuthItem($methodDocComment, $route));
                }
                if ($status) {
                    $baseRoute .= '*';
                    $output->writeln($this->updateAuthItem($class->getDocComment(), $baseRoute));
                }
            } catch (\ReflectionException $e) {
                $output->writeln($className . '(没有这个类)');
                continue;
            }
        }
        return self::SUCCESS;
    }

    function updateAuthItem($docComment, $route): string
    {
        $docComment = Str::extractTitleAndDesc($docComment);
        $air = AuthItem::where('name', $route)->first();
        if ($air) {
            if ($air->title !== $docComment['title'] || $air->remark !== $docComment['remark']) {
                $air->title = $docComment['title'];
                $air->remark = $docComment['remark'];
                $air->save();
                return $route . '(已更新)';
            } else {
                return $route . '(没有变化)';
            }
        } else {
            $air = new AuthItem();
            $air->name = $route;
            $air->title = $docComment['title'];
            $air->remark = $docComment['remark'];
            $air->save();
            return $route . '(已添加)';
        }
    }
}
