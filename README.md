# For U Stone AI Research Hub

A WordPress plugin that prepares prompts for checking article claims, comparing options, and building B2B buyer checklists.

## Installation

1. In WordPress, go to **Plugins → Add New Plugin → Upload Plugin**.
2. Upload the release ZIP and activate the plugin. It requires WordPress 5.7 or later and PHP 7.4 or later.
3. Add the shortcode to a public post or page using a Shortcode block or an Elementor Shortcode widget.

```
[forustone_ai_hub]
```

If a previous ZIP was installed under a versioned directory, deactivate that copy before activating this release. Once the new copy is working, remove the older copy from **Plugins**.

## What goes into the prompt

The plugin uses the title, permalink, public author display name, publication date, up to 4,200 characters of saved content, and up to 15 distinct external HTTP or HTTPS references. Body and reference extraction use PHP DOM. Without it, the plugin uses the saved manual excerpt when available. It reads saved Gutenberg or classic-editor HTML and supported static Elementor Heading and Text Editor widgets. It skips Elementor widgets with dynamic text or visibility flags.

The shortcode runs on publicly viewable, published singular content and skips previews and password-protected posts. Before adding it to content gated by a membership or paywall plugin, verify your access rules with that plugin on staging.

## Copying and opening a provider

ChatGPT and Claude attempt to prefill the prompt when the encoded destination URL fits within 2,000 characters. For longer prompts and for Google AI, Perplexity, DeepSeek, and Grok, the plugin opens the provider and prepares the prompt for pasting. If the clipboard is blocked, a text field provides a manual copy option.

Opening a prefilled destination includes the prompt in a URL sent to the provider and may save it in browser history. Review the prompt before submitting it. Prefill availability depends on the provider, browser, and account. You can use **Copy Research Prompt** to review the text before opening a provider. The plugin uses no AI API keys and makes no background requests to AI services.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
