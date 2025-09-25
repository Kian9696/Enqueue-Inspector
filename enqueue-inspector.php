<?php
/**
 * Enqueue Inspector (Front-end)
 * - Prints handles of all styles/scripts actually printed on the page.
 * - Open any page with ?assets=1 (for admins) OR ?assets=YOUR_TOKEN (if token set).
 * - Safe for production if you keep it off (no query) or protect with token.
 *
 * Place in child theme and require from functions.php
 */

/* =======================
 * تنظیمات (در صورت نیاز)
 * ======================= */

// اگر می‌خواهید بدون لاگین ادمین هم گزارش‌ را ببینید، یک رمز بگذارید؛ مثلاً: 'mySecret123'
// سپس آدرس را با ?assets=mySecret123 باز کنید.
if (!defined('ENQ_INSPECTOR_SECRET')) {
    define('ENQ_INSPECTOR_SECRET', ''); // خالی = فقط ادمین لاگین‌شده اجازه دارد
}

// آیا خروجی در HTML چاپ شود یا فقط به صورت کامنت HTML؟ (both|html|comment)
if (!defined('ENQ_INSPECTOR_OUTPUT')) {
    define('ENQ_INSPECTOR_OUTPUT', 'both');
}

/* =======================
 * منطق دسترسی
 * ======================= */

function enq_inspector_is_allowed(): bool {
    if (is_admin()) return false; // فقط فرانت‌اند
    $q = isset($_GET['assets']) ? sanitize_text_field((string)$_GET['assets']) : '';
    if ($q === '') return false;

    // حالت 1: ادمین لاگین کرده و ?assets=1
    if ($q === '1' && current_user_can('manage_options')) {
        return true;
    }

    // حالت 2: توکن سفارشی
    if (ENQ_INSPECTOR_SECRET !== '' && hash_equals((string)ENQ_INSPECTOR_SECRET, (string)$q)) {
        return true;
    }

    return false;
}

/* =======================
 * گردآوری و چاپ گزارش
 * ======================= */

add_action('wp_footer', function () {
    if (!enq_inspector_is_allowed()) return;

    global $wp_styles, $wp_scripts;

    $styles = [];
    if ($wp_styles instanceof WP_Styles) {
        foreach ((array)$wp_styles->done as $h) {
            if (!isset($wp_styles->registered[$h])) continue;
            $r = $wp_styles->registered[$h];
            $styles[] = [
                'handle' => $h,
                'src'    => wp_make_link_relative($r->src ?: ''),
                'ver'    => isset($r->ver) ? $r->ver : '',
                'media'  => isset($r->args) ? $r->args : '',
                'deps'   => isset($r->deps) ? implode(',', (array)$r->deps) : '',
            ];
        }
    }

    $scripts = [];
    if ($wp_scripts instanceof WP_Scripts) {
        foreach ((array)$wp_scripts->done as $h) {
            if (!isset($wp_scripts->registered[$h])) continue;
            $r = $wp_scripts->registered[$h];
            $scripts[] = [
                'handle' => $h,
                'src'    => wp_make_link_relative($r->src ?: ''),
                'ver'    => isset($r->ver) ? $r->ver : '',
                'deps'   => isset($r->deps) ? implode(',', (array)$r->deps) : '',
                // تشخیص تقریبی head/footer (محل چاپ)؛ دقیق نیست اما کمک می‌کند
                'group'  => method_exists($wp_scripts, 'get_data') && $wp_scripts->get_data($h, 'group') ? 'footer' : 'head',
            ];
        }
    }

    // ساخت خروجی
    $report = [
        'url'     => esc_url_raw(home_url(add_query_arg(NULL, NULL))),
        'theme'   => wp_get_theme()->get('Name') . ' v' . wp_get_theme()->get('Version'),
        'time'    => current_time('mysql'),
        'styles'  => $styles,
        'scripts' => $scripts,
    ];

    // HTML ساده و خوانا
    $html = '<div id="enqueue-inspector" style="direction:ltr; text-align:left; background:#0b1020; color:#e6edf3; padding:18px; font:14px/1.5 ui-monospace,Menlo,Consolas,monospace; border-top:4px solid #2f81f7; z-index:999999;">';
    $html .= '<h3 style="margin:0 0 12px;">Enqueue Inspector</h3>';
    $html .= '<div><strong>URL:</strong> ' . esc_html($report['url']) . '</div>';
    $html .= '<div><strong>Theme:</strong> ' . esc_html($report['theme']) . '</div>';
    $html .= '<div><strong>Time:</strong> ' . esc_html($report['time']) . '</div>';

    $html .= '<h4 style="margin:16px 0 8px;">Styles (' . count($styles) . ')</h4>';
    if ($styles) {
        $html .= '<table style="width:100%; border-collapse:collapse;"><thead><tr>';
        foreach (['#','handle','media','ver','deps','src'] as $c) {
            $html .= '<th style="border-bottom:1px solid #30363d; padding:6px; text-align:left;">' . esc_html($c) . '</th>';
        }
        $html .= '</tr></thead><tbody>';
        $i=1;
        foreach ($styles as $s) {
            $html .= '<tr>';
            $html .= '<td style="border-bottom:1px solid #30363d; padding:6px;">' . $i++ . '</td>';
            $html .= '<td style="border-bottom:1px solid #30363d; padding:6px;"><code>' . esc_html($s['handle']) . '</code></td>';
            $html .= '<td style="border-bottom:1px solid #30363d; padding:6px;"><code>' . esc_html($s['media']) . '</code></td>';
            $html .= '<td style="border-bottom:1px solid #30363d; padding:6px;"><code>' . esc_html($s['ver']) . '</code></td>';
            $html .= '<td style="border-bottom:1px solid #30363d; padding:6px;"><code>' . esc_html($s['deps']) . '</code></td>';
            $html .= '<td style="border-bottom:1px solid #30363d; padding:6px; word-break:break-all;"><code>' . esc_html($s['src']) . '</code></td>';
            $html .= '</tr>';
        }
        $html .= '</tbody></table>';
    } else {
        $html .= '<div>(No styles printed)</div>';
    }

    $html .= '<h4 style="margin:16px 0 8px;">Scripts (' . count($scripts) . ')</h4>';
    if ($scripts) {
        $html .= '<table style="width:100%; border-collapse:collapse;"><thead><tr>';
        foreach (['#','handle','group','ver','deps','src'] as $c) {
            $html .= '<th style="border-bottom:1px solid #30363d; padding:6px; text-align:left;">' . esc_html($c) . '</th>';
        }
        $html .= '</tr></thead><tbody>';
        $i=1;
        foreach ($scripts as $s) {
            $html .= '<tr>';
            $html .= '<td style="border-bottom:1px solid #30363d; padding:6px;">' . $i++ . '</td>';
            $html .= '<td style="border-bottom:1px solid #30363d; padding:6px;"><code>' . esc_html($s['handle']) . '</code></td>';
            $html .= '<td style="border-bottom:1px solid #30363d; padding:6px;"><code>' . esc_html($s['group']) . '</code></td>';
            $html .= '<td style="border-bottom:1px solid #30363d; padding:6px;"><code>' . esc_html($s['ver']) . '</code></td>';
            $html .= '<td style="border-bottom:1px solid #30363d; padding:6px;"><code>' . esc_html($s['deps']) . '</code></td>';
            $html .= '<td style="border-bottom:1px solid #30363d; padding:6px; word-break:break-all;"><code>' . esc_html($s['src']) . '</code></td>';
            $html .= '</tr>';
        }
        $html .= '</tbody></table>';
    } else {
        $html .= '<div>(No scripts printed)</div>';
    }

    $html .= '<div style="margin-top:12px; opacity:.8;">Tip: فقط در زمان نیاز با پارامتر ?assets=… باز کنید.</div>';
    $html .= '</div>';

    // خروجی به صورت کامنت HTML برای کپی راحت
    $comment = "\n<!-- Enqueue Inspector JSON\n" . wp_json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n-->\n";

    if (ENQ_INSPECTOR_OUTPUT === 'html' || ENQ_INSPECTOR_OUTPUT === 'both') {
        echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }
    if (ENQ_INSPECTOR_OUTPUT === 'comment' || ENQ_INSPECTOR_OUTPUT === 'both') {
        echo $comment; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }
}, 999);
