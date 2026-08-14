<?php
/**
 * QR Code - 使用免费 API 生成二维码图片，无需本地库或保存文件
 * API: https://api.qrserver.com/v1/create-qr-code/
 */
if (!defined('VMS_INIT')) {
    die('Direct access not permitted.');
}

class QRHelper
{
    /** 免费二维码 API，直接返回图片 URL */
    private static $API = 'https://api.qrserver.com/v1/create-qr-code/';

    /**
     * 生成唯一 token（用于访客扫码签到/签退）
     */
    public static function generateToken(): string
    {
        return bin2hex(random_bytes(16));
    }

    /**
     * 获取二维码图片 URL（内容由 API 编码，可直接用于 <img src="...">）
     * @param string $content 要编码的内容（URL、token 等）
     * @param int $size 边长像素，默认 280
     */
    public static function getQRImageUrl(string $content, int $size = 280): string
    {
        return self::$API . '?' . http_build_query([
            'size' => $size . 'x' . $size,
            'data' => $content,
        ]);
    }

    /**
     * 为访客生成 token，不保存任何图片文件
     * @return array{token: string}
     */
    public static function generateForVisitor(int $visitorId): array
    {
        return ['token' => self::generateToken()];
    }
}
