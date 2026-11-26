<?php
/**
 * Plugin Name: For U Stone AI Research Hub
 * Description: Lightweight, no-API AI research launcher for WordPress articles.
 * Version: 0.3.10
 * Requires at least: 5.7
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 */

if (!defined('ABSPATH')) {
    exit;
}

function fsh_ai_hub_v039_text($html) {
    $with_spacing = preg_replace('/<(?:br\b[^>]*|\/(?:blockquote|div|h[1-6]|li|p|section|td|th|tr)\s*)>/i', ' ', $html);
    $text = wp_strip_all_tags($with_spacing ?? $html);
    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

    return trim(preg_replace('/[\p{Z}\s]+/u', ' ', $text) ?? wp_check_invalid_utf8($text));
}

function fsh_ai_hub_v039_limit($text, $length) {
    if (function_exists('mb_substr')) {
        return mb_substr($text, 0, $length, 'UTF-8');
    }

    preg_match('/^.{0,' . $length . '}/us', $text, $matches);
    return $matches[0] ?? '';
}

function fsh_ai_hub_v039_elementor_text(array $elements, array &$fragments) {
    $supported_fields = array('heading' => 'title', 'text-editor' => 'editor');

    foreach ($elements as $element) {
        if (!is_array($element)) {
            continue;
        }

        $settings = $element['settings'] ?? array();
        if (!is_array($settings) || !empty($settings['hide_desktop']) || !empty($settings['hide_tablet'])
            || !empty($settings['hide_mobile']) || !empty($settings['_elementor_conditions'])) {
            continue;
        }

        $widget = $element['widgetType'] ?? '';
        $field = is_string($widget) ? ($supported_fields[$widget] ?? null) : null;
        if ($field && is_string($settings[$field] ?? null) && trim($settings[$field]) !== ''
            && empty($settings['__dynamic__'][$field])) {
            $fragments[] = $settings[$field];
        }

        if (!empty($element['elements']) && is_array($element['elements'])) {
            fsh_ai_hub_v039_elementor_text($element['elements'], $fragments);
        }
    }
}

function fsh_ai_hub_v039_public_document($html) {
    if ($html === '' || !class_exists('DOMDocument')) {
        return null;
    }

    $document = new DOMDocument();
    $markup = '<!doctype html><html><head><meta charset="UTF-8"></head><body>' . $html . '</body></html>';
    if (!$document->loadHTML($markup, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
        return null;
    }

    $xpath = new DOMXPath($document);
    $hidden = $xpath->query('//script | //style | //template | //noscript | //*[@hidden or @aria-hidden="true"]');
    foreach ($hidden as $element) {
        if ($element->parentNode) {
            $element->parentNode->removeChild($element);
        }
    }

    return $document;
}

function fsh_ai_hub_v039_external_references(DOMDocument $document, $permalink) {
    $links = $document->getElementsByTagName('a');
    $site_hosts = array();
    foreach (array(home_url('/'), $permalink) as $site_url) {
        $host = wp_parse_url($site_url, PHP_URL_HOST);
        if (is_string($host)) {
            $site_hosts[] = preg_replace('/^www\./', '', rtrim(strtolower($host), '.'));
        }
    }

    $references = array();
    foreach ($links as $link) {
        $href = trim($link->getAttribute('href'));
        $parts = wp_parse_url($href);
        if (!is_array($parts) || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])
            || !in_array(strtolower($parts['scheme'] ?? ''), array('https', 'http'), true)) {
            continue;
        }

        $host = rtrim(strtolower($parts['host']), '.');
        foreach ($site_hosts as $site_host) {
            $suffix = '.' . $site_host;
            if ($host === $site_host || substr($host, -strlen($suffix)) === $suffix) {
                continue 2;
            }
        }

        $reference_url = esc_url_raw($href, array('http', 'https'));
        $key = preg_replace('/#.*$/s', '', $reference_url);
        if (!$reference_url || strlen($reference_url) > 2048 || isset($references[$key])) {
            continue;
        }

        $references[$key] = array(
            'url' => $reference_url,
            'label' => fsh_ai_hub_v039_limit(fsh_ai_hub_v039_text($document->saveHTML($link)), 120),
            'context' => fsh_ai_hub_v039_limit(fsh_ai_hub_v039_text($document->saveHTML($link->parentNode)), 240),
        );

        if (count($references) === 15) {
            break;
        }
    }

    return array_values($references);
}

/**
 * Render [forustone_ai_hub] for the current, publicly viewable singular post.
 */
function fsh_ai_hub_v039_shortcode($atts = array(), $content = null) {
    if (!is_singular() || is_preview() || is_feed()) {
        return '';
    }

    $post = get_queried_object();
    if (!($post instanceof WP_Post) || $post->post_status !== 'publish'
        || $post->post_password !== '' || !is_post_publicly_viewable($post)) {
        return '';
    }

    $url = get_permalink($post);
    if (!$url) {
        return '';
    }

    $plugin_path = plugin_dir_path(__FILE__);
    $plugin_url  = plugin_dir_url(__FILE__);

    $css_file = $plugin_path . 'assets/hub-v037.css';
    $js_file  = $plugin_path . 'assets/hub-v037.js';

    wp_enqueue_style(
        'forustone-ai-research-hub-v037',
        $plugin_url . 'assets/hub-v037.css',
        array(),
        file_exists($css_file) ? (string) filemtime($css_file) : '0.3.10'
    );

    wp_enqueue_script(
        'forustone-ai-research-hub-v037',
        $plugin_url . 'assets/hub-v037.js',
        array(),
        file_exists($js_file) ? (string) filemtime($js_file) : '0.3.10',
        true
    );

    $title = fsh_ai_hub_v039_text(get_the_title($post));
    $author = get_the_author_meta('display_name', (int) $post->post_author);
    $published = get_post_time('Y-m-d', false, $post);

    $fragments = array();
    if (get_post_meta($post->ID, '_elementor_edit_mode', true) === 'builder') {
        $elements = json_decode((string) get_post_meta($post->ID, '_elementor_data', true), true);
        if (is_array($elements)) {
            fsh_ai_hub_v039_elementor_text($elements, $fragments);
        }
    }

    if (!$fragments) {
        $fragments[] = $post->post_content;
    }

    $document = fsh_ai_hub_v039_public_document(strip_shortcodes(implode("\n", $fragments)));
    $body = '';
    $references = array();

    if ($document) {
        $body_element = $document->getElementsByTagName('body')->item(0);
        if ($body_element) {
            $body = fsh_ai_hub_v039_text($document->saveHTML($body_element));
        }
        $references = fsh_ai_hub_v039_external_references($document, $url);
    }

    if ($body === '' && $post->post_excerpt !== '') {
        $body = fsh_ai_hub_v039_text(strip_shortcodes($post->post_excerpt));
    }

    $excerpt = fsh_ai_hub_v039_limit($body, 4200);
    $references_json = wp_json_encode($references);

    $instance_id = wp_unique_id('fsh-v035-');

    ob_start();
    ?>
    <section
        id="<?php echo esc_attr($instance_id); ?>"
        class="fsh-v035"
        data-title="<?php echo esc_attr($title); ?>"
        data-url="<?php echo esc_url($url); ?>"
        data-author="<?php echo esc_attr($author); ?>"
        data-published="<?php echo esc_attr($published ?: ''); ?>"
        data-excerpt="<?php echo esc_attr($excerpt); ?>"
        data-references="<?php echo esc_attr($references_json ?: '[]'); ?>"
        aria-label="AI article research hub"
    >
        <div class="fsh-v035__header">
            <span class="fsh-v035__eyebrow">AI-ASSISTED B2B RESEARCH</span>
            <h2 class="fsh-v035__title">AI Research Hub</h2>
            <p class="fsh-v035__intro">
                Verify claims, compare options and research this article with leading AI assistants. Article details and a research prompt are prepared automatically.
            </p>
        </div>

        <div class="fsh-v035__section-label">01 <span>Choose a research task</span></div>

        <div class="fsh-v035__tasks" role="group" aria-label="Research task">
            <button type="button" class="fsh-v035__task is-active" data-task="verify" aria-pressed="true">
                <span class="fsh-v035__task-title">Verify Claims</span>
                <span class="fsh-v035__task-desc">Check facts and sources</span>
            </button>
            <button type="button" class="fsh-v035__task" data-task="compare" aria-pressed="false">
                <span class="fsh-v035__task-title">Compare</span>
                <span class="fsh-v035__task-desc">Assess options and trade-offs</span>
            </button>
            <button type="button" class="fsh-v035__task" data-task="checklist" aria-pressed="false">
                <span class="fsh-v035__task-title">Buyer Checklist</span>
                <span class="fsh-v035__task-desc">Prepare purchasing questions</span>
            </button>
        </div>

        <div class="fsh-v035__section-label">02 <span>Select an AI platform</span></div>

        <div class="fsh-v035__platforms" role="group" aria-label="AI platforms">
            <button type="button" class="fsh-v035__platform" data-platform="chatgpt">
                <span class="fsh-v035__platform-name">ChatGPT</span>
                <span class="fsh-v035__platform-action">Copy, open &amp; paste</span>
            </button>
            <button type="button" class="fsh-v035__platform" data-platform="gemini">
                <span class="fsh-v035__platform-name">Google AI</span>
                <span class="fsh-v035__platform-action">Copy &amp; paste</span>
            </button>
            <button type="button" class="fsh-v035__platform" data-platform="claude">
                <span class="fsh-v035__platform-name">Claude</span>
                <span class="fsh-v035__platform-action">Open with prompt</span>
            </button>
            <button type="button" class="fsh-v035__platform" data-platform="perplexity">
                <span class="fsh-v035__platform-name">Perplexity</span>
                <span class="fsh-v035__platform-action">Copy &amp; paste</span>
            </button>
            <button type="button" class="fsh-v035__platform" data-platform="deepseek">
                <span class="fsh-v035__platform-name">DeepSeek</span>
                <span class="fsh-v035__platform-action">Copy &amp; paste</span>
            </button>
            <button type="button" class="fsh-v035__platform" data-platform="grok">
                <span class="fsh-v035__platform-name">Grok</span>
                <span class="fsh-v035__platform-action">Copy &amp; paste</span>
            </button>
        </div>

        <div class="fsh-v035__footer">
            <button type="button" class="fsh-v035__copy">Copy Research Prompt</button>
            <span class="fsh-v035__status" role="status" aria-live="polite"></span>
            <div class="fsh-v035__manual" hidden>
                <p>Automatic copying was blocked by the browser. Select the prompt below and copy it manually.</p>
                <textarea class="fsh-v035__manual-text" rows="7" readonly aria-label="Research prompt for manual copying"></textarea>
            </div>
        </div>
    </section>
    <?php

    return ob_get_clean();
}
add_shortcode('forustone_ai_hub', 'fsh_ai_hub_v039_shortcode');
