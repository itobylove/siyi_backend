<?php
declare(strict_types=1);

namespace app\model\base;

use app\service\Cache;
use app\model\erp\SParameters;
use exception\BusinessException;
use Respect\Validation\Validator as v;

class Parameters extends BaseModel
{
    const TABLE_NAME = 'siyi_parameters';
    const TABLE_TITLE = '参数表';
    /**
     * 数字
     */
    const INPUT_TYPE_NUMBER = 'number';
    /**
     * 文本
     */
    const INPUT_TYPE_STRING = 'string';
    /**
     * 单选
     */
    const INPUT_TYPE_RADIO = 'radio';
    /**
     * 多选
     */
    const INPUT_TYPE_SELECT = 'select';
    /**
     * 开关
     */
    const INPUT_TYPE_SWITCH = 'switch';
    /**
     * 时间
     */
    const INPUT_TYPE_TIME = 'time';
    /**
     * 日期
     */
    const INPUT_TYPE_DATE = 'date';
    /**
     * 图片
     */
    const INPUT_TYPE_IMG = 'img';
    /**
     * 文件
     */
    const INPUT_TYPE_FILE = 'file';
    /**
     * 整数
     */
    const VALUE_TYPE_INT = 'int';
    /**
     * 小数
     */
    const VALUE_TYPE_FLOAT = 'float';
    /**
     * 文本
     */
    const VALUE_TYPE_TEXT = 'text';
    /**
     * 数组
     */
    const VALUE_TYPE_ARRAY = 'array';
    /**
     * 对象
     */
    const VALUE_TYPE_OBJECT = 'object';
    /**
     * 文件
     */
    const VALUE_TYPE_FILE = 'file';
    /**
     * 日期
     */
    const VALUE_TYPE_DATE = 'date';
    const FIELD_CONFIG = [
        'code' => '编码',
        'name' => '名称',
        'category' => '分类',
        'unit_id' => '单位',
        'erp_parameter_id' => 'ERP参数ID',
        'default_value' => '默认值',
        'input_options' => ['title' => '输入配置', 'array' => 'json'],
        'input_type' => ['title' => '输入类型', 'options' => [
            self::INPUT_TYPE_NUMBER => '数字',
            self::INPUT_TYPE_STRING => '文本',
            self::INPUT_TYPE_RADIO => '单选',
            self::INPUT_TYPE_SELECT => '多选',
            self::INPUT_TYPE_SWITCH => '开关',
            self::INPUT_TYPE_TIME => '时间',
            self::INPUT_TYPE_DATE => '日期',
            self::INPUT_TYPE_IMG => '图片',
            self::INPUT_TYPE_FILE => '文件',
        ]],
        'value_type' => ['title' => '值类型', 'options' => [
            self::VALUE_TYPE_INT => '整数',
            self::VALUE_TYPE_FLOAT => '小数',
            self::VALUE_TYPE_TEXT => '文本',
            self::VALUE_TYPE_ARRAY => '数组',
            self::VALUE_TYPE_OBJECT => '对象',
            self::VALUE_TYPE_FILE => '文件',
            self::VALUE_TYPE_DATE => '日期',
        ]],
    ];


    protected $casts = [
        'input_options' => 'array',
        'default_value' => 'object',
    ];

    static function saveParameter(array $post): bool
    {
        v::input($post, [
//            'code' => v::notEmpty()->length(1, 64)->setName('参数编码'),
            'name' => v::notEmpty()->length(1, 64)->setName('参数名称'),
            'input_type' => v::notEmpty()->stringType()->in(array_keys(self::FIELD_CONFIG['input_type']['options']))->setName('参数输入类型'),
            'value_type' => v::optional(v::stringType()->in(array_keys(self::FIELD_CONFIG['value_type']['options']))->setName('参数值类型')),
        ]);
	    if(empty($post['id']) && empty($post['code'])) {
		    $post['code'] = uniqid();
	    }
        try {
	        $where = array_filter(['id' => $post['id'] ?? null, 'erp_parameter_id' => $post['erp_parameter_id'] ?? null]);
	        self::updateOrCreate($where ?: ['id' => null], $post);
            self::clearCache();
            return true;
        } catch (\Exception $e) {
            throw BusinessException::error($e->getMessage());
        }
    }

    static function deleteParameter(array $post): bool
    {
        try {
            $parameter = self::findMany($post['ids']);
            if ($parameter->count() != count($post['ids'])) {
                throw new BusinessException('操作的数据存在缺失，请刷新重试！');
            }
            self::destroy($post['ids']);
        } catch (\Exception $e) {
            throw BusinessException::error($e->getMessage());
        }
        return true;
    }
	
	public static function getSelectOptions(?string $keyBy = null, int $cacheTime = 600): array {
		$sql = "select id, code, name,category,input_type,value_type,sort,concat(name,' (',code,' )') as label,id as value from " . self::TABLE_NAME . " where status=1 order by sort";
		return Cache::select($sql, keyBy: $keyBy, cacheTime: $cacheTime);
	}

	public static function formatFromErp(SParameters|array $parameter): array {
		$inputTypeMap = [
			'TextItem'     => self::INPUT_TYPE_STRING,
			'FloatItem'    => self::INPUT_TYPE_NUMBER,
			'IntegerItem'  => self::INPUT_TYPE_NUMBER,
			'SelectItem'   => self::INPUT_TYPE_SELECT,
			'CheckboxItem' => self::INPUT_TYPE_RADIO,
			'DateItem'     => self::INPUT_TYPE_DATE,
		];
		$valueTypeMap=[
			'TextItem'     => self::VALUE_TYPE_TEXT,
			'FloatItem'    => self::VALUE_TYPE_FLOAT,
			'IntegerItem'  => self::VALUE_TYPE_INT,
			'SelectItem'   => self::VALUE_TYPE_ARRAY,
			'CheckboxItem' => self::VALUE_TYPE_ARRAY,
			'DateItem'     => self::VALUE_TYPE_DATE,
		];
		$allUnit= array_column(Unit::getSelectOptions(),'id', 'erp_unit_id');
		$unitId= empty($parameter['unitId']) ? null : ($allUnit[$parameter['unitId']] ?? Unit::importFromErp($parameter['unitId'])?->id);
		return [
			'code'             => $parameter['code'],
			'name'             => $parameter['name'],
			'input_type'       => $inputTypeMap[$parameter['dataType']] ?? self::INPUT_TYPE_STRING,
			'value_type'       => $valueTypeMap[$parameter['dataType']] ?? self::VALUE_TYPE_TEXT,
			'unit_id'          => $unitId,
			'erp_parameter_id' => $parameter['recId'],
			'sort'             => is_numeric($parameter['seq']) ? $parameter['seq'] : 0,
			'default_value'    => $parameter['defaultValue'],
			'status'           => $parameter['ifActive'] ? 1 : 0
		];
	}

	/**
	 * 导入ERP参数
	 * @param $erpId
	 * @return ?self
	 */
	public static function importFromErp($erpId): ?self {
		if(empty($erpId)){
			return null;
		}
		$parameter = SParameters::find($erpId);
		if(!$parameter) {
			throw new BusinessException('ERP参数不存在！');
		}
		$data = self::formatFromErp($parameter) + ['sys' => 1];
		$find = self::orWhere(['erp_parameter_id' => $data['erp_parameter_id'], 'code' => $data['code']])->first();
		if($find) {
			$find->update($data);
		} else {
			$find = self::create($data);
		}
		return $find;
	}
	
	/**
	 * 清除缓存
	 * @return void
	 */
	public static function clearCache(): void {
		self::getSelectOptions(null,-1);
	}
	
	/**
	 * 获取本地参数
	 *
	 * @param int         $erpId
	 * @param string|null $field
	 * @param bool        $autoCreate
	 * @return array|string|int|null
	 */
	static function getLocalParameters(int $erpId, string $field = null, bool $autoCreate = true
	): array|string|int|null {
		$allData = Cache::table(self::TABLE_NAME, [], 'erp_parameter_id'); // 参数映射
		$localData = $allData[$erpId] ?? [];
		if(empty($localData) && $autoCreate) {
			$localData = self::importFromErp($erpId)?->getAttributes();
		}
		return is_null($field) ? $localData : ($localData[$field] ?? null);
	}

}
