<?php

/**
 * File: backend/core/ImageHelper.php
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * ImageHelper.php — Utility per l'elaborazione delle immagini
 * 
 * Gestione standard per tutte le immagini presenti negli asset del sito
 */

declare(strict_types=1);

class ImageHelper {
    /**
     * Emula nativamente la proprietà CSS `object-fit: cover` leggendo un file dal sistema operativo, 
     * centrandolo e scalandolo matematicamente per riempire dimensioni rigorose, 
     * ritagliando l'eccedenza e comprimendo il risultato in una stringa Base64 sicura.
     */
    public static function getCroppedBase64Image(string $filepath, int $targetWidth = 650, int $targetHeight = 250): string {
        if (!file_exists($filepath)) return '';
        $mime = @mime_content_type($filepath) ?: 'image/jpeg';
        
        // Se il server è sprovvisto della libreria di elaborazione immagini PHP GD:
        // tenta un ripiego utilizzando nativamente la CLI di ImageMagick per garantire le dimensioni.
        if (!function_exists('imagecreatefromjpeg') || !function_exists('imagecopyresampled')) {
            if (shell_exec('command -v convert')) {
                $tempOut = sys_get_temp_dir() . '/tcpdf_cover_' . uniqid() . '.jpg';
                $cmd = sprintf(
                    'convert %s -resize %dx%d^ -gravity center -extent %dx%d %s',
                    escapeshellarg($filepath),
                    $targetWidth, $targetHeight,
                    $targetWidth, $targetHeight,
                    escapeshellarg($tempOut)
                );
                shell_exec($cmd);
                if (file_exists($tempOut)) {
                    $b64 = 'data:image/jpeg;base64,' . base64_encode(file_get_contents($tempOut));
                    @unlink($tempOut);
                    return $b64;
                }
            }
            return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($filepath));
        }
        
        switch ($mime) {
            case 'image/jpeg': $src = @imagecreatefromjpeg($filepath); break;
            case 'image/png':  $src = @imagecreatefrompng($filepath); break;
            case 'image/webp': $src = @imagecreatefromwebp($filepath); break;
            default: return '';
        }
        
        if (!$src) return '';
        
        $srcW = imagesx($src);
        $srcH = imagesy($src);
        
        $srcRatio = $srcW / $srcH;
        $targetRatio = $targetWidth / $targetHeight;
        
        if ($srcRatio > $targetRatio) {
            // La sorgente è più larga, ritaglia l'eccedenza orizzontale
            $newH = $srcH;
            $newW = (int)($srcH * $targetRatio);
            $srcX = (int)(($srcW - $newW) / 2);
            $srcY = 0;
        } else {
            // La sorgente è più alta, ritaglia l'eccedenza verticale
            $newW = $srcW;
            $newH = (int)($srcW / $targetRatio);
            $srcX = 0;
            $srcY = (int)(($srcH - $newH) / 2);
        }
        
        $dst = imagecreatetruecolor($targetWidth, $targetHeight);
        // In caso di PNG con sfondo trasparente, elaborato come JPEG, imposta uno sfondo bianco
        $white = imagecolorallocate($dst, 255, 255, 255);
        imagefill($dst, 0, 0, $white);
        
        imagecopyresampled($dst, $src, 0, 0, $srcX, $srcY, $targetWidth, $targetHeight, $newW, $newH);
        
        ob_start();
        imagejpeg($dst, null, 85);
        $imgData = ob_get_clean();
        
        imagedestroy($src);
        imagedestroy($dst);
        
        return 'data:image/jpeg;base64,' . base64_encode($imgData);
    }
}