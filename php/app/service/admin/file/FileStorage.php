<?php

namespace app\service\admin\file;

use app\service\admin\file\src\Local;
use app\service\admin\file\src\Oss;
use exceptions\ApiException;
use think\file\UploadedFile;
use utils\Config;
use utils\Time;

class FileStorage
{
    protected object $storageClass;

    /**
     * 允许上传的文件扩展名白名单
     * @var array
     */
    protected array $allowedExtensions = [
        // 文档类
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx',
        'txt', 'csv', 'rtf', 'odt', 'ods', 'odp',
        // 图片类
        'jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg', 'ico', 'tif', 'tiff',
        // 压缩包类
        'zip', 'rar', '7z', 'tar', 'gz',
        // 音频类
        'mp3', 'wav', 'ogg', 'flac', 'aac', 'm4a',
        // 视频类
        'mp4', 'avi', 'mov', 'wmv', 'flv', 'mkv', 'webm',
        // 其他常用类型
        'json', 'xml', 'apk', 'ipa',
    ];

    /**
     * 危险文件扩展名黑名单（即使在白名单中也禁止）
     * @var array
     */
    protected array $dangerousExtensions = [
        'php', 'php3', 'php4', 'php5', 'php7', 'phtml', 'phar',
        'exe', 'bat', 'cmd', 'sh', 'bash', 'com', 'scr',
        'js', 'jsp', 'jspx', 'asp', 'aspx', 'asa', 'cer', 'cdx',
        'htaccess', 'htpasswd', 'ini', 'config',
        'pl', 'cgi', 'py', 'pyc', 'rb', 'java', 'class',
    ];

    /**
     * 上传文件
     * @param UploadedFile $file
     * @param int $use_storage_type
     * @param string $rootPathName
     * @param string $fileName
     * @throws ApiException
     */
    public function __construct(UploadedFile $file, int $use_storage_type = -1, string $rootPathName = 'upload/file', string $fileName = '')
    {
        $storage_type = Config::get('storageType');
        if ($use_storage_type > -1) {
            $storage_type = $use_storage_type;
        }
        switch ($storage_type) {
            case 0:
                //本地上传
                $this->storageClass = app(Local::class);
                break;
            case 1:
                //Oss上传
                $this->storageClass = app(Oss::class);
                break;
            case 2:
                //Cos上传
                // $result = \Cos::uploadFile($pathname, $params);
                break;
        }
        $extension = strtolower($file->getOriginalExtension());

        // 文件扩展名安全验证
        $this->validateExtension($extension);
        if (empty($rootPathName)) {
            $filePath = 'upload/file/' . date('Ym');
        } else {
            $filePath = $rootPathName;
        }
        $this->storageClass->setFilePath($filePath);
        if (empty($fileName)) {
            $fileName = $this->randomFileName() . '.' . $extension;
        }
        $this->storageClass->setFileName($fileName);

        $this->storageClass->setOrgPath($file->getRealPath());
        $this->storageClass->setFile($file);
    }


    /**
     * 保存文件
     * @return string
     * @throws \exceptions\ApiException
     */
    public function save(): string
    {
        return $this->storageClass->save();
    }

    /**
     * 获取一个不重复的名称
     * @return string
     */
    protected function randomFileName(): string
    {
        $pattern = '1234567890abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLOMNOPQRSTUVWXYZ';
        $str = '';
        for ($i = 0; $i < 18; $i++) {
            $str .= $pattern[mt_rand(0, strlen($pattern) - 1)];
        }
        return Time::now() . $str;
    }

    /**
     * 验证文件扩展名是否安全
     * @param string $extension
     * @return void
     * @throws ApiException
     */
    protected function validateExtension(string $extension): void
    {
        // 去除扩展名前后空格和点号
        $extension = trim(strtolower($extension), '. ');

        // 检查是否为空
        if (empty($extension)) {
            throw new ApiException('文件扩展名不能为空');
        }

        // 检查是否在危险扩展名黑名单中
        if (in_array($extension, $this->dangerousExtensions)) {
            throw new ApiException('禁止上传此类型文件：' . $extension);
        }

        // 检查是否在允许的白名单中
        if (!in_array($extension, $this->allowedExtensions)) {
            throw new ApiException('不支持的文件类型：' . $extension);
        }
    }

    /**
     * 设置自定义允许的扩展名列表
     * @param array $extensions
     * @return $this
     */
    public function setAllowedExtensions(array $extensions): static
    {
        $this->allowedExtensions = array_map('strtolower', $extensions);
        return $this;
    }

    /**
     * 追加允许的扩展名
     * @param array $extensions
     * @return $this
     */
    public function addAllowedExtensions(array $extensions): static
    {
        $this->allowedExtensions = array_unique(array_merge(
            $this->allowedExtensions,
            array_map('strtolower', $extensions)
        ));
        return $this;
    }
}