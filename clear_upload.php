<?
require $_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php";

class ClearUpload
{
    public $mode = "listing"; // ATTENTION this value may be changed to set work mode "listing" and "deletion"
    public $operatingArray = [];
    public $steps = 100; // this value sets number of processing iterations for prevent overload system

    public function main()
    {
        global $DB;
        $rootDirPath = $_SERVER['DOCUMENT_ROOT'] . "/upload/iblock";
        $backupDirPath = $_SERVER['DOCUMENT_ROOT'] . "/upload/unused_files_backup";

        $registeredFilesArray = [];
        $query = $DB->Query('SELECT FILE_NAME, SUBDIR FROM b_file WHERE MODULE_ID = "iblock"');
        while ($row = $query->Fetch()) {
            $dir = preg_replace("/\/.*$/", "", str_replace("iblock/", "", $row['SUBDIR']));
            $registeredFilesArray[$dir] = true;
        }

        $hRootDir = opendir($rootDirPath);
        while (false !== ($subDirName = readdir($hRootDir))) {
            if ($subDirName == '.' || $subDirName == '..') {
                continue;
            }

            $subDirPath = "$rootDirPath/$subDirName";
            if (array_key_exists(preg_replace("/.*\//", "", $subDirPath), $registeredFilesArray)) {
                continue;
            }

            if (is_dir($subDirPath)) {
                $hSubDir = opendir($subDirPath);
                while (false !== ($fileName = readdir($hSubDir))) {
                    if ($fileName == '.' || $fileName == '..') {
                        continue;
                    }

                    $fullPath = "$subDirPath/$fileName";

                    if ($this->mode == "listing") {
                        echo "<pre>";
                        echo "Кандидат на удаление - " . $fullPath;
                        echo "</pre>";
                        $this->operatingArray[] = $fullPath;
                    } elseif ($this->mode == "deletion") {
                        if (!file_exists($backupDirPath . '/' . $subDirName)) {
                            CheckDirPath($backupDirPath . '/' . $subDirName . '/');
                            CopyDirFiles($fullPath, $backupDirPath . '/' . $subDirName . '/' . $fileName, true, true);
                        } else {
                            CopyDirFiles($fullPath, $backupDirPath . '/' . $subDirName . '/' . $fileName, true, true);
                        }
                        $this->operatingArray[] = $fullPath;
                    }
                }
                closedir($hSubDir);
                if ($this->mode == "deletion") {
                    DeleteDirFilesEx(str_replace($_SERVER['DOCUMENT_ROOT'], "", $subDirPath));
                }
                if (count($this->operatingArray) >= $this->steps) {
                    break;
                }
            }
        }
        echo "<p>Всего обработано файлов: <strong>" . count($this->operatingArray) . "</strong>";
    }
}

$clUpload = new ClearUpload();
$clUpload->main();
