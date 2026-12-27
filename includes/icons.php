<?php
/** Inline SVG icon set (no external requests, so icons work offline and in previews). */
function icon(string $name, int $size = 20, string $class = ''): string
{
    static $paths = null;
    if ($paths === null) {
        $paths = [
            'atom'    => '<circle cx="12" cy="12" r="1.6"/><ellipse cx="12" cy="12" rx="10" ry="4.4"/><ellipse cx="12" cy="12" rx="10" ry="4.4" transform="rotate(60 12 12)"/><ellipse cx="12" cy="12" rx="10" ry="4.4" transform="rotate(120 12 12)"/>',
            'flask'   => '<path d="M9 3h6M10 3v5.2L4.8 18.1A2 2 0 0 0 6.5 21h11a2 2 0 0 0 1.7-2.9L14 8.2V3"/><path d="M7.3 15h9.4"/>',
            'leaf'    => '<path d="M4 20c0-8 6-14 16-15 1 11-5 16-12 16H4z"/><path d="M4 20c4-6 8-9 12-10"/>',
            'dna'     => '<path d="M7 3c0 6 10 6 10 12S7 21 7 21"/><path d="M17 3c0 6-10 6-10 12s10 6 10 6"/><path d="M8.5 7h7M8.5 17h7M9.8 10.5h4.4"/>',
            'heart'   => '<path d="M12 20s-7-4.5-9.2-9A5.1 5.1 0 0 1 12 6a5.1 5.1 0 0 1 9.2 5c-2.2 4.6-9.2 9-9.2 9z"/>',
            'play'    => '<path d="M8 5.5v13l11-6.5z" fill="currentColor" stroke="none"/>',
            'lock'    => '<rect x="4.5" y="10.5" width="15" height="10" rx="2.5"/><path d="M8 10.5V7.8a4 4 0 0 1 8 0v2.7"/>',
            'doc'     => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/><path d="M9 13h6M9 17h4"/>',
            'external'=> '<path d="M14 4h6v6"/><path d="M20 4l-8.5 8.5"/><path d="M19 14v5a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1h5"/>',
            'clock'   => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/>',
            'check'   => '<path d="M4.5 12.5l5 5 10-11"/>',
            'checkc'  => '<circle cx="12" cy="12" r="9"/><path d="M8 12.4l2.6 2.6L16 9.6"/>',
            'x'       => '<path d="M6 6l12 12M18 6L6 18"/>',
            'menu'    => '<path d="M4 7h16M4 12h16M4 17h16"/>',
            'user'    => '<circle cx="12" cy="8.5" r="3.8"/><path d="M4.8 20a7.5 7.5 0 0 1 14.4 0"/>',
            'users'   => '<circle cx="9" cy="8.5" r="3.4"/><path d="M2.8 20a6.4 6.4 0 0 1 12.4 0"/><path d="M16.5 5.6a3.4 3.4 0 0 1 0 6.6"/><path d="M18 20a6.5 6.5 0 0 0-1.6-4.1"/>',
            'flame'   => '<path d="M12 22c3.9 0 6.5-2.5 6.5-6 0-4.6-4.8-6.3-4-13.9-3.9 1.6-5.6 5.2-5.6 7.4 0 1.4-1 2.1-1.7 1.2-.5-.6-.7-1.6-.7-2.5C4.9 10.3 4.5 12.9 4.5 15c0 4 3.2 7 7.5 7z"/>',
            'target'  => '<circle cx="12" cy="12" r="8.5"/><circle cx="12" cy="12" r="4.5"/><circle cx="12" cy="12" r="1.1" fill="currentColor" stroke="none"/>',
            'chart'   => '<path d="M4 20V9M10 20V4M16 20v-7M22 20H2"/>',
            'book'    => '<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5z"/><path d="M4 5.5v15"/>',
            'cog'     => '<circle cx="12" cy="12" r="3.2"/><path d="M12 2.5v2.6M12 18.9v2.6M3.6 7.4l2.2 1.3M18.2 15.3l2.2 1.3M3.6 16.6l2.2-1.3M18.2 8.7l2.2-1.3"/>',
            'plus'    => '<path d="M12 5v14M5 12h14"/>',
            'edit'    => '<path d="M4 20h4L20 8l-4-4L4 16z"/><path d="M14.5 5.5l4 4"/>',
            'trash'   => '<path d="M4 7h16M9 7V5h6v2M6 7l1 13h10l1-13"/>',
            'search'  => '<circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5"/>',
            'arrow'   => '<path d="M5 12h13M13 6l6 6-6 6"/>',
            'back'    => '<path d="M19 12H6M11 6l-6 6 6 6"/>',
            'spark'   => '<path d="M12 3l2.2 5.8L20 11l-5.8 2.2L12 19l-2.2-5.8L4 11l5.8-2.2z"/>',
            'yt'      => '<rect x="2.5" y="6" width="19" height="12" rx="3.5"/><path d="M10.5 9.5v5l4.5-2.5z" fill="currentColor" stroke="none"/>',
            'mail'    => '<rect x="3" y="5.5" width="18" height="13" rx="2.5"/><path d="M4 7l8 6 8-6"/>',
            'shield'  => '<path d="M12 3l8 3v6c0 5-3.4 8-8 9-4.6-1-8-4-8-9V6z"/><path d="M9 12.3l2 2 4-4.3"/>',
            'bulb'    => '<path d="M9.5 17.5h5M10 21h4"/><path d="M12 3a6 6 0 0 1 3.6 10.8c-.6.5-1.1 1.1-1.1 1.9h-5c0-.8-.5-1.4-1.1-1.9A6 6 0 0 1 12 3z"/>',
            'layers'  => '<path d="M12 3l9 5-9 5-9-5z"/><path d="M3 13l9 5 9-5"/>',
            'google'  => '<path d="M21 12.2c0-.7-.1-1.3-.2-2H12v3.8h5.1a4.4 4.4 0 0 1-1.9 2.8v2.4h3.1c1.8-1.7 2.7-4.2 2.7-7z" fill="#4285F4" stroke="none"/><path d="M12 21c2.6 0 4.7-.8 6.3-2.3l-3.1-2.4c-.8.6-1.9.9-3.2.9-2.4 0-4.5-1.6-5.3-3.8H3.5v2.5A9 9 0 0 0 12 21z" fill="#34A853" stroke="none"/><path d="M6.7 13.4a5.4 5.4 0 0 1 0-3.4V7.5H3.5a9 9 0 0 0 0 8z" fill="#FBBC05" stroke="none"/><path d="M12 6.2c1.4 0 2.7.5 3.7 1.4l2.7-2.7A9 9 0 0 0 3.5 7.5l3.2 2.5C7.5 7.8 9.6 6.2 12 6.2z" fill="#EA4335" stroke="none"/>',
            'share'   => '<path d="M4 12v7a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-7"/><path d="M12 15V3"/><path d="M8 7l4-4 4 4"/>',
            'flag'    => '<path d="M5 21V4"/><path d="M5 5h11l-2 3.5L16 12H5"/>',
        ];
    }
    $body = $paths[$name] ?? $paths['spark'];
    return '<svg class="ic ' . e($class) . '" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" '
         . 'stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $body . '</svg>';
}
