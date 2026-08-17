<?php
/**
 * PHP5.3 兼容
 * Class BackupScan
 * 规则：深度1‑3：完整重建目录；深度>=4：前3层保留，深层路径编码到文件名
 * 匹配规则示例：
 * $rules = array(
 *      '*.zip',
 *      '*.gz',
 *      '*.tz',
 *      '*备份*'
 * );
 * 2026-08-16 备份文件
 */
class CyberWinBackupFileScan
{
    private $sourceRoot;
    private $destRoot;
    private $rules = array();
    public $fileList = array(); // 扫描结果清单 [sourceAbs, targetAbs, depth]

    /**
     * @param string $sourceRoot 扫描根目录 __DIR__
     * @param string $destRoot 输出根目录 例如 /xxx/备份迁移_20260816
     * @param array $rules 匹配规则数组
     */
    public function __construct($sourceRoot, $destRoot, array $rules)
    {
        $this->sourceRoot = rtrim($sourceRoot, DIRECTORY_SEPARATOR);
        $this->destRoot = rtrim($destRoot, DIRECTORY_SEPARATOR);
        $this->rules = $rules;
        $this->fileList = array();
    }

    /**
     * 简易通配符匹配，仅支持 * 前后通配，无复杂正则
     * @param string $filename
     * @param string $pattern *.gz / *备份*
     * @return bool
     */
    private function wildcardMatch($filename, $pattern)
    {
        $p = preg_quote($pattern, '/');
        $p = str_replace('\*', '.*?', $p);
        return preg_match('/^' . $p . '$/i', $filename) > 0;
    }

    /**
     * 文件是否命中任意一条规则
     */
    private function isMatch($filename)
    {
        foreach ($this->rules as $r) {
            if ($this->wildcardMatch($filename, $r)) {
                return true;
            }
        }
        return false;
    }

    /**
     * 递归扫描
     * @param string $curDir 当前绝对路径
     * @param int $depth 当前深度，根下第一层=1
     * @param string $rel 相对sourceRoot的路径
     */
    private function recursiveScan($curDir, $depth, $rel)
    {
        $dh = opendir($curDir);
        if (!$dh) return;
        while (($entry = readdir($dh)) !== false) {
            if ($entry === '.' || $entry === '..') continue;
            $fullSrc = $curDir . DIRECTORY_SEPARATOR . $entry;
            $currRel = ($rel === '') ? $entry : $rel . DIRECTORY_SEPARATOR . $entry;

            if (is_dir($fullSrc)) {
                $this->recursiveScan($fullSrc, $depth + 1, $currRel);
            } else {
                if ($this->isMatch($entry)) {
                    // 计算目标路径
                    $targetPath = $this->calcTargetPath($currRel, $depth);
                    $targetAbs = $this->destRoot . DIRECTORY_SEPARATOR . $targetPath;
                    $this->fileList[] = array(
                        'sourceAbs' => $fullSrc,
                        'targetAbs' => $targetAbs,
                        'depth' => $depth
                    );
                }
            }
        }
        closedir($dh);
    }

    /**
     * 核心路径计算：
     * depth 1,2,3 → 完整使用原相对路径
     * depth >=4：取前3层目录，第4层往下全部转文件名前缀，#分隔
     * @param string $relPath 原始相对路径 a/b/c/d/e/file.gz
     * @param int $depth
     * @return string
     */
    private function calcTargetPath($relPath, $depth)
    {
        if ($depth <= 3) {
            return $relPath;
        }
        $parts = explode(DIRECTORY_SEPARATOR, $relPath);
        // 取出前三层目录
        $first3 = array_slice($parts, 0, 3);
        // 4层及之后所有片段
        $deepParts = array_slice($parts, 3);
        $fileNameRaw = array_pop($deepParts);
        $deepStr = implode("#", $deepParts);
        $newFilename = "[D{$depth}]_{$deepStr}#{$fileNameRaw}";
        return implode(DIRECTORY_SEPARATOR, $first3) . DIRECTORY_SEPARATOR . $newFilename;
    }

    /**
     * 执行扫描，填充fileList清单
     */
    public function scan()
    {
        $this->fileList = array();
        $this->recursiveScan($this->sourceRoot, 1, "");
        return $this->fileList;
    }

    /**
     * 根据清单复制全部文件，自动创建目标目录
     */
    public function copyByList()
    {
        $cnt = 0;
        foreach ($this->fileList as $item) {
            $src = $item['sourceAbs'];
            $dst = $item['targetAbs'];
            $dstDir = dirname($dst);
            if (!is_dir($dstDir)) {
                mkdir($dstDir, 0755, true);
            }
            if (is_file($src)) {
                copy($src, $dst);
                $cnt++;
            }
        }
        return $cnt;
    }

    /**
     * 根据清单删除源文件，高危！复制完成人工核对清单再调用
     */
    public function deleteByList()
    {
        $cnt = 0;
        foreach ($this->fileList as $item) {
            $src = $item['sourceAbs'];
            if (is_file($src)) {
                unlink($src);
                $cnt++;
            }
        }
        return $cnt;
    }

    /**
     * 输出清单html文本，用于预览核对
     */
    public function printList()
    {
        $out = "<pre>";
        $out .= "共命中文件：" . count($this->fileList) . "\n";
        $out .= str_repeat("-",120)."\n";
        foreach ($this->fileList as $row) {
            $out .= sprintf("[D%2d] 源：%s\n       目标：%s\n",
                $row['depth'],
                $row['sourceAbs'],
                $row['targetAbs']
            );
        }
        $out .= "</pre>";
        echo $out;
    }

    /**
     * 导出CSV清单，保存到目标目录，用于事后留底核对
     */
    public function exportCsv($csvFilename = "file_list.csv")
    {
        $csvPath = $this->destRoot . DIRECTORY_SEPARATOR . $csvFilename;
        if (!is_dir($this->destRoot)) {
            mkdir($this->destRoot, 0755, true);
        }
        $fp = fopen($csvPath, 'w');
        fputcsv($fp, array("depth","source_abs_path","target_abs_path"));
        foreach ($this->fileList as $r) {
            fputcsv($fp, array($r['depth'], $r['sourceAbs'], $r['targetAbs']));
        }
        fclose($fp);
        return $csvPath;
    }
    
    
        /**
     * 从导出的CSV清单载入文件列表，无需重新扫描磁盘
     * CSV字段顺序：depth,source_abs_path,target_abs_path
     * @param string $csvFile CSV绝对路径
     * @return bool 载入成功true；文件不存在/格式异常false
     */
    public function loadFromCsv($csvFile = "file_list.csv")
    {
        $目标地址=$this->destRoot."/".$csvFile;
        //echo $目标地址;
        if (!is_file($目标地址)) {
            return false;
        }
        $this->fileList = array();
        $fp = fopen($目标地址, 'r');
        $isHeader = true;
        while (($row = fgetcsv($fp)) !== false) {
            if ($isHeader) {
                $isHeader = false;
                continue;
            }
            if (count($row) !== 3) {
                continue;
            }
            $this->fileList[] = array(
                'depth'     => intval($row[0]),
                'sourceAbs' => $row[1],
                'targetAbs' => $row[2]
            );
        }
        fclose($fp);
        return true;
    }
    
    
        /**
     * 【新增扩展删除方法】基于清单删除源文件，支持正则排除列表
     * @param array $excludeRegexArr 正则表达式数组，格式['/xxx/i','/yyy/']
     * @return int 成功删除数量
     */
    public function deleteByListExclude(array $excludeRegexArr = array())
    {
        $cnt = 0;
        foreach ($this->fileList as $item) {
            $src = $item['sourceAbs'];
            if (!is_file($src)) {
                continue;
            }

            // 判断是否命中排除正则，命中则跳过
            $skip = false;
            foreach ($excludeRegexArr as $reg) {
                if (preg_match($reg, $src)) {
                    $skip = true;
                    break;
                }
            }
            if ($skip) {
                continue;
            }
            chmod($src,0664);
            unlink($src);
            $cnt++;
        }
        return $cnt;
    }
    
     public function deleteByListExcludepreeview(array $excludeRegexArr = array())
    {
        $cnt = 0;
        foreach ($this->fileList as $item) {
            $src = $item['sourceAbs'];
            if (!is_file($src)) {
                continue;
            }

            // 判断是否命中排除正则，命中则跳过
            $skip = false;
            foreach ($excludeRegexArr as $reg) {
                if (preg_match($reg, $src)) {
                    $skip = true;
                    echo "<hr><br>排除:".$src;
                    break;
                }
            }
            if ($skip) {
                continue;
            }

           // unlink($src);
            $cnt++;
        }
        return $cnt;
    }


}

/*
// ===================== 业务调用示例 =====================
$source = __DIR__;
$today = date("Ymd");
$destFolder = $source . DIRECTORY_SEPARATOR . "备份迁移_{$today}";

// 自定义匹配规则，按需增删
$matchRules = array(
    '*.zip',
    '*.gz',
    '*.tz',
    '*备份*'
);

$bs = new BackupScan($source, $destFolder, $matchRules);

// 第一步只扫描，不碰任何磁盘！
$bs->scan();

// 打印预览清单网页输出
$bs->printList();

// 导出csv清单到备份迁移_日期/file_list.csv
$bs->exportCsv();
*/
/*
// === 确认预览、核对CSV无误之后，再放开下面两行执行 ===
$bs->copyByList();       // 复制全部匹配文件
$bs->deleteByList();     // 删除原始源文件（高危，复制后人工确认再打开！等价move）
*/
?>
