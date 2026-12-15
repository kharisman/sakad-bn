<?php

namespace App\Support;

use HTMLPurifier;
use HTMLPurifier_Config;
use Illuminate\Support\HtmlString;

/**
 * Membersihkan HTML dari editor teks (Quill) sebelum disimpan, dan
 * menampilkannya kembali dengan aman. Hanya tag format dasar yang diizinkan;
 * script, atribut event (onclick, dll.), dan URL javascript:/data: dibuang.
 */
class RichText
{
    private static ?HTMLPurifier $purifier = null;

    public static function clean(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return null;
        }

        $clean = trim(self::purifier()->purify($html));

        // Editor kosong menghasilkan <p><br></p>: anggap kosong.
        $text = trim(html_entity_decode(strip_tags($clean), ENT_QUOTES | ENT_HTML5, 'UTF-8'), " \t\n\r\0\x0B\xC2\xA0");

        return ($text === '' && ! str_contains($clean, '<img')) ? null : $clean;
    }

    /** Tampilkan isi: HTML (sudah bersih) apa adanya, teks biasa lama di-escape. */
    public static function render(?string $value): HtmlString
    {
        if ($value === null || $value === '') {
            return new HtmlString('');
        }
        if ($value === strip_tags($value)) {
            return new HtmlString(nl2br(e($value)));
        }

        return new HtmlString(self::clean($value) ?? '');
    }

    private static function purifier(): HTMLPurifier
    {
        if (self::$purifier) {
            return self::$purifier;
        }

        $config = HTMLPurifier_Config::createDefault();
        $config->set('Core.Encoding', 'UTF-8');
        $config->set('Cache.DefinitionImpl', null);
        $config->set('HTML.Allowed', implode(',', [
            'p[class]', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'sub', 'sup',
            'h2[class]', 'h3[class]', 'h4[class]',
            'ul', 'ol', 'li[class]',
            'blockquote', 'pre', 'code', 'span[class]',
            'a[href|target|rel]', 'img[src|alt|width|height]',
        ]));
        $config->set('Attr.AllowedClasses', [
            'ql-align-center', 'ql-align-right', 'ql-align-justify',
            'ql-indent-1', 'ql-indent-2', 'ql-indent-3', 'ql-indent-4',
            'ql-code-block', 'ql-syntax',
        ]);
        $config->set('Attr.AllowedFrameTargets', ['_blank']);
        $config->set('HTML.TargetNoopener', true);
        $config->set('HTML.TargetNoreferrer', true);
        $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true]);
        $config->set('AutoFormat.Linkify', true);

        return self::$purifier = new HTMLPurifier($config);
    }
}
