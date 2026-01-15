<?php
declare(strict_types=1);

namespace app\model\sys;

use app\model\base\BaseModel;

class File extends BaseModel {
	const TABLE_NAME = 'siyi_file';
	const TABLE_TITLE = '附件管理';
	const FILE_TYPE_EXT = [
		'image' => ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp'],
		'video' => ['mp4', 'avi', 'mkv', 'mov', 'wmv'],
		'audio' => ['mp3', 'wav', 'ogg', 'flac'],
	];
	
	static function addFile($file,$wx_media,$wx_appid='',$refer='',$add=[]): bool|int|string {
		$fileInfo=self::getFileInfo($file);
		if(empty($refer)){
			$trace=debug_backtrace()[1];
			$refer=$trace['class']."->".$trace['function'];
		}
		return (new static())->insert([...$fileInfo,'wx_appid'=>$wx_appid,'wx_media'=>$wx_media,'refer'=>$refer,...$add]);
	}
	
	static function getFileInfo($file): array {
		$pathInfo = pathinfo($file);
		return [
			'type' => array_filter(array_keys(self::FILE_TYPE_EXT), fn($type) => in_array($pathInfo['extension'], self::FILE_TYPE_EXT[$type]))[0] ?? 'file',
			'dir'=>ltrim(File::pathFormat(str_replace(ROOT_PATH,'',$pathInfo['dirname']),true),'/'),
			'name'=>$pathInfo['basename'],
			'size'=>filesize($file)/1024,
		];
	}
	
	/**
	 * 文件路径格式化 （转换反斜线和多余的斜线）
	 *
	 * @param string|null $path
	 * @param bool|null   $isDir 是否是文件夹（文件夹最后加上/）
	 * @return string
	 */
	public static function pathFormat(string|null $path, bool $isDir = null): string {
		PHP_OS === 'WINNT' || $path = '/' . $path;
		$path = (string)str_replace(['\\', "//",], ['/', "/"], $path);
		$isDir && $path = rtrim($path, '/') . '/';
		return $path;
	}
}
