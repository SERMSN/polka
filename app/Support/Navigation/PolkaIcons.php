<?php

declare(strict_types=1);

namespace App\Support\Navigation;

use Illuminate\Support\HtmlString;

final class PolkaIcons
{
    public static function overview(): HtmlString
    {
        return self::svg('<rect x="3" y="3" width="7" height="9" rx="2"/><rect x="14" y="3" width="7" height="5" rx="2"/><rect x="14" y="12" width="7" height="9" rx="2"/><rect x="3" y="16" width="7" height="5" rx="2"/>');
    }

    public static function products(): HtmlString
    {
        return self::svg('<path d="M12 3l8 4.5v9L12 21l-8-4.5v-9L12 3z"/><path d="M4 7.5l8 4.5 8-4.5"/>');
    }

    public static function advertising(): HtmlString
    {
        return self::svg('<circle cx="12" cy="12" r="8.5"/><circle cx="12" cy="12" r="3.6"/>');
    }

    public static function stocks(): HtmlString
    {
        return self::svg('<path d="M3 20h18"/><path d="M6 20v-5M11 20V8M16 20v-8M21 20V4"/>');
    }

    public static function prices(): HtmlString
    {
        return self::svg('<path d="M3 12.5V4a1 1 0 011-1h8.5l8.5 8.5-9 9L3 12.5z"/><circle cx="7.5" cy="7.5" r="1.3"/>');
    }

    public static function reviews(): HtmlString
    {
        return self::svg('<path d="M4 5h16v11H9l-5 4V5z"/>');
    }

    public static function finance(): HtmlString
    {
        return self::svg('<rect x="3" y="6" width="18" height="14" rx="3"/><path d="M3 10.5h18"/>');
    }

    public static function cards(): HtmlString
    {
        return self::svg('<rect x="3" y="3" width="18" height="18" rx="4"/><path d="M3 9h18M9.5 21V9"/>');
    }

    public static function reports(): HtmlString
    {
        return self::svg('<path d="M4 6h16M4 12h16M4 18h10"/>');
    }

    public static function webhook(): HtmlString
    {
        return self::svg('<path d="M9 18h6"/><path d="M10 21h4"/><path d="M12 3a6 6 0 00-3.5 10.9c.4.3.5.8.5 1.3V16h6v-.8c0-.5.1-1 .5-1.3A6 6 0 0012 3z"/>');
    }

    public static function alert(): HtmlString
    {
        return self::svg('<path d="M18 8a6 6 0 10-12 0c0 7-3 8-3 8h18s-3-1-3-8"/><path d="M10.3 21a1.9 1.9 0 003.4 0"/>');
    }

    public static function calculator(): HtmlString
    {
        return self::svg('<rect x="4" y="3" width="16" height="18" rx="3"/><path d="M8 7h8"/><path d="M8 12h.01M12 12h.01M16 12h.01M8 16h.01M12 16h.01M16 16h.01"/>');
    }

    public static function sync(): HtmlString
    {
        return self::svg('<path d="M21 12a9 9 0 01-9 9 9 9 0 01-7.4-3.9"/><path d="M3 12a9 9 0 019-9 9 9 0 017.4 3.9"/><path d="M21 3v5h-5"/><path d="M3 21v-5h5"/>');
    }

    public static function reconcile(): HtmlString
    {
        return self::svg('<path d="M12 3v18"/><path d="M5 7h14"/><path d="M7 7l-4 7a4 4 0 008 0L7 7z"/><path d="M17 7l-4 7a4 4 0 008 0L17 7z"/>');
    }

    public static function settings(): HtmlString
    {
        return self::svg('<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 00.34 1.88l.06.06a2 2 0 11-2.83 2.83l-.06-.06A1.7 1.7 0 0015 19.4a1.7 1.7 0 00-1 .6 1.7 1.7 0 00-.4 1.1V21a2 2 0 11-4 0v-.1a1.7 1.7 0 00-1.1-1.5 1.7 1.7 0 00-1.88.34l-.06.06a2 2 0 11-2.83-2.83l.06-.06A1.7 1.7 0 004.6 15a1.7 1.7 0 00-.6-1 1.7 1.7 0 00-1.1-.4H3a2 2 0 110-4h.1a1.7 1.7 0 001.5-1.1 1.7 1.7 0 00-.34-1.88l-.06-.06a2 2 0 112.83-2.83l.06.06A1.7 1.7 0 009 4.6a1.7 1.7 0 001-.6 1.7 1.7 0 00.4-1.1V3a2 2 0 114 0v.1a1.7 1.7 0 001.1 1.5 1.7 1.7 0 001.88-.34l.06-.06a2 2 0 112.83 2.83l-.06.06A1.7 1.7 0 0019.4 9c.1.4.3.8.6 1 .3.3.7.4 1.1.4H21a2 2 0 110 4h-.1a1.7 1.7 0 00-1.5 1.1z"/>');
    }

    private static function svg(string $body): HtmlString
    {
        return new HtmlString(
            '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$body.'</svg>'
        );
    }
}
